<?php

declare(strict_types=1);

/**
 * Nocturne : prolonge les séries de passages de chaque infirmier sur la fenêtre glissante (60 jours),
 * pour que l'agenda et les listes montrent les passages même si l'infirmier n'ouvre pas sa tournée.
 * Sortie : comptes uniquement.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../lib/nurse-passage/NursePassageSeriesService.php';

$db = nurse_passage_db();
$service = new NursePassageSeriesService($db);
$nurses = $db->query('SELECT DISTINCT nurse_id FROM nurse_passage_series')->fetchAll(PDO::FETCH_COLUMN) ?: [];
$created = 0;
foreach ($nurses as $nurseId) {
    try {
        $created += $service->extendHorizon((string) $nurseId);
    } catch (Throwable $e) {
        error_log('[extend-passage-horizons] ' . substr((string) $nurseId, 0, 8) . ' : ' . $e->getMessage());
    }
}
echo json_encode(['nurses' => count($nurses), 'created' => $created, 'at' => date('c')]) . PHP_EOL;
