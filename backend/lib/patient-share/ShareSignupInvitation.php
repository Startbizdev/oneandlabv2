<?php

declare(strict_types=1);

require_once __DIR__ . '/PatientShareService.php';

/**
 * Professionnel non inscrit arrivé par un lien de partage : sa demande d'inscription retient le partage
 * (jamais le jeton), l'administrateur voit « invité via un partage », et à la validation le partage est
 * rattaché au nouveau compte pour l'ouvrir directement après connexion.
 */
final class ShareSignupInvitation
{
    private PatientShareService $shares;

    public function __construct(private PDO $db, ?PatientShareService $shares = null)
    {
        $this->shares = $shares ?? new PatientShareService($db);
    }

    /** Partage encore ouvrable et non rattaché, d'après le jeton du lien ; sinon null (inscription normale). */
    public function shareIdForToken(string $token): ?string
    {
        $token = trim($token);
        if ($token === '' || strlen($token) > 128) {
            return null;
        }
        $row = $this->shares->byToken($token);
        if ($row === null || $row['recipient_profile_id'] !== null) {
            return null;
        }
        $state = PatientShareService::state($row);

        return in_array($state, ['pending', 'opened'], true) ? (string) $row['id'] : null;
    }

    /** Mention affichée à l'administrateur : « Invité via un partage de Shany A., infirmière ». */
    public function adminLabel(?string $shareId): ?string
    {
        if ($shareId === null || $shareId === '') {
            return null;
        }
        $row = $this->shares->load($shareId);
        if ($row === null) {
            return 'Invité via un partage';
        }

        return 'Invité via un partage de ' . $this->shares->profiles()->sharerLabel((string) $row['sharer_id']);
    }

    /**
     * À la validation de l'inscription : rattache le partage au compte créé s'il est encore libre et ouvrable,
     * le trace dans le journal et prévient le nouveau compte dans Cary.
     *
     * @return array{id: string, kind: string, path: string}|null destination après connexion
     */
    public function linkOnAccept(?string $shareId, string $profileId, string $role): ?array
    {
        if ($shareId === null || $shareId === '') {
            return null;
        }
        $row = $this->shares->load($shareId);
        if ($row === null || !in_array(PatientShareService::state($row), ['pending', 'opened'], true)) {
            return null;
        }
        if ($row['recipient_profile_id'] === null) {
            $claim = $this->db->prepare('UPDATE patient_shares SET recipient_profile_id = ? WHERE id = ? AND recipient_profile_id IS NULL AND revoked_at IS NULL');
            $claim->execute([$profileId, $shareId]);
            if ($claim->rowCount() === 0) {
                return null;
            }
            $this->shares->audit()->record($shareId, 'signup_linked', $profileId, $role);
            $linked = $this->shares->load($shareId);
            if ($linked !== null) {
                require_once __DIR__ . '/PatientShareNotifier.php';
                (new PatientShareNotifier($this->db, $this->shares))->notifyRecipient($linked);
            }
        } elseif ($row['recipient_profile_id'] !== $profileId) {
            return null;
        }

        return ['id' => $shareId, 'kind' => (string) $row['kind'], 'path' => '/partages/' . $shareId];
    }
}
