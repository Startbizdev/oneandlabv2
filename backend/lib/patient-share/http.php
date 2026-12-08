<?php

declare(strict_types=1);

require_once __DIR__ . '/../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../middleware/CSRFMiddleware.php';
require_once __DIR__ . '/../HttpStatusException.php';
require_once __DIR__ . '/PatientShareService.php';

/** En-têtes CORS + OPTIONS des endpoints de partage. */
function share_api_cors(array $methods, bool $public = false): void
{
    $corsConfig = require __DIR__ . '/../../config/cors.php';
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (in_array($origin, $corsConfig['allowed_origins'], true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
    }
    header('Access-Control-Allow-Methods: ' . implode(', ', $methods));
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
    header('Access-Control-Allow-Credentials: true');
    header('Content-Type: application/json; charset=utf-8');
    // Pages de partage : jamais en cache ni indexées.
    header('Cache-Control: no-store');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', $methods, true)) {
        share_api_json(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }
}

function share_api_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $config = require __DIR__ . '/../../config/database.php';
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']),
        $config['username'],
        $config['password'],
        $config['options'] ?? []
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    return $pdo;
}

/** @return array<string, mixed> */
function share_api_user(): array
{
    return (new AuthMiddleware())->handle();
}

function share_api_write_guard(): void
{
    CSRFMiddleware::handle();
}

/** @return array<string, mixed> */
function share_api_body(): array
{
    $raw = file_get_contents('php://input');
    $decoded = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];

    return is_array($decoded) ? $decoded : [];
}

function share_api_route_id(string $pattern): string
{
    $id = trim((string) ($_GET['id'] ?? ''));
    if ($id === '' && preg_match($pattern, $_SERVER['REQUEST_URI'] ?? '', $m)) {
        $id = $m[1];
    }

    return $id;
}

function share_api_json(array $payload, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Exécute un handler et traduit les refus métier en réponses JSON. */
function share_api_run(string $label, callable $handler): never
{
    try {
        $handler();
        share_api_json(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    } catch (HttpStatusException $e) {
        share_api_json(['success' => false, 'error' => $e->getMessage(), 'code' => $e->errorCode], $e->httpStatus);
    } catch (Throwable $e) {
        error_log('[' . $label . '] ' . $e->getMessage());
        share_api_json(['success' => false, 'error' => 'Service de partage indisponible'], 500);
    }
}
