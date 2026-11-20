<?php

/**
 * API publique - Photo d'une fiche publique (infirmier, laboratoire, professionnel).
 * GET /api/public/profile-photo/{id}?v={empreinte}&w={160|320|640}
 * Seuls les profils dont la fiche publique est activée sont servis.
 * La photo est redimensionnée (WebP si le navigateur l'accepte et si le serveur sait l'encoder) et mise en cache sur disque.
 */

require_once __DIR__ . '/../../../lib/PublicProfilePhoto.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    http_response_code(405);
    exit;
}

$id = trim((string) ($_GET['id'] ?? ''));
if ($id === '' || !preg_match('/^[A-Za-z0-9-]{1,64}$/', $id)) {
    http_response_code(404);
    exit;
}
$width = PublicProfilePhoto::normalizeWidth($_GET['w'] ?? null);

try {
    $config = require __DIR__ . '/../../../config/database.php';
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']);
    $db = new PDO($dsn, $config['username'], $config['password'], $config['options']);

    $stmt = $db->prepare(
        "SELECT profile_image_url FROM profiles
         WHERE id = ? AND is_public_profile_enabled = TRUE AND public_slug IS NOT NULL AND public_slug != ''
         LIMIT 1"
    );
    $stmt->execute([$id]);
    $value = $stmt->fetchColumn();
    if (!is_string($value) || $value === '') {
        http_response_code(404);
        exit;
    }
    if (!str_starts_with($value, 'data:image/')) {
        // Photo déjà hébergée ailleurs : simple redirection.
        header('Location: ' . $value, true, 302);
        exit;
    }

    $acceptsWebp = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'image/webp');
    $image = PublicProfilePhoto::render($value, $width, $acceptsWebp);
    if ($image === null) {
        http_response_code(404);
        exit;
    }

    $etag = '"' . substr(sha1($value), 0, 12) . '-' . $width . '-' . $image['ext'] . '"';
    header('ETag: ' . $etag);
    // L'URL contient l'empreinte de la photo (?v=) : elle change dès que la photo change.
    header('Cache-Control: public, max-age=31536000, immutable');
    header('Vary: Accept');
    header('X-Content-Type-Options: nosniff');
    if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
        http_response_code(304);
        exit;
    }
    header('Content-Type: ' . $image['mime']);
    header('Content-Length: ' . strlen($image['bytes']));
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo $image['bytes'];
    }
} catch (Throwable $e) {
    http_response_code(500);
}
