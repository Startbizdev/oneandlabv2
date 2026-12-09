<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../lib/patient-share/http.php';
require_once __DIR__ . '/../../../lib/patient-share/OpinionRequestService.php';
require_once __DIR__ . '/../../../lib/patient-share/PatientShareContent.php';

/** POST : le demandeur clôt sa demande d'avis (discussion en lecture seule, destinataire prévenu). */
share_api_cors(['POST', 'OPTIONS']);
$user = share_api_user();
$db = share_api_db();
$shareId = share_api_route_id('#/shares/([a-f0-9-]{36})/close#i');

share_api_run('shares/close', function () use ($user, $db, $shareId): void {
    share_api_write_guard();
    $shares = new PatientShareService($db);
    (new OpinionRequestService($db, $shares))->close($user, $shareId);
    $share = $shares->load($shareId) ?? throw HttpStatusException::notFound('Partage introuvable');
    share_api_json(['success' => true, 'data' => (new PatientShareContent($db, $shares))->forViewer($share, $user)]);
});
