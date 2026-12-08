<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/patient-share/http.php';
require_once __DIR__ . '/../../lib/RateLimit.php';

/** Recherche exacte d'un professionnel inscrit par numéro, pour proposer l'envoi dans Cary. */
share_api_cors(['POST', 'OPTIONS']);
$user = share_api_user();
$service = new PatientShareService(share_api_db());

// POST : le numéro reste hors de l'URL (et donc des journaux du serveur web).
share_api_run('shares/lookup', function () use ($user, $service): void {
    share_api_write_guard();
    $service->requireProRole($user);
    if (!RateLimit::allow('share_recipient_lookup', (string) $user['user_id'], 60, 3600)) {
        throw new HttpStatusException('Trop de recherches, réessayez plus tard.', 429, 'RATE_LIMITED');
    }
    $phone = UserIdentityLookup::normalizeFrenchPatientPhoneDigits((string) (share_api_body()['phone'] ?? ''));
    if ($phone === null) {
        throw new HttpStatusException('Numéro de téléphone invalide (format français)', 422, 'INVALID_PHONE');
    }
    share_api_json(['success' => true, 'data' => $service->registeredProByPhone($phone, (string) $user['user_id'])]);
});
