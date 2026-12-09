<?php

declare(strict_types=1);

require_once __DIR__ . '/PatientShareService.php';
require_once __DIR__ . '/OpinionRequestService.php';

/**
 * Demandes d'avis retrouvables après coup :
 * - dans la fiche du patient, pour le demandeur et pour le destinataire rattaché (état, motif, interlocuteur) ;
 * - dans l'espace du destinataire, qui ne suit pas forcément ce patient : la demande ne l'ajoute pas à
 *   « Mes patients » et n'affiche que l'identité que la demande montre déjà (prénom, nom si joint).
 * Ni le message ni la réponse ne sont repris ici : ils restent dans la demande et sa discussion.
 */
final class OpinionRequestHistory
{
    public function __construct(private PDO $db, private PatientShareService $shares)
    {
    }

    public static function available(PDO $db): bool
    {
        return DbSchemaCache::tableHasColumn($db, 'opinion_requests', 'patient_dossier_id')
            && DbSchemaCache::tableHasColumn($db, 'opinion_requests', 'closed_at');
    }

    /**
     * Demandes d'avis portant sur cette fiche, envoyées ou reçues par l'utilisateur, plus récentes d'abord.
     *
     * @param array<string, mixed> $user
     * @return list<array<string, mixed>>
     */
    public function forDossier(array $user, string $dossierId): array
    {
        $uid = (string) ($user['user_id'] ?? '');
        if ($uid === '' || $dossierId === '' || !self::available($this->db)) {
            return [];
        }
        $stmt = $this->db->prepare("
            SELECT s.*, (s.expires_at <= NOW()) AS is_expired,
                   r.reason, r.urgency, r.requester_id, r.answered_at AS opinion_answered_at, r.closed_at AS opinion_closed_at,
                   r.created_at AS requested_at
            FROM patient_shares s
            JOIN opinion_requests r ON r.id = s.opinion_request_id
            WHERE s.kind = 'opinion' AND r.patient_dossier_id = ?
              AND (r.requester_id = ? OR (s.recipient_profile_id = ? AND s.linked_at IS NOT NULL AND s.revoked_at IS NULL AND s.declined_at IS NULL))
            ORDER BY r.created_at DESC, s.created_at DESC
            LIMIT 50
        ");
        $stmt->execute([$dossierId, $uid, $uid]);

        return array_map(
            fn (array $row): array => $this->item($row, $uid),
            $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []
        );
    }

    /**
     * Demandes d'avis reçues par un professionnel (rattachées, ni révoquées ni refusées), plus récentes d'abord.
     *
     * @param array<string, mixed> $user
     * @return list<array<string, mixed>>
     */
    public function received(array $user, int $limit = 100): array
    {
        $this->shares->requireProRole($user);
        $uid = (string) $user['user_id'];
        if (!self::available($this->db)) {
            return [];
        }
        $stmt = $this->db->prepare("
            SELECT s.*, (s.expires_at <= NOW()) AS is_expired,
                   r.reason, r.urgency, r.requester_id, r.answered_at AS opinion_answered_at, r.closed_at AS opinion_closed_at,
                   r.created_at AS requested_at, r.include_full_identity,
                   r.appointment_id AS request_appointment_id, r.patient_id AS request_patient_id,
                   r.relative_id AS request_relative_id, r.patient_dossier_id AS request_dossier_id
            FROM patient_shares s
            JOIN opinion_requests r ON r.id = s.opinion_request_id
            WHERE s.kind = 'opinion' AND s.recipient_profile_id = ? AND s.linked_at IS NOT NULL
              AND s.revoked_at IS NULL AND s.declined_at IS NULL
            ORDER BY COALESCE(r.answered_at, r.created_at) DESC
            LIMIT " . max(1, min($limit, 200)));
        $stmt->execute([$uid]);
        $profiles = $this->shares->profiles();
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $person = $profiles->beneficiary($this->shares->subjectOfShare([
                'appointment_id' => $row['request_appointment_id'],
                'patient_id' => $row['request_patient_id'],
                'relative_id' => $row['request_relative_id'],
                'patient_dossier_id' => $row['request_dossier_id'],
            ]));
            $item = $this->item($row, $uid);
            $item['patient'] = [
                'first_name' => $person['first_name'],
                'last_name' => (int) $row['include_full_identity'] === 1 ? $person['last_name'] : null,
            ];
            $out[] = $item;
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $row patient_shares + colonnes de la demande
     * @return array<string, mixed>
     */
    private function item(array $row, string $uid): array
    {
        $profiles = $this->shares->profiles();
        $sent = (string) $row['requester_id'] === $uid;
        if ($sent) {
            $counterpart = $row['recipient_profile_id'] !== null
                ? $profiles->sharerLabel((string) $row['recipient_profile_id'])
                : trim($profiles->decrypt($row['recipient_first_name_encrypted'], $row['recipient_first_name_dek']) . ' '
                    . $profiles->decrypt($row['recipient_last_name_encrypted'], $row['recipient_last_name_dek']));
        } else {
            $counterpart = $profiles->sharerLabel((string) $row['requester_id']);
        }
        $shareState = PatientShareService::state($row);
        $status = match (true) {
            $row['opinion_closed_at'] !== null => 'closed',
            $row['opinion_answered_at'] !== null => 'answered',
            in_array($shareState, ['revoked', 'declined', 'expired'], true) => $shareState,
            default => 'waiting',
        };

        return [
            'share_id' => (string) $row['id'],
            'direction' => $sent ? 'sent' : 'received',
            'counterpart' => $counterpart,
            'reason_label' => OpinionRequestService::REASONS[(string) $row['reason']] ?? '',
            'urgency' => (string) $row['urgency'],
            'urgency_label' => OpinionRequestService::URGENCIES[(string) $row['urgency']] ?? '',
            'status' => $status,
            'requested_at' => (string) $row['requested_at'],
            'answered_at' => $row['opinion_answered_at'] !== null ? (string) $row['opinion_answered_at'] : null,
            'closed_at' => $row['opinion_closed_at'] !== null ? (string) $row['opinion_closed_at'] : null,
        ];
    }
}
