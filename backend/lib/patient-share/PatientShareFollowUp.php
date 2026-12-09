<?php

declare(strict_types=1);

require_once __DIR__ . '/../RelativeProfile.php';
require_once __DIR__ . '/../DbSchemaCache.php';
require_once __DIR__ . '/../users/PatientProfessionalAccessService.php';
require_once __DIR__ . '/PatientShareAudit.php';
require_once __DIR__ . '/PatientShareProfiles.php';

/**
 * Suivi partagé : un partage de fiche ou une demande d'avis ouverte met le patient dans « Mes patients » du
 * destinataire (lien patient_professional_access d'origine « patient_share »), marqué « partagé par … ».
 * Demande d'avis : le médecin facture la téléexpertise, il voit donc aussi la carte Vitale (pas la mutuelle).
 * Révocation ou refus : le lien est retiré (et ceux ouverts depuis le partage), sauf soin en cours attribué.
 *
 * Tant que le destinataire ne suivait pas déjà ce patient, son accès est limité : pas de modification
 * ni de suppression de la fiche, pas de documents administratifs (carte Vitale, mutuelle…), pas de carnet
 * de santé ni de constantes, pas des discussions patient ↔ soignants.
 */
final class PatientShareFollowUp
{
    /** Documents administratifs masqués au destinataire d'un partage. */
    public const MASKED_DOCUMENT_TYPES = ['carte_vitale', 'carte_mutuelle', 'autres_assurances', 'attestation_droits_ame'];
    /** Documents de facturation (assurance maladie) rendus au médecin qui donne un avis. */
    public const OPINION_BILLING_DOCUMENT_TYPES = ['carte_vitale', 'attestation_droits_ame'];
    /** Partages qui mettent le patient dans « Mes patients » du destinataire. */
    public const PATIENT_LIST_KINDS = ['record', 'opinion'];
    private const PATIENT_LIST_KINDS_SQL = "('record', 'opinion')";
    /** Une consultation de la fiche tracée au plus une fois par heure et par destinataire. */
    private const VIEW_WINDOW_MINUTES = 60;

    /** @var array<string, bool> */
    private static array $restricted = [];

    public function __construct(private PDO $db, private ?PatientShareAudit $audit = null)
    {
        $this->audit ??= new PatientShareAudit($db);
    }

    public static function available(PDO $db): bool
    {
        return DbSchemaCache::tableHasColumn($db, 'patient_shares', 'linked_at');
    }

    /** Fiche suivie : celle du titulaire, ou la fiche du proche (créée au besoin). */
    public function dossierId(string $patientId, ?string $relativeId): string
    {
        return RelativeProfile::ensureAppointmentSubject($this->db, $patientId, $relativeId !== '' ? $relativeId : null);
    }

    /**
     * Rattache le partage au destinataire : fiche ou demande d'avis → ajout à « Mes patients ».
     *
     * @param array<string, mixed> $share ligne patient_shares
     */
    public function link(array $share, string $recipientId, string $recipientRole): void
    {
        $shareId = (string) $share['id'];
        $dossierId = (string) ($share['patient_dossier_id'] ?? '');
        if ($dossierId === '') {
            $dossierId = $this->dossierId((string) $share['patient_id'], $share['relative_id'] !== null ? (string) $share['relative_id'] : null);
            $this->db->prepare('UPDATE patient_shares SET patient_dossier_id = ? WHERE id = ?')->execute([$dossierId, $shareId]);
        }
        $linked = $this->db->prepare('UPDATE patient_shares SET linked_at = NOW() WHERE id = ? AND linked_at IS NULL AND recipient_profile_id = ?');
        $linked->execute([$shareId, $recipientId]);
        if ($linked->rowCount() === 0 || !in_array($share['kind'], self::PATIENT_LIST_KINDS, true)) {
            return;
        }
        (new PatientProfessionalAccessService($this->db))->linkPatientProfessional($dossierId, $recipientId, null, 'patient_share', true);
        $this->audit->record($shareId, 'added_to_list', $recipientId, $recipientRole);
        self::$restricted = [];
    }

