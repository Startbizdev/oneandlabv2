<?php

declare(strict_types=1);

require_once __DIR__ . '/../Crypto.php';
require_once __DIR__ . '/../HttpStatusException.php';
require_once __DIR__ . '/../Uuid.php';
require_once __DIR__ . '/../Validation.php';
require_once __DIR__ . '/../appointments/AppointmentDetailAccess.php';
require_once __DIR__ . '/../users/UserIdentityLookup.php';
require_once __DIR__ . '/PatientShareAudit.php';
require_once __DIR__ . '/PatientShareProfiles.php';
require_once __DIR__ . '/PatientShareFollowUp.php';
require_once __DIR__ . '/../RelativeProfile.php';

/**
 * Partage d'une fiche patient ou d'une demande d'avis avec un professionnel.
 *
 * Lien personnel : un jeton aléatoire par destinataire (seul son SHA-256 est stocké), valable 7 jours,
 * révocable. Le premier compte professionnel qui l'ouvre en devient le destinataire ; tout autre compte est
 * refusé. Aucune donnée patient dans l'URL. Une fois rattachée au destinataire, la fiche entre dans
 * « Mes patients » (PatientShareFollowUp) et le partage reste actif jusqu'à révocation ou refus.
 */
final class PatientShareService
{
    public const TTL_DAYS = 7;
    /** Rôles qui partagent. */
    public const PRO_ROLES = ['nurse', 'pro', 'preleveur'];
    /** Rôles qui reçoivent un partage : médecins et autres pros, infirmiers. */
    public const RECIPIENT_ROLES = ['nurse', 'pro'];

    private PatientShareAudit $audit;
    private PatientShareProfiles $profiles;
    private PatientShareFollowUp $followUp;

    public function __construct(private PDO $db, private ?Crypto $crypto = null)
    {
        $this->crypto ??= new Crypto();
        $this->audit = new PatientShareAudit($db);
        $this->profiles = new PatientShareProfiles($db, $this->crypto);
        $this->followUp = new PatientShareFollowUp($db, $this->audit);
    }

    public function followUp(): PatientShareFollowUp
    {
        return $this->followUp;
    }

    public function profiles(): PatientShareProfiles
    {
        return $this->profiles;
    }

    public function audit(): PatientShareAudit
    {
        return $this->audit;
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', 'patient-share|' . $token);
    }

