<?php

declare(strict_types=1);

require_once __DIR__ . '/lab-network-migrations.php';

/**
 * Migrations 139 (partages, journal, demandes d'avis), 140 (journal en ajout seul) et 141 (inscription
 * arrivée par un partage), idempotentes.
 * Appelées par scripts/deploy-database-safety.php.
 */
function applyMigration139PatientShares(PDO $pdo, string $migrationsDir): string
{
    $tables = ['patient_shares', 'patient_share_events', 'opinion_requests', 'opinion_request_photos'];
    $in = implode(',', array_fill(0, count($tables), '?'));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($in)");
    $stmt->execute($tables);
    if ((int) $stmt->fetchColumn() === count($tables)) {
        return 'Migration 139 verified: patient share tables present.';
    }
    $pdo->exec(readMigrationSql($migrationsDir, '139_patient_shares.sql'));

    return 'Migration 139 applied: patient shares, share journal, opinion requests.';
}

function applyMigration140PatientShareEventsAppendOnly(PDO $pdo, string $migrationsDir): string
{
    $count = (int) $pdo->query("
        SELECT COUNT(*) FROM information_schema.TRIGGERS
        WHERE TRIGGER_SCHEMA = DATABASE()
          AND TRIGGER_NAME IN ('patient_share_events_no_update', 'patient_share_events_no_delete')
    ")->fetchColumn();
    if ($count === 2) {
        return 'Migration 140 verified: share journal is append-only.';
    }
    try {
        $pdo->exec(readMigrationSql($migrationsDir, '140_patient_share_events_append_only.sql'));
    } catch (PDOException $e) {
        throw new RuntimeException('Migration 140 : création des déclencheurs refusée (' . $e->getMessage() . '). À appliquer avec un compte administrateur MySQL.', 0, $e);
    }

    return 'Migration 140 applied: share journal is append-only.';
}

function applyMigration141RegistrationInvitedViaShare(PDO $pdo, string $migrationsDir): string
{
    $column = (int) $pdo->query("
        SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'registration_requests' AND COLUMN_NAME = 'invited_via_share_id'
    ")->fetchColumn();
    $enum = (string) $pdo->query("
        SELECT COLUMN_TYPE FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patient_share_events' AND COLUMN_NAME = 'event'
    ")->fetchColumn();
    if ($column === 1 && str_contains($enum, 'signup_linked')) {
        return 'Migration 141 verified: invited_via_share_id and signup_linked present.';
    }
    // Le fichier contient deux instructions indépendantes : chacune n'est jouée que si elle manque.
    // Commentaires retirés AVANT le découpage : un « ; » dans un commentaire coupait une instruction en deux.
    $withoutComments = (string) preg_replace('/^\s*--.*$/m', '', readMigrationSql($migrationsDir, '141_registration_requests_invited_via_share.sql'));
    $statements = array_values(array_filter(array_map('trim', explode(';', $withoutComments))));
    foreach ($statements as $sql) {
        if ($sql === '') {
            continue;
        }
        if (str_contains($sql, 'registration_requests') && $column === 1) {
            continue;
        }
        if (str_contains($sql, 'patient_share_events') && str_contains($enum, 'signup_linked')) {
            continue;
        }
        $pdo->exec($sql);
    }

    return 'Migration 141 applied: registration requests remember the share that invited them.';
}

/**
 * Migration 142 : patient partagé ajouté à « Mes patients », refus, partage depuis la fiche, discussion rattachée
 * au partage, clôture d'une demande d'avis. Chaque instruction n'est jouée que si son effet manque.
 */
function applyMigration142PatientShareFollowUp(PDO $pdo, string $migrationsDir): string
{
    $columnType = static function (string $table, string $column) use ($pdo): ?string {
        $stmt = $pdo->prepare('SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([$table, $column]);
        $type = $stmt->fetchColumn();

        return $type === false ? null : (string) $type;
    };
    $done = [
        'patient_professional_access' => str_contains((string) $columnType('patient_professional_access', 'source'), 'patient_share'),
        'patient_shares' => $columnType('patient_shares', 'linked_at') !== null,
        'patient_share_events' => str_contains((string) $columnType('patient_share_events', 'event'), 'opinion_closed'),
        'appointment_conversation_messages' => $columnType('appointment_conversation_messages', 'patient_share_id') !== null,
        'opinion_requests' => $columnType('opinion_requests', 'closed_at') !== null,
    ];
    if (!in_array(false, $done, true)) {
        return 'Migration 142 verified: shared patients follow-up columns present.';
    }
    $sql = (string) preg_replace('/^\s*--.*$/m', '', readMigrationSql($migrationsDir, '142_patient_share_follow_up.sql'));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        if (!preg_match('/^ALTER TABLE (\w+)/', $statement, $m) || ($done[$m[1]] ?? false)) {
            continue;
        }
        $pdo->exec($statement);
    }

    return 'Migration 142 applied: shared patients join the recipient list, share conversation, opinion closing.';
}