    /**
     * Fin du partage (révocation, refus) : le patient sort de la liste du destinataire, sauf s'il le suivait avant
     * ou si un autre partage actif le lui donne encore. Un soin en cours qui lui est attribué le garde visible
     * jusqu'à sa fin (règle existante de « Mes patients »).
     *
     * @param array<string, mixed> $share ligne patient_shares (avant la révocation ou le refus)
     */
    public function unlink(array $share): void
    {
        self::$restricted = [];
        $recipientId = (string) ($share['recipient_profile_id'] ?? '');
        $dossierId = (string) ($share['patient_dossier_id'] ?? '');
        if (!in_array($share['kind'], self::PATIENT_LIST_KINDS, true) || $recipientId === '' || $dossierId === '' || $share['linked_at'] === null) {
            return;
        }
        $other = $this->db->prepare("
            SELECT 1 FROM patient_shares
            WHERE patient_dossier_id = ? AND recipient_profile_id = ? AND kind IN " . self::PATIENT_LIST_KINDS_SQL . " AND id <> ?
              AND linked_at IS NOT NULL AND revoked_at IS NULL AND declined_at IS NULL
            LIMIT 1
        ");
        $other->execute([$dossierId, $recipientId, (string) $share['id']]);
        if ($other->fetchColumn() !== false) {
            return;
        }
        // Liens ouverts depuis le partage (le partage lui-même, RDV créés ensuite) ; jamais un lien antérieur.
        $this->db->prepare("
            DELETE FROM patient_professional_access
            WHERE patient_id = ? AND professional_id = ?
              AND (source = 'patient_share' OR (source IN ('appointment_linked', 'manual_link') AND created_at >= ?))
        ")->execute([$dossierId, $recipientId, (string) $share['linked_at']]);
    }

    /**
     * Le destinataire ne connaît ce patient que par un partage actif : accès limité (voir la classe).
     */
    public static function isRestricted(PDO $db, string $userId, string $dossierId): bool
    {
        if ($userId === '' || $dossierId === '' || !self::available($db)) {
            return false;
        }
        $key = $userId . '|' . $dossierId;
        if (array_key_exists($key, self::$restricted)) {
            return self::$restricted[$key];
        }
        $stmt = $db->prepare("
            SELECT MIN(s.linked_at) FROM patient_shares s
            WHERE s.recipient_profile_id = ? AND s.patient_dossier_id = ? AND s.kind IN " . self::PATIENT_LIST_KINDS_SQL . "
              AND s.linked_at IS NOT NULL AND s.revoked_at IS NULL AND s.declined_at IS NULL
        ");
        $stmt->execute([$userId, $dossierId]);
        $since = $stmt->fetchColumn();
        if ($since === false || $since === null) {
            return self::$restricted[$key] = false;
        }
        $own = $db->prepare("
            SELECT 1 FROM profiles WHERE id = ? AND created_by = ?
            UNION ALL
            SELECT 1 FROM patient_professional_access
            WHERE patient_id = ? AND professional_id = ? AND source <> 'patient_share' AND created_at < ?
            LIMIT 1
        ");
        $own->execute([$dossierId, $userId, $dossierId, $userId, (string) $since]);

        return self::$restricted[$key] = $own->fetchColumn() === false;
    }

    /**
     * Documents administratifs masqués à ce professionnel pour ce dossier : aucun s'il suivait déjà le patient ;
     * la mutuelle seulement s'il a reçu une demande d'avis (il facture la téléexpertise) ; sinon tous.
     *
     * @param array<string, mixed> $user
     * @return list<string>
     */
    public static function maskedDocumentTypes(PDO $db, array $user, string $dossierId): array
    {
        if (!self::isRestrictedViewer($db, $user, $dossierId)) {
            return [];
        }
        $stmt = $db->prepare("
            SELECT 1 FROM patient_shares
            WHERE recipient_profile_id = ? AND patient_dossier_id = ? AND kind = 'opinion'
              AND linked_at IS NOT NULL AND revoked_at IS NULL AND declined_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([(string) ($user['user_id'] ?? ''), $dossierId]);
        if ($stmt->fetchColumn() === false) {
            return self::MASKED_DOCUMENT_TYPES;
        }

        return array_values(array_diff(self::MASKED_DOCUMENT_TYPES, self::OPINION_BILLING_DOCUMENT_TYPES));
    }

    /** @param array<string, mixed> $user */
    public static function isRestrictedViewer(PDO $db, array $user, string $dossierId): bool
    {
        return in_array((string) ($user['role'] ?? ''), ['pro', 'nurse'], true)
            && self::isRestricted($db, (string) ($user['user_id'] ?? ''), $dossierId);
    }

    /**
     * Partage(s) liés à la fiche, vus par le professionnel connecté : reçus (« partagé par … ») et envoyés.
     *
     * @param array<string, mixed> $user
     * @return array{received: list<array<string, mixed>>, sent: list<array<string, mixed>>, restricted: bool}
     */
    public function forPatientFile(array $user, string $dossierId, PatientShareProfiles $profiles): array
    {
        $uid = (string) ($user['user_id'] ?? '');
        $out = ['received' => [], 'sent' => [], 'restricted' => false];
        if ($uid === '' || !self::available($this->db)) {
            return $out;
        }
        $stmt = $this->db->prepare("
            SELECT id, kind, sharer_id, recipient_profile_id, linked_at, created_at
            FROM patient_shares
            WHERE patient_dossier_id = ? AND kind IN " . self::PATIENT_LIST_KINDS_SQL . " AND linked_at IS NOT NULL
              AND revoked_at IS NULL AND declined_at IS NULL AND (recipient_profile_id = ? OR sharer_id = ?)
            ORDER BY linked_at
        ");
        $stmt->execute([$dossierId, $uid, $uid]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            if ($row['recipient_profile_id'] === $uid) {
                $out['received'][] = [
                    'share_id' => (string) $row['id'],
                    'shared_by' => $profiles->sharerLabel((string) $row['sharer_id']),
                    'since' => (string) $row['linked_at'],
                ];
            } elseif ($row['kind'] === 'record') {
                // Demandes d'avis envoyées : déjà listées dans la carte « Demandes d'avis » de la fiche.
                $seen = $this->db->prepare("
                    SELECT MAX(created_at) FROM patient_share_events
                    WHERE share_id = ? AND actor_profile_id = ? AND event IN ('opened', 'viewed')
                ");
                $seen->execute([(string) $row['id'], (string) $row['recipient_profile_id']]);
                $lastViewed = $seen->fetchColumn();
                $out['sent'][] = [
                    'share_id' => (string) $row['id'],
                    'shared_with' => $profiles->sharerLabel((string) $row['recipient_profile_id']),
                    'since' => (string) $row['linked_at'],
                    'last_viewed_at' => $lastViewed ? (string) $lastViewed : null,
                ];
            }
        }
        $out['restricted'] = self::isRestrictedViewer($this->db, $user, $dossierId);

        return $out;
    }

    /**
     * « Mes patients » : ajoute shared_by (« Shany A., infirmière ») aux patients reçus par partage.
     *
     * @param array<string, mixed> $user
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function decorateList(array $user, array $rows, PatientShareProfiles $profiles): array
    {
        $ids = array_values(array_filter(array_map(static fn (array $r): string => (string) ($r['id'] ?? ''), $rows)));
        if ($ids === [] || !in_array((string) ($user['role'] ?? ''), ['pro', 'nurse'], true) || !self::available($this->db)) {
            return $rows;
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("
            SELECT patient_dossier_id, sharer_id FROM patient_shares
            WHERE recipient_profile_id = ? AND kind IN " . self::PATIENT_LIST_KINDS_SQL . " AND linked_at IS NOT NULL
              AND revoked_at IS NULL AND declined_at IS NULL AND patient_dossier_id IN ($in)
            ORDER BY linked_at
        ");
        $stmt->execute([(string) $user['user_id'], ...$ids]);
        $sharedBy = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $sharedBy[(string) $row['patient_dossier_id']] ??= $profiles->sharerLabel((string) $row['sharer_id']);
        }
        foreach ($rows as &$row) {
            $row['shared_by'] = $sharedBy[(string) ($row['id'] ?? '')] ?? null;
        }
        unset($row);

        return $rows;
    }

    /**
     * Consultation de la fiche par le destinataire : tracée dans le journal du partage (au plus une fois par heure).
     *
     * @param array<string, mixed> $user
     */
    public function recordView(array $user, string $dossierId): void
    {
        $uid = (string) ($user['user_id'] ?? '');
        if ($uid === '' || !self::available($this->db)) {
            return;
        }
        $stmt = $this->db->prepare("
            SELECT s.id FROM patient_shares s
            WHERE s.recipient_profile_id = ? AND s.patient_dossier_id = ? AND s.kind IN " . self::PATIENT_LIST_KINDS_SQL . "
              AND s.linked_at IS NOT NULL AND s.revoked_at IS NULL AND s.declined_at IS NULL
              AND NOT EXISTS (
                  SELECT 1 FROM patient_share_events e
                  WHERE e.share_id = s.id AND e.event = 'viewed' AND e.actor_profile_id = ?
                    AND e.created_at > NOW(3) - INTERVAL " . self::VIEW_WINDOW_MINUTES . ' MINUTE
              )
        ');
        $stmt->execute([$uid, $dossierId, $uid]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) ?: [] as $shareId) {
            $this->audit->record((string) $shareId, 'viewed', $uid, (string) ($user['role'] ?? ''));
        }
    }

    /** Vide le cache des droits (tests, fin de requête). */
    public static function forget(): void
    {
        self::$restricted = [];
    }
}