    public static function publicPath(string $kind, string $token): string
    {
        return ($kind === 'opinion' ? '/p/avis/' : '/p/fiche/') . $token;
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input appointment_id ou patient_id (fiche), kind, opinion_request_id,
     *        recipient{first_name,last_name,profession,phone}, recipient_profile_id, recipient_source (phone|search), patient_informed
     * @return array{share: array<string, mixed>, token: ?string, path: ?string, whatsapp: ?array{text: string, url: string}}
     */
    public function create(array $user, array $input): array
    {
        $this->requireProRole($user);
        $sharerId = (string) $user['user_id'];
        $kind = (string) ($input['kind'] ?? 'record');
        if (!in_array($kind, ['record', 'opinion'], true)) {
            throw new HttpStatusException('Type de partage invalide', 400, 'INVALID_KIND');
        }
        if (($input['patient_informed'] ?? false) !== true) {
            throw new HttpStatusException('Confirmez que le patient est informé de ce partage.', 422, 'PATIENT_NOT_INFORMED');
        }

        $opinionId = null;
        if ($kind === 'opinion') {
            $opinionId = trim((string) ($input['opinion_request_id'] ?? ''));
            $stmt = $this->db->prepare('SELECT appointment_id, patient_dossier_id FROM opinion_requests WHERE id = ? AND requester_id = ?');
            $stmt->execute([$opinionId, $sharerId]);
            $request = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$request) {
                throw HttpStatusException::notFound('Demande d\'avis introuvable');
            }
            $subject = $this->accessibleSubject($user, ['appointment_id' => $request['appointment_id'], 'patient_id' => $request['patient_dossier_id']]);
        } else {
            $subject = $this->accessibleSubject($user, $input);
        }

        $recipient = is_array($input['recipient'] ?? null) ? $input['recipient'] : [];
        $recipientProfileId = trim((string) ($input['recipient_profile_id'] ?? ''));
        if (($input['recipient_source'] ?? '') === 'search' && $recipientProfileId !== '') {
            // Destinataire choisi dans la recherche par nom, prénom ou profession : identité tirée de son compte.
            $found = $this->registeredRecipient($recipientProfileId, $sharerId);
            if ($found === null) {
                throw new HttpStatusException('Destinataire introuvable', 422, 'RECIPIENT_MISMATCH');
            }
            [$first, $last, $profession, $phone] = [$found['first_name'], $found['last_name'], $found['profession'], null];
        } else {
            $profession = (string) ($recipient['profession'] ?? '');
            if (!isset(PatientShareProfiles::PROFESSIONS[$profession])) {
                throw new HttpStatusException('Profession du destinataire invalide', 422, 'INVALID_PROFESSION');
            }
            $first = self::cleanName($recipient['first_name'] ?? '');
            $last = self::cleanName($recipient['last_name'] ?? '');
            if ($first === '' || $last === '') {
                throw new HttpStatusException('Nom et prénom du destinataire requis', 422, 'RECIPIENT_NAME_REQUIRED');
            }
            $phone = UserIdentityLookup::normalizeFrenchPatientPhoneDigits((string) ($recipient['phone'] ?? ''));
            if ($phone === null) {
                throw new HttpStatusException('Numéro de téléphone invalide (format français)', 422, 'INVALID_PHONE');
            }
            // Destinataire inscrit, confirmé par le soignant après la recherche par numéro.
            if ($recipientProfileId !== '') {
                $match = $this->registeredProByPhone($phone, $sharerId);
                if ($match === null || $match['id'] !== $recipientProfileId) {
                    throw new HttpStatusException('Destinataire introuvable pour ce numéro', 422, 'RECIPIENT_MISMATCH');
                }
            }
        }
        if ($kind === 'record' && $recipientProfileId !== '' && $this->hasActiveRecordShare($subject['dossier_id'], $recipientProfileId)) {
            throw new HttpStatusException('Cette fiche est déjà partagée avec ce professionnel.', 409, 'ALREADY_SHARED');
        }
        $channel = $recipientProfileId !== '' ? 'in_app' : 'whatsapp';
        $token = $channel === 'whatsapp' ? self::newToken() : null;

        $id = Uuid::v4();
        $enc = fn (string $v): array => $this->crypto->encryptField($v);
        [$fe, $le] = [$enc($first), $enc($last)];
        $pe = $phone !== null ? $enc($phone) : ['encrypted' => null, 'dek' => null];
        $this->db->prepare('
            INSERT INTO patient_shares (
                id, kind, sharer_id, appointment_id, patient_id, relative_id, patient_dossier_id, opinion_request_id, channel,
                recipient_profile_id, recipient_first_name_encrypted, recipient_first_name_dek,
                recipient_last_name_encrypted, recipient_last_name_dek, recipient_profession,
                recipient_phone_encrypted, recipient_phone_dek, recipient_phone_hash, token_hash,
                patient_informed_at, expires_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ' . self::TTL_DAYS . ' DAY))
        ')->execute([
            $id, $kind, $sharerId, $subject['appointment_id'], $subject['patient_id'], $subject['relative_id'], $subject['dossier_id'], $opinionId, $channel,
            $recipientProfileId !== '' ? $recipientProfileId : null, $fe['encrypted'], $fe['dek'],
            $le['encrypted'], $le['dek'], $profession,
            $pe['encrypted'], $pe['dek'], $phone !== null ? UserIdentityLookup::patientPhoneDigitsHash($phone) : null, $token !== null ? self::hashToken($token) : null,
        ]);
        $this->audit->record($id, 'created', $sharerId, (string) $user['role']);
        $row = $this->load($id);
        if ($channel === 'in_app' && $row !== null) {
            // Destinataire déjà inscrit : la fiche entre tout de suite dans « Mes patients ».
            $this->followUp->link($row, $recipientProfileId, $this->roleOf($recipientProfileId));
            $row = $this->load($id) ?? $row;
            require_once __DIR__ . '/PatientShareNotifier.php';
            (new PatientShareNotifier($this->db, $this))->notifyRecipient($row);
        }

        $path = $token !== null ? self::publicPath($kind, $token) : null;

        return [
            'share' => $this->summary($row),
            'token' => $token,
            'path' => $path,
            'whatsapp' => $path !== null && $phone !== null ? $this->whatsappInvite($kind, $sharerId, $subject, $opinionId, $profession, $first, $last, $phone, $path) : null,
        ];
    }

    /**
     * Message pré-rempli et lien wa.me, rendus une seule fois à la création (le jeton n'est pas conservé en clair).
     *
     * @param array<string, mixed> $appointment
     * @return array{text: string, url: string}
     */
    private function whatsappInvite(
        string $kind,
        string $sharerId,
        array $appointment,
        ?string $opinionId,
        string $profession,
        string $first,
        string $last,
        string $phone,
        string $path,
    ): array {
        require_once __DIR__ . '/PatientShareMessage.php';
        $salutation = PatientShareProfiles::salutation($profession, $first, $last);
        $sharer = $this->profiles->sharerLabel($sharerId);
        $url = PatientShareMessage::webBase() . $path;
        if ($kind === 'opinion' && $opinionId !== null) {
            require_once __DIR__ . '/OpinionRequestService.php';
            $summary = (new OpinionRequestService($this->db, $this))->summaryLine($opinionId);
            $text = PatientShareMessage::opinion($salutation, $sharer, PatientShareProfiles::PROFESSIONS[$profession], $summary, $url);
        } else {
            $person = $this->profiles->beneficiary($appointment);
            $text = PatientShareMessage::record($salutation, $sharer, [
                'first_name' => $person['first_name'],
                'age' => $person['age'],
                'sector' => $person['sector'],
            ], $url);
        }

        return ['text' => $text, 'url' => PatientShareMessage::whatsappUrl($phone, $text)];
    }

    /**
     * Pro inscrit correspondant à un numéro (recherche exacte), pour proposer l'envoi dans Cary.
     * @return array{id: string, label: string}|null
     */
    public function registeredProByPhone(string $phoneDigits, string $excludeId): ?array
    {
        $hash = UserIdentityLookup::patientPhoneDigitsHash($phoneDigits);
        if ($hash === null) {
            return null;
        }
        $in = implode(',', array_fill(0, count(self::RECIPIENT_ROLES), '?'));
        $stmt = $this->db->prepare("SELECT id FROM profiles WHERE phone_digits_hash = ? AND role IN ($in) AND id <> ? LIMIT 1");
        $stmt->execute([$hash, ...self::RECIPIENT_ROLES, $excludeId]);
        $id = $stmt->fetchColumn();

        return $id ? ['id' => (string) $id, 'label' => $this->profiles->sharerLabel((string) $id)] : null;
    }

    /**
     * Liens partagés par le professionnel (écran « Liens actifs »).
     * @param array<string, mixed> $user
     * @return list<array<string, mixed>>
     */
    public function listForSharer(array $user, int $limit = 100): array
    {
        $this->requireProRole($user);
        $stmt = $this->db->prepare('SELECT *, (expires_at <= NOW()) AS is_expired FROM patient_shares WHERE sharer_id = ? ORDER BY created_at DESC LIMIT ' . max(1, min($limit, 200)));
        $stmt->execute([(string) $user['user_id']]);

        return array_map(fn (array $row): array => $this->summary($row, true), $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    /** @param array<string, mixed> $user */
    public function revoke(array $user, string $shareId): array
    {
        $row = $this->load($shareId);
        $isAdmin = ($user['role'] ?? '') === 'super_admin';
        if ($row === null || (!$isAdmin && $row['sharer_id'] !== ($user['user_id'] ?? ''))) {
            throw HttpStatusException::notFound('Partage introuvable');
        }
        if ($row['revoked_at'] === null) {
            $this->db->prepare('UPDATE patient_shares SET revoked_at = NOW() WHERE id = ? AND revoked_at IS NULL')->execute([$shareId]);
            $this->audit->record($shareId, 'revoked', (string) $user['user_id'], (string) $user['role']);
            if ($row['declined_at'] === null) {
                $this->followUp->unlink($row);
            }
        }

        return $this->summary($this->load($shareId), true);
    }

    /**
     * Refus par le destinataire : le patient sort de sa liste, la discussion se ferme, celui qui a partagé est prévenu.
     * @param array<string, mixed> $user
     */
    public function decline(array $user, string $shareId): array
    {
        $row = $this->load($shareId);
        $uid = (string) ($user['user_id'] ?? '');
        if ($row === null || $uid === '' || $row['recipient_profile_id'] !== $uid) {
            throw HttpStatusException::notFound('Partage introuvable');
        }
        if ($row['revoked_at'] !== null) {
            throw new HttpStatusException('Ce partage a été révoqué.', 410, 'SHARE_REVOKED');
        }
        if ($row['declined_at'] === null) {
            $this->db->prepare('UPDATE patient_shares SET declined_at = NOW() WHERE id = ? AND declined_at IS NULL')->execute([$shareId]);
            $this->audit->record($shareId, 'declined', $uid, (string) $user['role']);
            $this->followUp->unlink($row);
            require_once __DIR__ . '/PatientShareNotifier.php';
            (new PatientShareNotifier($this->db, $this))->notifySharerDeclined($row);
        }

        return $this->summary($this->load($shareId));
    }

    /**
     * Journal de traçabilité d'un partage : qui a partagé, à qui, quand, ajout à la liste, consultations,
     * révocation ou refus. Visible des deux professionnels du partage et de l'administration.
     * @param array<string, mixed> $user
     * @return array{share: array<string, mixed>, sharer: string, events: list<array<string, mixed>>}
     */
    public function journal(array $user, string $shareId): array
    {
        $row = $this->load($shareId);
        $isAdmin = ($user['role'] ?? '') === 'super_admin';
        $uid = (string) ($user['user_id'] ?? '');
        if ($row === null || (!$isAdmin && $row['sharer_id'] !== $uid && $row['recipient_profile_id'] !== $uid)) {
            throw HttpStatusException::notFound('Partage introuvable');
        }
        $labels = [];
        $events = [];
        foreach ($this->audit->forShare($shareId) as $event) {
            $actorId = $event['actor_profile_id'];
            if ($actorId !== null && !isset($labels[$actorId])) {
                $labels[$actorId] = $this->profiles->sharerLabel($actorId);
            }
            $events[] = [
                'event' => (string) $event['event'],
                'actor' => $actorId !== null ? $labels[$actorId] : null,
                'is_sharer' => $actorId !== null && $actorId === $row['sharer_id'],
                'created_at' => (string) $event['created_at'],
            ];
        }

        return [
            'share' => $this->summary($row),
            'sharer' => $this->profiles->sharerLabel((string) $row['sharer_id']),
            'events' => $events,
        ];
    }

    /**
     * Page publique du lien, sans connexion : aucune donnée patient, seulement l'état et qui partage.
     * @return array{state: string, kind?: string, sharer?: string, salutation?: string}
     */
    public function publicView(string $token): array
    {
        $row = $this->byToken($token);
        if ($row === null) {
            return ['state' => 'invalid'];
        }
        $state = self::state($row);
        $this->audit->recordLinkViewed((string) $row['id']);
        if (in_array($state, ['revoked', 'expired', 'declined'], true)) {
            return ['state' => $state];
        }

        return [
            'state' => 'valid',
            'kind' => (string) $row['kind'],
            'sharer' => $this->profiles->sharerLabel((string) $row['sharer_id']),
            'salutation' => PatientShareProfiles::salutation(
                (string) $row['recipient_profession'],
                $this->profiles->decrypt($row['recipient_first_name_encrypted'], $row['recipient_first_name_dek']),
                $this->profiles->decrypt($row['recipient_last_name_encrypted'], $row['recipient_last_name_dek'])
            ),
        ];
    }

    /**
     * Ouverture par le lien après connexion : rattache le lien au premier professionnel qui l'ouvre.
     * @param array<string, mixed> $user
     * @return array<string, mixed> ligne patient_shares
     */
    public function openByToken(array $user, string $token): array
    {
        $row = $this->byToken($token);
        if ($row === null) {
            throw new HttpStatusException('Ce lien n\'est pas valide.', 404, 'SHARE_INVALID');
        }

        return $this->open($user, $row);
    }

    /**
     * Ouverture depuis l'appli (notification, liste des partages reçus) par un destinataire déjà rattaché.
     * @param array<string, mixed> $user
     */
    public function openById(array $user, string $shareId): array
    {
        $row = $this->load($shareId);
        $uid = (string) ($user['user_id'] ?? '');
        if ($row === null || ($row['recipient_profile_id'] !== $uid && $row['sharer_id'] !== $uid)) {
            throw HttpStatusException::notFound('Partage introuvable');
        }

        return $this->open($user, $row);
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $row
     */
    private function open(array $user, array $row): array
    {
        $uid = (string) ($user['user_id'] ?? '');
        $shareId = (string) $row['id'];
        // Le professionnel qui a partagé peut relire son partage sans le rattacher.
        if ($row['sharer_id'] === $uid) {
            return $row;
        }
        if (!in_array((string) ($user['role'] ?? ''), self::RECIPIENT_ROLES, true)) {
            throw HttpStatusException::forbidden('Partage réservé aux médecins, infirmiers et professionnels de santé');
        }
        $state = self::state($row);
        if (in_array($state, ['revoked', 'expired', 'declined'], true)) {
            throw new HttpStatusException(
                match ($state) {
                    'revoked' => 'Ce partage a été révoqué.',
                    'declined' => 'Vous avez refusé ce partage.',
                    default => 'Ce lien a expiré.',
                },
                410,
                'SHARE_' . strtoupper($state)
            );
        }
        if ($row['recipient_profile_id'] !== null && $row['recipient_profile_id'] !== $uid) {
            $this->audit->record($shareId, 'refused', $uid, (string) $user['role']);
            throw new HttpStatusException('Ce lien est réservé à un autre professionnel.', 403, 'SHARE_OTHER_RECIPIENT');
        }
        if ($row['recipient_profile_id'] === null) {
            $claim = $this->db->prepare('UPDATE patient_shares SET recipient_profile_id = ? WHERE id = ? AND recipient_profile_id IS NULL');
            $claim->execute([$uid, $shareId]);
            if ($claim->rowCount() === 0) {
                return $this->open($user, $this->load($shareId) ?? $row);
            }
        }
        $this->db->prepare('UPDATE patient_shares SET first_opened_at = COALESCE(first_opened_at, NOW()), last_opened_at = NOW() WHERE id = ?')
            ->execute([$shareId]);
        $this->audit->record($shareId, 'opened', $uid, (string) $user['role']);
        $fresh = $this->load($shareId) ?? $row;
        if ($fresh['linked_at'] === null) {
            $this->followUp->link($fresh, $uid, (string) $user['role']);
            $fresh = $this->load($shareId) ?? $fresh;
        }

        return $fresh;
    }

    /**
     * Fiche minimale en lecture seule : identité, âge, adresse, soins en cours.
     * @param array<string, mixed> $share
     * @return array<string, mixed>
     */
    public function recordContent(array $share): array
    {
        $person = $this->profiles->beneficiary($this->subjectOfShare($share));

        return [
            'first_name' => $person['first_name'],
            'last_name' => $person['last_name'],
            'age' => $person['age'],
            'gender' => $person['gender'],
            'address' => $person['address'],
            'current_care' => $this->currentCare($share),
        ];
    }

    /**
     * Soins en cours de la personne soignée suivis par le professionnel qui partage.
     * @param array<string, mixed> $share
     * @return list<array{label: string, next_at: ?string, count: int}>
     */
    private function currentCare(array $share): array
    {
        $relativeSql = $share['relative_id'] !== null ? 'a.relative_id = ?' : 'a.relative_id IS NULL';
        $params = [(string) $share['patient_id']];
        if ($share['relative_id'] !== null) {
            $params[] = (string) $share['relative_id'];
        }
        $params[] = (string) $share['sharer_id'];
        $params[] = (string) $share['sharer_id'];
        $stmt = $this->db->prepare("
            SELECT COALESCE(c.name, a.type) AS label, MIN(a.scheduled_at) AS next_at, COUNT(*) AS n
            FROM appointments a
            LEFT JOIN care_categories c ON c.id = a.category_id
            WHERE a.patient_id = ? AND $relativeSql
              AND (a.assigned_nurse_id = ? OR a.created_by = ?)
              AND a.status IN ('pending', 'confirmed', 'inProgress', 'planned')
              AND a.scheduled_at >= CURDATE()
            GROUP BY label
            ORDER BY next_at
            LIMIT 20
        ");
        $stmt->execute($params);

        return array_map(static fn (array $r): array => [
            'label' => $r['label'] === 'blood_test' ? 'Prise de sang' : ($r['label'] === 'nursing' ? 'Soins infirmiers' : (string) $r['label']),
            'next_at' => $r['next_at'],
            'count' => (int) $r['n'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }

    /** @return array<string, mixed>|null */
    public function load(string $shareId): ?array
    {
        $stmt = $this->db->prepare('SELECT *, (expires_at <= NOW()) AS is_expired FROM patient_shares WHERE id = ?');
        $stmt->execute([$shareId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @return array<string, mixed>|null */
    public function byToken(string $token): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{40,64}$/', $token)) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT *, (expires_at <= NOW()) AS is_expired FROM patient_shares WHERE token_hash = ?');
        $stmt->execute([self::hashToken($token)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @param array<string, mixed> $row */
    public static function state(array $row): string
    {
        if ($row['revoked_at'] !== null) {
            return 'revoked';
        }
        if (($row['declined_at'] ?? null) !== null) {
            return 'declined';
        }
        // Rattaché au destinataire : actif jusqu'à révocation ou refus (le délai de 7 jours ne vaut que pour le lien).
        if (($row['linked_at'] ?? null) !== null) {
            return 'active';
        }
        // Comparaison faite par MySQL (même horloge que expires_at), voir is_expired dans les SELECT.
        if ((int) ($row['is_expired'] ?? 0) === 1) {
            return 'expired';
        }

        return $row['first_opened_at'] !== null ? 'opened' : 'pending';
    }

    /**
     * Partage en cours (lien valide ou rattaché) : ni révoqué, ni refusé, ni expiré avant rattachement.
     * @param array<string, mixed> $row
     */
    public static function isLive(array $row): bool
    {
        return in_array(self::state($row), ['pending', 'opened', 'active'], true);
    }

    /**
     * @param array<string, mixed>|null $row
     * @return array<string, mixed>
     */
    public function summary(?array $row, bool $withPatient = false): array
    {
        if ($row === null) {
            return [];
        }
        $out = [
            'id' => (string) $row['id'],
            'kind' => (string) $row['kind'],
            'channel' => (string) $row['channel'],
            'state' => self::state($row),
            'appointment_id' => $row['appointment_id'] !== null ? (string) $row['appointment_id'] : null,
            'patient_dossier_id' => $row['patient_dossier_id'] ?? null,
            'opinion_request_id' => $row['opinion_request_id'],
            'recipient' => [
                'first_name' => $this->profiles->decrypt($row['recipient_first_name_encrypted'], $row['recipient_first_name_dek']),
                'last_name' => $this->profiles->decrypt($row['recipient_last_name_encrypted'], $row['recipient_last_name_dek']),
                'profession' => (string) $row['recipient_profession'],
                'profession_label' => PatientShareProfiles::PROFESSIONS[(string) $row['recipient_profession']] ?? '',
                'registered' => $row['recipient_profile_id'] !== null,
            ],
            'created_at' => $row['created_at'],
            'expires_at' => $row['expires_at'],
            'revoked_at' => $row['revoked_at'],
            'first_opened_at' => $row['first_opened_at'],
            'last_opened_at' => $row['last_opened_at'],
            'linked_at' => $row['linked_at'] ?? null,
            'declined_at' => $row['declined_at'] ?? null,
        ];
        if ($row['kind'] === 'opinion' && $row['opinion_request_id'] !== null) {
            $answered = $this->db->prepare('SELECT answered_at, closed_at FROM opinion_requests WHERE id = ?');
            $answered->execute([$row['opinion_request_id']]);
            $req = $answered->fetch(PDO::FETCH_ASSOC) ?: [];
            $out['answered_at'] = $req['answered_at'] ?? null;
            $out['closed_at'] = $req['closed_at'] ?? null;
        }
        if ($row['recipient_profile_id'] !== null) {
            $out['recipient']['label'] = $this->profiles->sharerLabel((string) $row['recipient_profile_id']);
        }
        if ($withPatient) {
            $person = $this->profiles->beneficiary([
                'patient_id' => $row['patient_id'], 'relative_id' => $row['relative_id'], 'address_encrypted' => null, 'address_dek' => null,
            ]);
            $out['patient'] =['first_name' => $person['first_name'], 'last_name' => $person['last_name']];
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed> RDV accessible au professionnel (id, patient_id, relative_id, adresse chiffrée)
     */
    public function accessibleAppointment(array $user, string $appointmentId): array
    {
        if (!Validation::uuid($appointmentId)) {
            throw new HttpStatusException('Rendez-vous invalide', 400, 'INVALID_APPOINTMENT');
        }
        $ctx = AppointmentDetailAccess::loadAccessContext($this->db, $appointmentId);
        if ($ctx === null || ($ctx['row']['patient_id'] ?? '') === ''
            || !AppointmentDetailAccess::userHasDetailAccess($this->db, $user, $ctx['row'], $ctx['id'], $ctx['has_creation_batch_column'])
            || ($ctx['row']['patient_id'] ?? '') === ($user['user_id'] ?? '')) {
            throw HttpStatusException::notFound('Rendez-vous introuvable');
        }
        $stmt = $this->db->prepare('SELECT id, patient_id, relative_id, address_encrypted, address_dek FROM appointments WHERE id = ?');
        $stmt->execute([$ctx['id']]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: throw HttpStatusException::notFound('Rendez-vous introuvable');
    }

    /**
     * Personne concernée par un partage, depuis un RDV (appointment_id) ou la fiche patient (patient_id).
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     * @return array{appointment_id: ?string, patient_id: string, relative_id: ?string, dossier_id: string, address_encrypted: mixed, address_dek: mixed}
     */
    public function accessibleSubject(array $user, array $input): array
    {
        $appointmentId = trim((string) ($input['appointment_id'] ?? ''));
        if ($appointmentId !== '') {
            $appointment = $this->accessibleAppointment($user, $appointmentId);
            $relativeId = $appointment['relative_id'] ?: null;

            return [
                'appointment_id' => (string) $appointment['id'],
                'patient_id' => (string) $appointment['patient_id'],
                'relative_id' => $relativeId,
                'dossier_id' => $this->followUp->dossierId((string) $appointment['patient_id'], $relativeId),
                'address_encrypted' => $appointment['address_encrypted'],
                'address_dek' => $appointment['address_dek'],
            ];
        }
        $dossierId = trim((string) ($input['patient_id'] ?? ''));
        if (!Validation::uuid($dossierId) || $dossierId === ($user['user_id'] ?? '')) {
            throw HttpStatusException::notFound('Patient introuvable');
        }
        require_once __DIR__ . '/../../models/User.php';
        if (!(new User())->canStaffViewPatientProfile((string) $user['user_id'], (string) $user['role'], $dossierId)) {
            throw HttpStatusException::notFound('Patient introuvable');
        }
        if (PatientShareFollowUp::isRestricted($this->db, (string) $user['user_id'], $dossierId)) {
            throw new HttpStatusException('Patient partagé avec vous : seul le soignant qui le suit peut le partager.', 403, 'SHARED_PATIENT_NO_RESHARE');
        }
        $relative = RelativeProfile::resolve($this->db, $dossierId);
        $address = $this->db->prepare('SELECT address_encrypted, address_dek FROM profiles WHERE id = ? AND role = ?');
        $address->execute([$dossierId, 'patient']);
        $addr = $address->fetch(PDO::FETCH_ASSOC);
        if ($addr === false) {
            throw HttpStatusException::notFound('Patient introuvable');
        }

        return [
            'appointment_id' => null,
            'patient_id' => $relative !== null ? $relative['owner_id'] : $dossierId,
            'relative_id' => $relative['relative_id'] ?? null,
            'dossier_id' => $dossierId,
            'address_encrypted' => $addr['address_encrypted'] ?? null,
            'address_dek' => $addr['address_dek'] ?? null,
        ];
    }

    /**
     * Personne d'un partage (adresse du RDV, sinon celle de la fiche) pour PatientShareProfiles::beneficiary.
     * @param array<string, mixed> $share
     * @return array<string, mixed>
     */
    public function subjectOfShare(array $share): array
    {
        if (!empty($share['appointment_id'])) {
            $apt = $this->db->prepare('SELECT patient_id, relative_id, address_encrypted, address_dek FROM appointments WHERE id = ?');
            $apt->execute([(string) $share['appointment_id']]);
            $row = $apt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return $row;
            }
        }
        $addr = [];
        if (!empty($share['patient_dossier_id'])) {
            $stmt = $this->db->prepare('SELECT address_encrypted, address_dek FROM profiles WHERE id = ?');
            $stmt->execute([(string) $share['patient_dossier_id']]);
            $addr = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        }

        return [
            'patient_id' => $share['patient_id'],
            'relative_id' => $share['relative_id'],
            'address_encrypted' => $addr['address_encrypted'] ?? null,
            'address_dek' => $addr['address_dek'] ?? null,
        ];
    }

    /**
     * Professionnel inscrit choisi par la recherche : prénom, nom et profession tirés de son compte.
     * @return array{first_name: string, last_name: string, profession: string}|null
     */
    public function registeredRecipient(string $profileId, string $excludeId): ?array
    {
        if (!Validation::uuid($profileId) || $profileId === $excludeId) {
            return null;
        }
        $in = implode(',', array_fill(0, count(self::RECIPIENT_ROLES), '?'));
        $stmt = $this->db->prepare("SELECT role, emploi, first_name_encrypted, first_name_dek, last_name_encrypted, last_name_dek FROM profiles WHERE id = ? AND role IN ($in) LIMIT 1");
        $stmt->execute([$profileId, ...self::RECIPIENT_ROLES]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return [
            'first_name' => $this->profiles->decrypt($row['first_name_encrypted'], $row['first_name_dek']),
            'last_name' => $this->profiles->decrypt($row['last_name_encrypted'], $row['last_name_dek']),
            'profession' => PatientShareProfiles::professionKeyFor((string) $row['role'], (string) ($row['emploi'] ?? '')),
        ];
    }

    private function hasActiveRecordShare(string $dossierId, string $recipientId): bool
    {
        $stmt = $this->db->prepare("
            SELECT *, (expires_at <= NOW()) AS is_expired FROM patient_shares
            WHERE patient_dossier_id = ? AND recipient_profile_id = ? AND kind = 'record'
        ");
        $stmt->execute([$dossierId, $recipientId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            if (self::isLive($row)) {
                return true;
            }
        }

        return false;
    }

    private function roleOf(string $profileId): string
    {
        $stmt = $this->db->prepare('SELECT role FROM profiles WHERE id = ?');
        $stmt->execute([$profileId]);

        return (string) ($stmt->fetchColumn() ?: '');
    }

    /** @param array<string, mixed> $user */
    public function requireProRole(array $user): void
    {
        if (!in_array((string) ($user['role'] ?? ''), self::PRO_ROLES, true)) {
            throw HttpStatusException::forbidden('Réservé aux professionnels de santé');
        }
    }

    private static function newToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    private static function cleanName(mixed $value): string
    {
        $s = trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        return mb_substr($s, 0, 80);
    }
}
