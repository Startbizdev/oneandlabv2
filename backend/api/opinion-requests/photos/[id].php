<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../lib/patient-share/http.php';
require_once __DIR__ . '/../../../lib/patient-share/OpinionRequestService.php';

/** GET : photo déchiffrée (demandeur ou destinataire d'un partage valide), jamais mise en cache. */
share_api_cors(['GET', 'OPTIONS']);
$user = share_api_user();
$db = share_api_db();
$photoId = share_api_route_id('#/opinion-requests/photos/([a-f0-9-]{36})#i');

share_api_run('opinion-requests/photo', function () use ($user, $db, $photoId): void {
    $photo = (new OpinionRequestService($db, new PatientShareService($db)))->photo($user, $photoId);
    header('Content-Type: ' . $photo['mime_type']);
    header('Content-Length: ' . strlen($photo['bytes']));
    header('Content-Disposition: inline; filename="avis"');
    header('X-Content-Type-Options: nosniff');
    echo $photo['bytes'];
    exit;
});
