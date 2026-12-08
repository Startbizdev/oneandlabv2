<?php

declare(strict_types=1);

require_once __DIR__ . '/../NotificationService.php';
require_once __DIR__ . '/OpinionRequestService.php';

/**
 * Notification dans Cary au destinataire inscrit d'un partage. Aucune donnée patient dans le texte
 * (il part aussi en push) : le contenu s'ouvre après connexion.
 */
final class PatientShareNotifier
{
    public function __construct(private PDO $db, private PatientShareService $shares)
    {
    }

    /** @param array<string, mixed> $share ligne patient_shares */
    public function notifyRecipient(array $share): void
    {
        $recipientId = (string) ($share['recipient_profile_id'] ?? '');
        if ($recipientId === '') {
            return;
        }
        $sharer = $this->shares->profiles()->sharerLabel((string) $share['sharer_id']);
        if ($share['kind'] === 'opinion') {
            $line = (new OpinionRequestService($this->db, $this->shares))->summaryLine((string) $share['opinion_request_id']);
            $title = $line['urgency'] === 'urgent' ? 'Demande d’avis urgente' : 'Demande d’avis';
            $message = $sharer . ' sollicite votre avis'
                . ($line['reason_label'] !== '' ? ' : ' . $line['reason_label'] : '')
                . ($line['urgency'] === '48h' ? ' (réponse souhaitée sous 48 h)' : '') . '.';
            $type = 'opinion_request_received';
        } else {
            $title = 'Fiche patient partagée';
            $message = $sharer . ' vous a partagé la fiche d’un patient.';
            $type = 'patient_share_received';
        }
        try {
            (new NotificationService())->createNotification($recipientId, $type, $title, $message, ['share_id' => (string) $share['id']]);
        } catch (Throwable $e) {
            error_log('[patient-share] notification destinataire : ' . $e->getMessage());
        }
    }
}
