<?php

/**
 * API publique - Fiches publiques pour le sitemap du site (slug, type, date de mise à jour).
 * GET /api/public/sitemap-profiles
 * Mêmes conditions de visibilité que les annuaires et les fiches publiques.
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
    exit;
}

try {
    $config = require __DIR__ . '/../../../config/database.php';
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']);
    $db = new PDO($dsn, $config['username'], $config['password'], $config['options']);

    $stmt = $db->query(
        "SELECT role, public_slug, updated_at FROM profiles
         WHERE role IN ('nurse', 'lab', 'subaccount', 'pro')
           AND is_public_profile_enabled = TRUE
           AND public_slug IS NOT NULL AND public_slug != ''
         ORDER BY role, public_slug"
    );
    $types = ['nurse' => 'nurse', 'lab' => 'lab', 'subaccount' => 'lab', 'pro' => 'pro'];
    $data = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $data[] = [
            'type' => $types[$row['role']],
            'slug' => (string) $row['public_slug'],
            'updated_at' => $row['updated_at'] ? substr((string) $row['updated_at'], 0, 10) : null,
        ];
    }

    header('Cache-Control: public, max-age=900');
    echo json_encode(['success' => true, 'data' => $data]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}
