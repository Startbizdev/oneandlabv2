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

/**
 * Partage d'une fiche patient ou d'une demande d'avis avec un professionnel.
 *
 * Lien personnel : un jeton aléatoire par destinataire (seul son SHA-256 est stocké), valable 7 jours,
 * révocable, réouvrable tant qu'il est valide. Le premier compte professionnel qui l'ouvre en devient
 * le destinataire ; tout autre compte est refusé. Aucune donnée patient dans l'URL.
 */
final class PatientShareService
{
    public const TTL_DAYS = 7;
    /** Rôles qui partagent et qui reçoivent un partage. */
    public const PRO_ROLES = ['nurse', 'pro', 'preleveur'];

    private PatientShareAudit $audit;
    private PatientShareProfiles $profiles;

    public function __construct(private PDO $db, private ?Crypto $crypto = null)
    {
        $this->crypto ??= new Crypto();
        $this->audit = new PatientShareAudit($db);
        $this->profiles = new PatientShareProfiles($db, $this->crypto);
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
     * @param array<string, mixed> $input appointment_id, kind, opinion_request_id, recipient{first_name,last_name,profession,phone}, recipient_profile_id, patient_informed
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
            $stmt = $this->db->prepare('SELECT appointment_id FROM opinion_requests WHERE id = ? AND requester_id = ?');
            $stmt->execute([$opinionId, $sharerId]);
            $appointmentId = (string) ($stmt->fetchColumn() ?: '');
            if ($appointmentId === '') {
                throw HttpStatusException::notFound('Demande d\'avis introuvable');
            }
        } else {
            $appointmentId = trim((string) ($input['appointment_id'] ?? ''));
        }
        $appointment = $this->accessibleAppointment($user, $appointmentId);

        $recipient = is_array($input['recipient'] ?? null) ? $input['recipient'] : [];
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
        $recipientProfileId = trim((string) ($input['recipient_profile_id'] ?? ''));
        if ($recipientProfileId !== '') {
            $match = $this->registeredProByPhone($phone, $sharerId);
            if ($match === null || $match['id'] !== $recipientProfileId) {
                throw new HttpStatusException('Destinataire introuvable pour ce numéro', 422, 'RECIPIENT_MISMATCH');
            }
        }
        $channel = $recipientProfileId !== '' ? 'in_app' : 'whatsapp';
        $token = $channel === 'whatsapp' ? self::newToken() : null;

        $id = Uuid::v4();
        $enc = fn (string $v): array => $this->crypto->encryptField($v);
        [$fe, $le, $pe] = [$enc($first), $enc($last), $enc($phone)];
        $this->db->prepare('
            INSERT INTO patient_shares (
                id, kind, sharer_id, appointment_id, patient_id, relative_id, opinion_request_id, channel,
                recipient_profile_id, recipient_first_name_encrypted, recipient_first_name_dek,
                recipient_last_name_encrypted, recipient_last_name_dek, recipient_profession,
                recipient_phone_encrypted, recipient_phone_dek, recipient_phone_hash, token_hash,
                patient_informed_at, expires_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ' . self::TTL_DAYS . ' DAY))
        ')->execute([
            $id, $kind, $sharerId, $appointment['id'], $appointment['patient_id'], $appointment['relative_id'] ?: null, $opinionId, $channel,
            $recipientProfileId !== '' ? $recipientProfileId : null, $fe['encrypted'], $fe['dek'],
            $le['encrypted'], $le['dek'], $profession,
            $pe['encrypted'], $pe['dek'], UserIdentityLookup::patientPhoneDigitsHash($phone), $token !== null ? self::hashToken($token) : null,
        ]);
        $this->audit->record($id, 'created', $sharerId, (string) $user['role']);
        $row = $this->load($id);
        if ($channel === 'in_app' && $row !== null) {
            require_once __DIR__ . '/PatientShareNotifier.php';
            (new PatientShareNotifier($this->db, $this))->notifyRecipient($row);
        }

        $path = $token !== null ? self::publicPath($kind, $token) : null;

        return [
            'share' => $this->summary($row),
            'token' => $token,
            'path' => $path,
            'whatsapp' => $path !== null ? $this->whatsappInvite($kind, $sharerId, $appointment, $opinionId, $profession, $first, $last, $phone, $path) : null,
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
        $in = implode(',', array_fill(0, count(self::PRO_ROLES), '?'));
        $stmt = $this->db->prepare("SELECT id FROM profiles WHERE phone_digits_hash = ? AND role IN ($in) AND id <> ? LIMIT 1");
        $stmt->execute([$hash, ...self::PRO_ROLES, $excludeId]);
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
        }

        return $this->summary($this->load($shareId), true);
    }

    /**
     * Journal de traçabilité d'un partage : qui a partagé, à qui, quand, qui a consulté, révocations.
     * Réservé à celui qui a partagé et à l'administration.
     * @param array<string, mixed> $user
     * @return array{share: array<string, mixed>, sharer: string, events: list<array<string, mixed>>}
     */
    public function journal(array $user, string $shareId): array
    {
        $row = $this->load($shareId);
        $isAdmin = ($user['role'] ?? '') === 'super_admin';
        if ($row === null || (!$isAdmin && $row['sharer_id'] !== ($user['user_id'] ?? ''))) {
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
        if ($state === 'revoked' || $state === 'expired') {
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
        $this->requireProRole($user);
        $state = self::state($row);
        if ($state === 'revoked' || $state === 'expired') {
            throw new HttpStatusException(
                $state === 'revoked' ? 'Ce partage a été révoqué.' : 'Ce lien a expiré.',
                410,
                $state === 'revoked' ? 'SHARE_REVOKED' : 'SHARE_EXPIRED'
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

        return $this->load($shareId) ?? $row;
    }

    /**
     * Fiche minimale en lecture seule : identité, âge, adresse, soins en cours.
     * @param array<string, mixed> $share
     * @return array<string, mixed>
     */
    public function recordContent(array $share): array
    {
        $apt = $this->db->prepare('SELECT id, patient_id, relative_id, address_encrypted, address_dek FROM appointments WHERE id = ?');
        $apt->execute([(string) $share['appointment_id']]);
        $appointment = $apt->fetch(PDO::FETCH_ASSOC) ?: [
            'patient_id' => $share['patient_id'], 'relative_id' => $share['relative_id'], 'address_encrypted' => null, 'address_dek' => null,
        ];
        $person = $this->profiles->beneficiary($appointment);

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
    private function byToken(string $token): ?array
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
        // Comparaison faite par MySQL (même horloge que expires_at), voir is_expired dans les SELECT.
        if ((int) ($row['is_expired'] ?? 0) === 1) {
            return 'expired';
        }

        return $row['first_opened_at'] !== null ? 'opened' : 'pending';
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
            'appointment_id' => (string) $row['appointment_id'],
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
        ];
        if ($row['kind'] === 'opinion' && $row['opinion_request_id'] !== null) {
            $answered = $this->db->prepare('SELECT answered_at FROM opinion_requests WHERE id = ?');
            $answered->execute([$row['opinion_request_id']]);
            $out['answered_at'] = $answered->fetchColumn() ?: null;
        }
        if ($withPatient) {
            $person = $this->profiles->beneficiary([
                'patient_id' => $row['patient_id'], 'relative_id' => $row['relative_id'], 'address_encrypted' => null, 'address_dek' => null,
            ]);
            $out['patient'] = ['first_name' => $person['first_name'], 'last_name' => $person['last_name']];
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
