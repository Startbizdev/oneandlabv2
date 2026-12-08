<?php

declare(strict_types=1);

require_once __DIR__ . '/../Logger.php';

/**
 * Journal des partages (patient_share_events) : ajout seul, jamais modifié ni supprimé
 * (déclencheurs MySQL). Chaque événement est recopié dans access_logs, le journal d'accès HDS.
 */
final class PatientShareAudit
{
    public const EVENTS = ['created', 'link_viewed', 'opened', 'refused', 'revoked', 'opinion_answered'];

    public function __construct(private PDO $db)
    {
    }

    public function record(string $shareId, string $event, ?string $actorId = null, ?string $actorRole = null): void
    {
        if (!in_array($event, self::EVENTS, true)) {
            throw new InvalidArgumentException('Événement de partage inconnu : ' . $event);
        }
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        $this->db->prepare('INSERT INTO patient_share_events (share_id, event, actor_profile_id, ip_hash) VALUES (?, ?, ?, ?)')
            ->execute([$shareId, $event, $actorId, $ip !== '' ? hash('sha256', 'share-ip|' . $ip) : null]);

        try {
            (new Logger())->log($actorId, $actorRole, 'patient_share_' . $event, 'patient_share', $shareId, null);
        } catch (Throwable $e) {
            error_log('[patient-share] access_logs : ' . $e->getMessage());
        }
    }

    /**
     * @return list<array{event: string, actor_profile_id: ?string, created_at: string}>
     */
    public function forShare(string $shareId): array
    {
        $stmt = $this->db->prepare('
            SELECT event, actor_profile_id, created_at
            FROM patient_share_events WHERE share_id = ? ORDER BY id ASC
        ');
        $stmt->execute([$shareId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
