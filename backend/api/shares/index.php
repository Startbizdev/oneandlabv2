<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/patient-share/http.php';

share_api_cors(['GET', 'POST', 'OPTIONS']);
$user = share_api_user();
$service = new PatientShareService(share_api_db());

share_api_run('shares', function () use ($user, $service): void {
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['scope'] ?? '') === 'received') {
        // Demandes d'avis reçues : le destinataire les retrouve sans que le patient entre dans sa liste.
        require_once __DIR__ . '/../../lib/patient-share/OpinionRequestHistory.php';
        share_api_json(['success' => true, 'data' => (new OpinionRequestHistory(share_api_db(), $service))->received($user)]);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        share_api_json(['success' => true, 'data' => $service->listForSharer($user)]);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        share_api_write_guard();
        share_api_json(['success' => true, 'data' => $service->create($user, share_api_body())], 201);
    }
});
