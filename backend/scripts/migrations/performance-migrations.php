<?php

declare(strict_types=1);

require_once __DIR__ . '/lab-network-migrations.php';

/**
 * Migration 138 (index de tri des listes de RDV), idempotente.
 * Partagée entre scripts/apply-migration-138.php et scripts/deploy-database-safety.php.
 */
function applyMigration138AppointmentsListSortIndexes(PDO $pdo, string $migrationsDir): string
{
    $existing = $pdo->query("SHOW INDEX FROM appointments WHERE Key_name IN ('idx_appointments_created_scheduled', 'idx_appointments_scheduled_created')")
        ->fetchAll(PDO::FETCH_COLUMN, 2);
    $existing = array_values(array_unique($existing));
    if (count($existing) === 2) {
        return 'Migration 138 verified: appointments list sort indexes present.';
    }
    if ($existing !== []) {
        throw new RuntimeException('Migration 138 partielle (' . implode(', ', $existing) . ') : à vérifier à la main.');
    }
    $pdo->exec(readMigrationSql($migrationsDir, '138_appointments_list_sort_indexes.sql'));

    return 'Migration 138 applied: appointments list sort indexes.';
}
