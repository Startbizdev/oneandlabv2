<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/patient-share/http.php';
require_once __DIR__ . '/../../lib/patient-share/PatientShareContent.php';

/** POST { token } : ouverture d'un lien personnel après connexion (le jeton ne passe jamais en paramètre d'URL d'API). */
share_api_cors(['POST', 'OPTIONS']);
$user = share_api_user();
$db = share_api_db();
$service = new PatientShareService($db);

share_api_run('shares/open', function () use ($user, $db, $service): void {
    share_api_write_guard();
    $share = $service->openByToken($user, trim((string) (share_api_body()['token'] ?? '')));
    share_api_json(['success' => true, 'data' => (new PatientShareContent($db, $service))->forViewer($share, $user)]);
});
