<?php

declare(strict_types=1);

/**
 * GET /api/public/reviews — avis patients visibles mis en avant sur le site vitrine (lecture seule, sans authentification).
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../../lib/PublicReviews.php';
require_once __DIR__ . '/../../../lib/ApiServerError.php';

$corsConfig = require __DIR__ . '/../../../config/cors.php';
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $corsConfig['allowed_origins'], true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
    exit;
}

try {
    $config = require __DIR__ . '/../../../config/database.php';
    $db = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']),
        $config['username'],
        $config['password'],
        $config['options'] ?? []
    );
    $limit = max(1, min(24, (int) ($_GET['limit'] ?? 12)));
    header('Cache-Control: public, max-age=900');
    echo json_encode(['success' => true, 'data' => PublicReviews::load($db, new Crypto(), $limit)], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    ApiServerError::respond('avis publics', $e, 'Avis indisponibles pour le moment.');
}
