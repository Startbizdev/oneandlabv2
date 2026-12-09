<?php

declare(strict_types=1);

require_once __DIR__ . '/../NotificationService.php';
require_once __DIR__ . '/OpinionRequestService.php';

/**
 * Notifications du partage. Fiche : prénom, âge et secteur du patient seulement (le texte part aussi en push) ;
 * demande d'avis : aucune donnée patient. Le reste s'ouvre après connexion.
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
            // « Nouvelle demande d'avis · Sous 48 h » — « Shany A., infirmière — Motif : Plaie — 1 photo jointe »
            $title = 'Nouvelle demande d’avis · ' . $line['urgency_label'];
            $parts = [$sharer];
            if ($line['reason_label'] !== '') {
                $parts[] = 'Motif : ' . $line['reason_label'];
            }
            if ($line['photo_count'] > 0) {
                $parts[] = $line['photo_count'] . ($line['photo_count'] > 1 ? ' photos jointes' : ' photo jointe');
            }
            $message = implode(' — ', $parts);
            $type = 'opinion_request_received';
        } else {
            // Avant connexion : prénom, âge et secteur seulement (jamais le nom, aucune donnée médicale).
            $person = $this->shares->profiles()->beneficiary($this->shares->subjectOfShare($share));
            $who = $person['first_name'] !== '' ? $person['first_name'] : 'un patient';
            if ($person['age'] !== null) {
                $who .= ', ' . $person['age'] . ' ans';
            }
            if ($person['sector'] !== '') {
                $who .= ' (' . $person['sector'] . ')';
            }
            $title = 'Patient partagé avec vous';
            $message = $sharer . ' vous a partagé la fiche de ' . $who . '. Il est ajouté à vos patients.';
            $type = 'patient_share_received';
        }
        try {
            (new NotificationService())->createNotification($recipientId, $type, $title, $message, ['share_id' => (string) $share['id']]);
        } catch (Throwable $e) {
            error_log('[patient-share] notification destinataire : ' . $e->getMessage());
        }
    }

    /** @param array<string, mixed> $share ligne patient_shares */
    public function notifySharerDeclined(array $share): void
    {
        $recipientId = (string) ($share['recipient_profile_id'] ?? '');
        $who = $recipientId !== '' ? $this->shares->profiles()->sharerLabel($recipientId) : 'Le destinataire';
        $what = $share['kind'] === 'opinion' ? 'votre demande d’avis' : 'le partage de la fiche';
        try {
            (new NotificationService())->createNotification(
                (string) $share['sharer_id'],
                'patient_share_declined',
                'Partage refusé',
                $who . ' a refusé ' . $what . '.',
                ['share_id' => (string) $share['id']]
            );
        } catch (Throwable $e) {
            error_log('[patient-share] notification refus : ' . $e->getMessage());
        }
    }
}
