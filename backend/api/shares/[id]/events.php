<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../lib/patient-share/http.php';

/** GET : journal de traçabilité d'un partage (celui qui a partagé, administration). */
share_api_cors(['GET', 'OPTIONS']);
$user = share_api_user();
$service = new PatientShareService(share_api_db());
$shareId = share_api_route_id('#/shares/([a-f0-9-]{36})/events#i');

share_api_run('shares/events', function () use ($user, $service, $shareId): void {
    share_api_json(['success' => true, 'data' => $service->journal($user, $shareId)]);
});
