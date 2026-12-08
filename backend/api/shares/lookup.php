<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/patient-share/http.php';
require_once __DIR__ . '/../../lib/RateLimit.php';

/** Recherche exacte d'un professionnel inscrit par numéro, pour proposer l'envoi dans Cary. */
share_api_cors(['GET', 'OPTIONS']);
$user = share_api_user();
$service = new PatientShareService(share_api_db());

share_api_run('shares/lookup', function () use ($user, $service): void {
    $service->requireProRole($user);
    if (!RateLimit::allow('share_recipient_lookup', (string) $user['user_id'], 60, 3600)) {
        throw new HttpStatusException('Trop de recherches, réessayez plus tard.', 429, 'RATE_LIMITED');
    }
    $phone = UserIdentityLookup::normalizeFrenchPatientPhoneDigits((string) ($_GET['phone'] ?? ''));
    if ($phone === null) {
        throw new HttpStatusException('Numéro de téléphone invalide (format français)', 422, 'INVALID_PHONE');
    }
    share_api_json(['success' => true, 'data' => $service->registeredProByPhone($phone, (string) $user['user_id'])]);
});
