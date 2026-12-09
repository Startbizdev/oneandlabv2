<?php

declare(strict_types=1);

require_once __DIR__ . '/PatientShareService.php';
require_once __DIR__ . '/../MedicalDocumentsInternal.php';
require_once __DIR__ . '/../Logger.php';

/**
 * Demande d'avis entre professionnels : motif, urgence, message et jusqu'à 3 photos chiffrées.
 * Le destinataire (lien ouvert ou envoi dans Cary) répond dans la discussion du partage (PatientShareConversation) ;
 * sa première réponse prévient le demandeur, qui peut ensuite clore la demande (discussion en lecture seule).
 */
final class OpinionRequestService
{
    public const REASONS = [
        'wound' => 'Plaie / cicatrisation',
        'dermatology' => 'Dermatologie',
        'treatment' => 'Traitement / médicament',
        'pain' => 'Douleur',
        'diabetes' => 'Diabète / glycémie',
        'lab_results' => 'Résultats biologiques',
        'referral' => 'Orientation vers un spécialiste',
        'other' => 'Autre',
    ];
    public const URGENCIES = ['none' => 'Non urgent', '48h' => 'Sous 48 h', 'urgent' => 'Urgent'];
    public const PHOTO_MAX = 3;
    public const PHOTO_MIMES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];
    public const PHOTO_MAX_BYTES = 10 * 1024 * 1024;
    private const MESSAGE_MAX = 2000;
    private const DETAIL_MAX = 200;

    private Crypto $crypto;

    public function __construct(private PDO $db, private PatientShareService $shares, ?Crypto $crypto = null)
    {
        $this->crypto = $crypto ?? new Crypto();
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input appointment_id ou patient_id (fiche), reason, reason_detail, urgency, message, include_full_identity
     * @return array{id: string}
     */
    public function create(array $user, array $input): array
    {
        $this->shares->requireProRole($user);
        $subject = $this->shares->accessibleSubject($user, $input);
        $reason = (string) ($input['reason'] ?? '');
        if (!isset(self::REASONS[$reason])) {
            throw new HttpStatusException('Motif de la demande invalide', 422, 'INVALID_REASON');
        }
        $detail = self::cleanText($input['reason_detail'] ?? '', self::DETAIL_MAX);
        if ($reason === 'other' && $detail === '') {
            throw new HttpStatusException('Précisez le motif de la demande.', 422, 'REASON_DETAIL_REQUIRED');
        }
        $urgency = (string) ($input['urgency'] ?? 'none');
        if (!isset(self::URGENCIES[$urgency])) {
            throw new HttpStatusException('Urgence invalide', 422, 'INVALID_URGENCY');
        }
        $message = self::cleanText($input['message'] ?? '', self::MESSAGE_MAX);
        if (mb_strlen($message) < 10) {
            throw new HttpStatusException('Décrivez la situation (10 caractères au moins).', 422, 'MESSAGE_REQUIRED');
        }

        $id = Uuid::v4();
        $msg = $this->crypto->encryptField($message);
        $det = $detail !== '' ? $this->crypto->encryptField($detail) : null;
        $this->db->prepare('
            INSERT INTO opinion_requests (
                id, requester_id, appointment_id, patient_id, relative_id, patient_dossier_id, reason, reason_detail_encrypted, reason_detail_dek,
                urgency, message_encrypted, message_dek, include_full_identity
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ')->execute([
            $id, (string) $user['user_id'], $subject['appointment_id'], $subject['patient_id'], $subject['relative_id'], $subject['dossier_id'],
            $reason, $det['encrypted'] ?? null, $det['dek'] ?? null, $urgency, $msg['encrypted'], $msg['dek'],
            // Le médecin facture la téléexpertise : identité complète toujours transmise.
            1,
        ]);
        $this->logAccess($user, 'create', $id);

        return ['id' => $id];
    }

    /**
     * Photo de la demande (demandeur, avant tout partage répondu) : 3 au plus, images seulement, chiffrée.
     * @param array<string, mixed> $user
     * @param array<string, mixed>|null $file entrée de $_FILES
     * @return array{id: string, side: string}
     */
    public function addRequestPhoto(array $user, string $requestId, ?array $file): array
    {
        $request = $this->loadRequest($requestId);
        if ($request === null || $request['requester_id'] !== ($user['user_id'] ?? null)) {
            throw HttpStatusException::notFound('Demande d\'avis introuvable');
        }
        if ($request['closed_at'] !== null) {
            throw new HttpStatusException('La demande est close.', 409, 'OPINION_CLOSED');
        }
        $count = $this->db->prepare("SELECT COUNT(*) FROM opinion_request_photos WHERE opinion_request_id = ? AND side = 'request'");
        $count->execute([$requestId]);
        if ((int) $count->fetchColumn() >= self::PHOTO_MAX) {
            throw new HttpStatusException('3 photos au maximum.', 422, 'TOO_MANY_PHOTOS');
        }

        return $this->storePhoto($user, $requestId, 'request', $file);
    }

    /**
     * Première réponse du destinataire dans la discussion du partage : la demande est marquée « répondue »,
     * tracée dans le journal, et le demandeur est prévenu. Renvoie true si ce message était la première réponse.
     *
     * @param array<string, mixed> $share
     */
    public function markAnsweredByMessage(array $user, array $share): bool
    {
        $uid = (string) ($user['user_id'] ?? '');
        if ($share['kind'] !== 'opinion' || $share['opinion_request_id'] === null || $share['recipient_profile_id'] !== $uid) {
            return false;
        }
        $claim = $this->db->prepare('UPDATE opinion_requests SET answered_by = ?, answered_at = NOW() WHERE id = ? AND answered_at IS NULL');
        $claim->execute([$uid, (string) $share['opinion_request_id']]);
        if ($claim->rowCount() === 0) {
            return false;
        }
        $this->shares->audit()->record((string) $share['id'], 'opinion_answered', $uid, (string) $user['role']);
        $this->notifyRequester($share, $uid);

        return true;
    }

    /**
     * Le demandeur clôt sa demande : la discussion passe en lecture seule pour les deux, le destinataire est prévenu.
     * @param array<string, mixed> $user
     * @return array<string, mixed> demande vue par le demandeur
     */
    public function close(array $user, string $shareId): array
    {
        $share = $this->shares->load($shareId);
        $uid = (string) ($user['user_id'] ?? '');
        if ($share === null || $share['kind'] !== 'opinion' || $share['sharer_id'] !== $uid) {
            throw HttpStatusException::notFound('Demande d\'avis introuvable');
        }
        $stmt = $this->db->prepare('UPDATE opinion_requests SET closed_at = NOW(), closed_by = ? WHERE id = ? AND requester_id = ? AND closed_at IS NULL');
        $stmt->execute([$uid, (string) $share['opinion_request_id'], $uid]);
        if ($stmt->rowCount() > 0) {
            $this->shares->audit()->record($shareId, 'opinion_closed', $uid, (string) $user['role']);
            if ($share['recipient_profile_id'] !== null) {
                try {
                    require_once __DIR__ . '/../NotificationService.php';
                    (new NotificationService())->createNotification(
                        (string) $share['recipient_profile_id'],
                        'opinion_request_closed',
                        'Demande d’avis close',
                        $this->shares->profiles()->sharerLabel($uid) . ' a clos la demande d’avis. Merci pour votre réponse.',
                        ['share_id' => $shareId]
                    );
                } catch (Throwable $e) {
                    error_log('[opinion-request] notification clôture : ' . $e->getMessage());
                }
            }
        }

        return $this->view($share, $user);
    }

    /**
     * Ancienne réponse unique (texte + photo), gardée pour les clients antérieurs : la réponse passe aussi
     * dans la discussion. Le premier qui répond l'emporte.
     * @param array<string, mixed> $user
     * @param array<string, mixed>|null $photo entrée de $_FILES (facultative)
     * @return array<string, mixed> demande vue par le répondant
     */
    public function answer(array $user, string $shareId, string $text, ?array $photo = null): array
    {
        $share = $this->shares->openById($user, $shareId);
        if ($share['kind'] !== 'opinion' || $share['sharer_id'] === ($user['user_id'] ?? null)) {
            throw HttpStatusException::forbidden('Seul le destinataire de la demande peut répondre.');
        }
        $text = self::cleanText($text, self::MESSAGE_MAX);
        if (mb_strlen($text) < 2) {
            throw new HttpStatusException('Saisissez votre réponse.', 422, 'ANSWER_REQUIRED');
        }
        $hasPhoto = $photo !== null && ($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $requestId = (string) $share['opinion_request_id'];
        $enc = $this->crypto->encryptField($text);
        $this->db->beginTransaction();
        try {
            $claim = $this->db->prepare('
                UPDATE opinion_requests SET answer_encrypted = ?, answer_dek = ?, answered_by = ?, answered_at = NOW()
                WHERE id = ? AND answered_at IS NULL
            ');
            $claim->execute([$enc['encrypted'], $enc['dek'], (string) $user['user_id'], $requestId]);
            if ($claim->rowCount() === 0) {
                throw new HttpStatusException('Cette demande a déjà reçu une réponse.', 409, 'OPINION_ALREADY_ANSWERED');
            }
            if ($hasPhoto) {
                $this->storePhoto($user, $requestId, 'answer', $photo);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        $this->shares->audit()->record($shareId, 'opinion_answered', (string) $user['user_id'], (string) $user['role']);
        $this->notifyRequester($share, (string) $user['user_id']);
        require_once __DIR__ . '/../AppointmentConversation.php';
        require_once __DIR__ . '/../../models/User.php';
        AppointmentConversation::insertShareMessage($this->db, new User(), $shareId, (string) $user['user_id'], $text);

        return $this->view($share, $user);
    }

    /**
     * Demande vue après connexion. Identité réduite (prénom, âge, sexe, secteur) ; nom de famille
     * seulement si le demandeur a coché « joindre l'identité complète ».
     * @param array<string, mixed> $share
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function view(array $share, array $user): array
    {
        $request = $this->loadRequest((string) $share['opinion_request_id']);
        if ($request === null) {
            throw HttpStatusException::notFound('Demande d\'avis introuvable');
        }
        $profiles = $this->shares->profiles();
        $person = $profiles->beneficiary($this->shares->subjectOfShare([
            'appointment_id' => $request['appointment_id'],
            'patient_id' => $request['patient_id'],
            'relative_id' => $request['relative_id'],
            'patient_dossier_id' => $request['patient_dossier_id'] ?? null,
        ]));
        $isRequester = $request['requester_id'] === ($user['user_id'] ?? null);
        $fullIdentity = $isRequester || (int) $request['include_full_identity'] === 1;

        $photos = $this->db->prepare('SELECT id, side FROM opinion_request_photos WHERE opinion_request_id = ? ORDER BY created_at, id');
        $photos->execute([(string) $request['id']]);
        $answer = null;
        if ($request['answered_at'] !== null && $request['answer_encrypted'] !== null) {
            $answer = [
                'text' => $profiles->decrypt($request['answer_encrypted'], $request['answer_dek']),
                'answered_at' => (string) $request['answered_at'],
                'answered_by' => $profiles->sharerLabel((string) $request['answered_by']),
            ];
        }
        $state = PatientShareService::state($share);

        return [
            'id' => (string) $request['id'],
            'reason' => (string) $request['reason'],
            'reason_label' => self::REASONS[(string) $request['reason']] ?? '',
            'reason_detail' => $profiles->decrypt($request['reason_detail_encrypted'], $request['reason_detail_dek']),
            'urgency' => (string) $request['urgency'],
            'urgency_label' => self::URGENCIES[(string) $request['urgency']] ?? '',
            'message' => $profiles->decrypt($request['message_encrypted'], $request['message_dek']),
            'include_full_identity' => (int) $request['include_full_identity'] === 1,
            'created_at' => (string) $request['created_at'],
            'patient' => [
                'first_name' => $person['first_name'],
                'last_name' => $fullIdentity ? $person['last_name'] : null,
                'age' => $person['age'],
                'gender' => $person['gender'],
                'sector' => $person['sector'],
            ],
            'photos' => array_map(
                fn (array $p): array => ['id' => (string) $p['id'], 'side' => (string) $p['side']],
                $photos->fetchAll(PDO::FETCH_ASSOC) ?: []
            ),
            'answer' => $answer,
            'answered_at' => $request['answered_at'],
            'closed_at' => $request['closed_at'] ?? null,
            // La réponse se fait dans la discussion du partage.
            'can_answer' => false,
            'can_close' => $isRequester && ($request['closed_at'] ?? null) === null && $state !== 'revoked',
        ];
    }

    /**
     * Photo déchiffrée : demandeur, ou destinataire d'un partage valide de cette demande.
     * @param array<string, mixed> $user
     * @return array{bytes: string, mime_type: string}
     */
    public function photo(array $user, string $photoId): array
    {
        $stmt = $this->db->prepare('
            SELECT p.*, r.requester_id FROM opinion_request_photos p
            JOIN opinion_requests r ON r.id = p.opinion_request_id WHERE p.id = ?
        ');
        $stmt->execute([$photoId]);
        $photo = $stmt->fetch(PDO::FETCH_ASSOC);
        $uid = (string) ($user['user_id'] ?? '');
        if (!$photo || ($photo['requester_id'] !== $uid && !$this->isActiveRecipient($uid, (string) $photo['opinion_request_id']))) {
            throw HttpStatusException::notFound('Photo introuvable');
        }
        $encrypted = MedicalDocumentsInternal::readStoredFile((string) $photo['file_path']);
        if ($encrypted === null) {
            throw HttpStatusException::notFound('Photo introuvable');
        }
        $bytes = $this->crypto->decryptFile(base64_encode($encrypted), (string) $photo['file_dek']);
        (new Logger())->logDecrypt($uid, (string) ($user['role'] ?? ''), 'opinion_request_photo', $photoId, ['photo']);

        return ['bytes' => $bytes, 'mime_type' => (string) $photo['mime_type']];
    }

    /** Texte court d'une demande, pour les notifications et le message WhatsApp (sans donnée patient). */
    public function summaryLine(string $requestId): array
    {
        $request = $this->loadRequest($requestId) ?? [];
        $photos = $this->db->prepare("SELECT COUNT(*) FROM opinion_request_photos WHERE opinion_request_id = ? AND side = 'request'");
        $photos->execute([$requestId]);

        $count = (int) $photos->fetchColumn();

        return [
            'reason_label' => self::REASONS[(string) ($request['reason'] ?? '')] ?? '',
            'urgency' => (string) ($request['urgency'] ?? 'none'),
            'urgency_label' => self::URGENCIES[(string) ($request['urgency'] ?? 'none')] ?? '',
            'has_photo' => $count > 0,
            'photo_count' => $count,
        ];
    }

    private function isActiveRecipient(string $userId, string $requestId): bool
    {
        $stmt = $this->db->prepare("
            SELECT 1 FROM patient_shares
            WHERE opinion_request_id = ? AND recipient_profile_id = ? AND revoked_at IS NULL AND declined_at IS NULL
              AND (linked_at IS NOT NULL OR expires_at > NOW())
            LIMIT 1
        ");
        $stmt->execute([$requestId, $userId]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed>|null $file
     * @return array{id: string, side: string}
     */
    private function storePhoto(array $user, string $requestId, string $side, ?array $file): array
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new HttpStatusException('Photo requise ou erreur d\'envoi', 400, 'FILE_REQUIRED');
        }
        if ((int) $file['size'] > self::PHOTO_MAX_BYTES) {
            throw new HttpStatusException('Photo trop lourde (10 Mo au plus)', 400, 'FILE_TOO_LARGE');
        }
        $mime = (string) finfo_file(finfo_open(FILEINFO_MIME_TYPE), (string) $file['tmp_name']);
        if (!in_array($mime, self::PHOTO_MIMES, true)) {
            throw new HttpStatusException('Seules les photos sont acceptées (JPEG, PNG, WebP, HEIC).', 400, 'FILE_TYPE_NOT_ALLOWED');
        }
        $content = file_get_contents((string) $file['tmp_name']);
        if ($content === false) {
            throw new HttpStatusException('Lecture de la photo impossible', 500, 'FILE_READ_FAILED');
        }
        $stored = MedicalDocumentsInternal::storeEncrypted($content, 'avis.' . UploadMimeTypes::extensionForMime($mime), $this->crypto);
        $id = Uuid::v4();
        try {
            $this->db->prepare('
                INSERT INTO opinion_request_photos (id, opinion_request_id, side, uploaded_by, file_path, file_dek, mime_type, size_bytes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ')->execute([$id, $requestId, $side, (string) $user['user_id'], $stored['file_path'], $stored['file_dek'], $mime, strlen($content)]);
        } catch (Throwable $e) {
            MedicalDocumentsInternal::deleteStoredFile($stored['file_path']);
            throw $e;
        }

        return ['id' => $id, 'side' => $side];
    }

    /** @param array<string, mixed> $share */
    private function notifyRequester(array $share, string $answeredBy): void
    {
        try {
            require_once __DIR__ . '/../NotificationService.php';
            $line = $this->summaryLine((string) $share['opinion_request_id']);
            (new NotificationService())->createNotification(
                (string) $share['sharer_id'],
                'opinion_request_answered',
                'Réponse à votre demande d’avis',
                $this->shares->profiles()->sharerLabel($answeredBy) . ' a répondu' . ($line['reason_label'] !== '' ? ' (' . $line['reason_label'] . ')' : '') . '.',
                ['share_id' => (string) $share['id']]
            );
        } catch (Throwable $e) {
            error_log('[opinion-request] notification demandeur : ' . $e->getMessage());
        }
    }

    /** @param array<string, mixed> $user */
    private function logAccess(array $user, string $action, string $requestId): void
    {
        try {
            (new Logger())->log((string) $user['user_id'], (string) $user['role'], $action, 'opinion_request', $requestId, null);
        } catch (Throwable $e) {
            error_log('[opinion-request] access_logs : ' . $e->getMessage());
        }
    }

    /** @return array<string, mixed>|null */
    private function loadRequest(string $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM opinion_requests WHERE id = ?');
        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private static function cleanText(mixed $value, int $max): string
    {
        $text = trim(str_replace("\r\n", "\n", (string) $value));
        $text = (string) preg_replace('/[^\P{C}\n]/u', '', $text);

        return mb_substr($text, 0, $max);
    }
}
