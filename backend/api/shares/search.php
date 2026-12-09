<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/patient-share/http.php';
require_once __DIR__ . '/../../lib/patient-share/PatientShareRecipientSearch.php';
require_once __DIR__ . '/../../lib/RateLimit.php';

/** POST { query, profession } : professionnels inscrits à qui partager (nom, prénom et/ou profession). */
share_api_cors(['POST', 'OPTIONS']);
$user = share_api_user();
$db = share_api_db();

// POST : la saisie reste hors de l'URL (et donc des journaux du serveur web).
share_api_run('shares/search', function () use ($user, $db): void {
    share_api_write_guard();
    $service = new PatientShareService($db);
    $service->requireProRole($user);
    if (!RateLimit::allow('share_recipient_search', (string) $user['user_id'], 120, 3600)) {
        throw new HttpStatusException('Trop de recherches, réessayez plus tard.', 429, 'RATE_LIMITED');
    }
    $body = share_api_body();
    $results = (new PatientShareRecipientSearch($db, $service))->search(
        (string) $user['user_id'],
        mb_substr((string) ($body['query'] ?? ''), 0, 80),
        (string) ($body['profession'] ?? '')
    );
    share_api_json(['success' => true, 'data' => $results]);
});
