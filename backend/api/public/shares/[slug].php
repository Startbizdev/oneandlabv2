<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../lib/patient-share/http.php';
require_once __DIR__ . '/../../../lib/RateLimit.php';

/** Page publique d'un lien de partage : état du lien et qui partage, jamais de donnée patient. */
share_api_cors(['GET', 'OPTIONS'], true);
header('X-Robots-Tag: noindex, nofollow');
$service = new PatientShareService(share_api_db());

share_api_run('public/shares', function () use ($service): void {
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!RateLimit::allow('public_share_view', $ip, 120, 3600)) {
        throw new HttpStatusException('Trop de requêtes', 429, 'RATE_LIMITED');
    }
    share_api_json(['success' => true, 'data' => $service->publicView(trim((string) ($_GET['slug'] ?? '')))]);
});
