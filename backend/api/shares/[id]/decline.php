<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../lib/patient-share/http.php';

/** POST : le destinataire refuse le partage (le patient sort de sa liste, celui qui a partagé est prévenu). */
share_api_cors(['POST', 'OPTIONS']);
$user = share_api_user();
$service = new PatientShareService(share_api_db());
$shareId = share_api_route_id('#/shares/([a-f0-9-]{36})/decline#i');

share_api_run('shares/decline', function () use ($user, $service, $shareId): void {
    share_api_write_guard();
    share_api_json(['success' => true, 'data' => $service->decline($user, $shareId)]);
});
