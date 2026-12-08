<?php

declare(strict_types=1);

/**
 * Séries de passages créées avant la fenêtre glissante : elles ont été générées sur toute leur durée (souvent un an).
 * Ce script retire les passages encore à faire au-delà de la fenêtre (60 jours) ; ils sont recréés automatiquement
 * au fil des jours (NursePassageSeriesService::extendHorizon, script nocturne extend-passage-horizons.php).
 *
 * Gardés : passages avec document, message, avis, binôme, transmission, lien partagé, conversion QR,
 * accès pro, soin coché ou passage déjà suivi en tournée. Un passage annulé au-delà de la fenêtre est
 * mémorisé comme exclu pour ne pas être recréé.
 *
 * Simulation par défaut ; `--apply` pour modifier la base. Sortie : comptes uniquement.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../lib/nurse-passage/PassageMaterializer.php';

$apply = in_array('--apply', $argv, true);
$db = nurse_passage_db();
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$materializer = new PassageMaterializer($db);

$today = PassageMaterializer::todayParis();
$lastKept = PassageMaterializer::horizonEnd($today);
$cutoff = (new DateTimeImmutable($lastKept))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
$active = "'" . implode("','", PassageMaterializer::ACTIVE_STATUSES) . "'";

$keepIf = [
    'EXISTS (SELECT 1 FROM medical_documents x WHERE x.appointment_id = a.id)',
    'EXISTS (SELECT 1 FROM appointment_conversation_messages x WHERE x.appointment_id = a.id)',
    'EXISTS (SELECT 1 FROM reviews x WHERE x.appointment_id = a.id)',
    'EXISTS (SELECT 1 FROM nurse_collaborations x WHERE x.appointment_id = a.id)',
    'EXISTS (SELECT 1 FROM patient_transmissions x WHERE x.appointment_id = a.id)',
    'EXISTS (SELECT 1 FROM appointment_share_tokens x WHERE x.appointment_id = a.id)',
    'EXISTS (SELECT 1 FROM qr_conversions x WHERE x.appointment_id = a.id)',
    'EXISTS (SELECT 1 FROM patient_professional_access x WHERE x.appointment_id = a.id)',
    'EXISTS (SELECT 1 FROM appointment_nursing_items x WHERE x.appointment_id = a.id AND x.done_at IS NOT NULL)',
    "EXISTS (SELECT 1 FROM nurse_tour_stops x WHERE x.appointment_id = a.id AND x.visit_status <> 'todo')",
    'EXISTS (SELECT 1 FROM appointments m WHERE m.merged_into_appointment_id = a.id)',
    'EXISTS (SELECT 1 FROM patient_shares x WHERE x.appointment_id = a.id)',
    'EXISTS (SELECT 1 FROM opinion_requests x WHERE x.appointment_id = a.id)',
];

$series = $db->query("
    SELECT s.id, s.nurse_id, s.planning_config
    FROM nurse_passage_series s
    WHERE EXISTS (
        SELECT 1 FROM appointments a
        WHERE a.passage_series_id = s.id AND a.status IN ($active) AND a.scheduled_at >= " . $db->quote($cutoff) . '
    )
')->fetchAll(PDO::FETCH_ASSOC);

$totals = ['series' => count($series), 'deleted' => 0, 'kept_attached' => 0, 'excluded_canceled' => 0];
$selectCandidates = $db->prepare("
    SELECT a.id, (" . implode(' OR ', $keepIf) . ") AS keep_it
    FROM appointments a
    WHERE a.passage_series_id = ? AND a.status IN ($active) AND a.scheduled_at >= ?
");
$selectCanceled = $db->prepare("
    SELECT a.id FROM appointments a
    WHERE a.passage_series_id = ? AND a.assigned_nurse_id = ? AND a.status IN ('canceled', 'cancelled') AND a.scheduled_at >= ?
");

foreach ($series as $row) {
    $id = (string) $row['id'];
    $nurseId = (string) $row['nurse_id'];
    $selectCandidates->execute([$id, $cutoff]);
    $toDelete = [];
    foreach ($selectCandidates->fetchAll(PDO::FETCH_ASSOC) as $apt) {
        if ((int) $apt['keep_it'] === 1) {
            $totals['kept_attached']++;
        } else {
            $toDelete[] = (string) $apt['id'];
        }
    }

    $config = PassageMaterializer::decodeConfig($row);
    $excluded = array_map('strval', is_array($config['excluded_occurrences'] ?? null) ? $config['excluded_occurrences'] : []);
    $selectCanceled->execute([$id, $nurseId, $cutoff]);
    foreach ($selectCanceled->fetchAll(PDO::FETCH_COLUMN) as $canceledId) {
        $key = $materializer->loadSeriesAppointment($id, $nurseId, (string) $canceledId)['key'] ?? null;
        if ($key !== null && !in_array($key, $excluded, true)) {
            $excluded[] = $key;
            $totals['excluded_canceled']++;
        }
    }
    $config['excluded_occurrences'] = array_values($excluded);
    $done = $config['materialized_until'] ?? null;
    if (!is_string($done) || $done > $lastKept) {
        $config['materialized_until'] = $lastKept;
    }
    $totals['deleted'] += count($toDelete);

    if (!$apply) {
        continue;
    }
    $db->beginTransaction();
    try {
        foreach (array_chunk($toDelete, 500) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            $db->prepare("DELETE FROM appointments WHERE id IN ($in) AND status IN ($active)")->execute($chunk);
        }
        $db->prepare('UPDATE nurse_passage_series SET planning_config = ?, updated_at = updated_at WHERE id = ?')
            ->execute([json_encode($config, JSON_THROW_ON_ERROR), $id]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        fwrite(STDERR, 'Série ' . substr($id, 0, 8) . ' ignorée : ' . $e->getMessage() . PHP_EOL);
    }
}

echo json_encode(['mode' => $apply ? 'apply' : 'simulation', 'cutoff' => $cutoff] + $totals) . PHP_EOL;
