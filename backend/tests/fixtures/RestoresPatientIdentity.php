<?php

declare(strict_types=1);

/**
 * Les tests de partage renomment le patient de démonstration (identité chiffrée connue) :
 * la valeur d'origine est remise après chaque test pour ne pas fausser les autres suites.
 */
trait RestoresPatientIdentity
{
    private const PATIENT_IDENTITY_COLUMNS = [
        'first_name_encrypted', 'first_name_dek', 'last_name_encrypted', 'last_name_dek', 'birth_date_encrypted', 'birth_date_dek',
    ];

    /** @var array<string, mixed>|null */
    private ?array $patientIdentityBackup = null;

    private function backupPatientIdentity(PDO $db, string $patientId): void
    {
        if ($this->patientIdentityBackup !== null) {
            return;
        }
        $stmt = $db->prepare('SELECT ' . implode(', ', self::PATIENT_IDENTITY_COLUMNS) . ' FROM profiles WHERE id = ?');
        $stmt->execute([$patientId]);
        $this->patientIdentityBackup = ['id' => $patientId] + ($stmt->fetch(PDO::FETCH_ASSOC) ?: []);
    }

    private function restorePatientIdentity(?PDO $db): void
    {
        if ($db === null || $this->patientIdentityBackup === null) {
            return;
        }
        $backup = $this->patientIdentityBackup;
        $this->patientIdentityBackup = null;
        $set = implode(', ', array_map(static fn (string $c): string => "$c = ?", self::PATIENT_IDENTITY_COLUMNS));
        $values = array_map(static fn (string $c) => $backup[$c] ?? null, self::PATIENT_IDENTITY_COLUMNS);
        $db->prepare("UPDATE profiles SET $set WHERE id = ?")->execute([...$values, $backup['id']]);
    }
}
