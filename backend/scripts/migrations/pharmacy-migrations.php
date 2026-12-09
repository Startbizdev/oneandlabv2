<?php

declare(strict_types=1);

require_once __DIR__ . '/lab-network-migrations.php';

/**
 * Migration 136 (source pharmacy_order + rattrapage des commandes déjà acceptées), idempotente.
 * Partagée entre scripts/apply-migration-136.php et scripts/deploy-database-safety.php.
 */
function applyMigration136PpaPharmacyOrder(PDO $pdo, string $migrationsDir): string
{
    $column = $pdo->query("SHOW COLUMNS FROM patient_professional_access LIKE 'source'")->fetch(PDO::FETCH_ASSOC);
    $type = (string) ($column['Type'] ?? '');
    preg_match_all("/'([^']+)'/", $type, $matches);
    $expected = ['created', 'appointment_accepted', 'appointment_linked', 'manual_link', 'qr_origin', 'lab_assignment'];
    $values = $matches[1];
    // Déjà appliquée : ne pas rejouer l'ALTER, qui effacerait les valeurs ajoutées depuis (ex. patient_share, migration 142).
    if (array_slice($values, 0, count($expected) + 1) === [...$expected, 'pharmacy_order']) {
        return 'Migration 136 verified: source pharmacy_order present.';
    }
    if ($values !== $expected) {
        throw new RuntimeException("ENUM source inattendu ({$type}) : migration 136 annulée pour ne perdre aucune valeur.");
    }
    // ALTER idempotent (même ENUM) + INSERT IGNORE : rejouer la migration ne duplique aucun lien.
    $pdo->exec(readMigrationSql($migrationsDir, '136_ppa_pharmacy_order.sql'));

    return 'Migration 136 applied: source pharmacy_order + liens des commandes acceptées.';
}
