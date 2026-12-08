<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../lib/patient-share/http.php';
require_once __DIR__ . '/../../../lib/patient-share/OpinionRequestService.php';

/** POST multipart (champ « photo ») : photo de la demande, 3 au plus, chiffrée. */
share_api_cors(['POST', 'OPTIONS']);
$user = share_api_user();
$db = share_api_db();
$requestId = share_api_route_id('#/opinion-requests/([a-f0-9-]{36})/photos#i');

share_api_run('opinion-requests/photos', function () use ($user, $db, $requestId): void {
    share_api_write_guard();
    $service = new OpinionRequestService($db, new PatientShareService($db));
    share_api_json(['success' => true, 'data' => $service->addRequestPhoto($user, $requestId, $_FILES['photo'] ?? null)], 201);
});
