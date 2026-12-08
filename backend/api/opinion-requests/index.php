<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/patient-share/http.php';
require_once __DIR__ . '/../../lib/patient-share/OpinionRequestService.php';

/** POST : nouvelle demande d'avis (motif, urgence, message). Les photos puis le partage suivent. */
share_api_cors(['POST', 'OPTIONS']);
$user = share_api_user();
$db = share_api_db();

share_api_run('opinion-requests/create', function () use ($user, $db): void {
    share_api_write_guard();
    $service = new OpinionRequestService($db, new PatientShareService($db));
    share_api_json(['success' => true, 'data' => $service->create($user, share_api_body())], 201);
});
