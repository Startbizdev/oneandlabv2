<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/patient-share/http.php';
require_once __DIR__ . '/../../lib/patient-share/PatientShareContent.php';

/** GET : contenu d'un partage pour son destinataire rattaché (ou celui qui a partagé). */
share_api_cors(['GET', 'OPTIONS']);
$user = share_api_user();
$db = share_api_db();
$service = new PatientShareService($db);
$shareId = share_api_route_id('#/shares/([a-f0-9-]{36})#i');

share_api_run('shares/id', function () use ($user, $db, $service, $shareId): void {
    $share = $service->openById($user, $shareId);
    share_api_json(['success' => true, 'data' => (new PatientShareContent($db, $service))->forViewer($share, $user)]);
});
