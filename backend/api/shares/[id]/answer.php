<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../lib/patient-share/http.php';
require_once __DIR__ . '/../../../lib/patient-share/OpinionRequestService.php';
require_once __DIR__ . '/../../../lib/patient-share/PatientShareContent.php';

/** POST (JSON ou multipart : « text », « photo » facultative) : réponse unique à une demande d'avis. */
share_api_cors(['POST', 'OPTIONS']);
$user = share_api_user();
$db = share_api_db();
$shareId = share_api_route_id('#/shares/([a-f0-9-]{36})/answer#i');

share_api_run('shares/answer', function () use ($user, $db, $shareId): void {
    share_api_write_guard();
    $shares = new PatientShareService($db);
    $text = (string) ($_POST['text'] ?? (share_api_body()['text'] ?? ''));
    (new OpinionRequestService($db, $shares))->answer($user, $shareId, $text, $_FILES['photo'] ?? null);
    // Relecture sans nouvelle ouverture : la réponse a déjà été tracée.
    $share = $shares->load($shareId) ?? throw HttpStatusException::notFound('Partage introuvable');
    share_api_json(['success' => true, 'data' => (new PatientShareContent($db, $shares))->forViewer($share, $user)]);
});
