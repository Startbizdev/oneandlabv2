<?php

declare(strict_types=1);

require_once __DIR__ . '/PatientShareService.php';
require_once __DIR__ . '/PatientShareConversation.php';

/** Ce que voit le destinataire après connexion (fiche minimale ou demande d'avis). */
final class PatientShareContent
{
    public function __construct(private PDO $db, private PatientShareService $service)
    {
    }

    /**
     * @param array<string, mixed> $share
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function forViewer(array $share, array $user): array
    {
        $isSharer = $share['sharer_id'] === ($user['user_id'] ?? null);
        $state = PatientShareService::state($share);
        $out = [
            'share' => $this->service->summary($share),
            'kind' => (string) $share['kind'],
            'sharer' => $this->service->profiles()->sharerLabel((string) $share['sharer_id']),
            'is_sharer' => $isSharer,
            // Fiche partagée : le destinataire l'ouvre dans « Mes patients » (/patients/{patient_dossier_id}).
            'patient_dossier_id' => $share['patient_dossier_id'] ?? null,
            'can_decline' => !$isSharer && $state === 'active',
            'can_chat' => PatientShareConversation::canRead($user, $share),
        ];
        if ($share['kind'] === 'record') {
            $out['record'] = $this->service->recordContent($share);
        } else {
            require_once __DIR__ . '/OpinionRequestService.php';
            $out['opinion'] = (new OpinionRequestService($this->db, $this->service))->view($share, $user);
        }

        return $out;
    }
}
