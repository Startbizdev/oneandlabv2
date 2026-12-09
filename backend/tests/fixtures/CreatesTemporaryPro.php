<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/Crypto.php';
require_once __DIR__ . '/../../lib/Uuid.php';

/**
 * Comptes professionnels créés le temps d'un test (second médecin, second infirmier…), supprimés à la fin.
 */
trait CreatesTemporaryPro
{
    /** @var list<string> */
    private array $temporaryProIds = [];

    private function createTemporaryPro(PDO $db, string $role, string $firstName, string $lastName, string $emploi = ''): string
    {
        $crypto = new Crypto();
        $id = Uuid::v4();
        $email = 'tmp-' . substr($id, 0, 8) . '@test.invalid';
        $e = $crypto->encryptField($email);
        $f = $crypto->encryptField($firstName);
        $l = $crypto->encryptField($lastName);
        $db->prepare('
            INSERT INTO profiles (id, role, emploi, email_encrypted, email_dek, email_hash, first_name_encrypted, first_name_dek,
                last_name_encrypted, last_name_dek, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ')->execute([$id, $role, $emploi !== '' ? $emploi : null, $e['encrypted'], $e['dek'], hash('sha256', $email), $f['encrypted'], $f['dek'], $l['encrypted'], $l['dek']]);
        $this->temporaryProIds[] = $id;

        return $id;
    }

    private function deleteTemporaryPros(?PDO $db): void
    {
        if ($db !== null) {
            foreach ($this->temporaryProIds as $id) {
                $db->prepare('DELETE FROM patient_professional_access WHERE professional_id = ?')->execute([$id]);
                $db->prepare('DELETE FROM notifications WHERE user_id = ?')->execute([$id]);
                $db->prepare('DELETE FROM person_search_tokens WHERE subject_id = ?')->execute([$id]);
                $db->prepare('DELETE FROM profiles WHERE id = ?')->execute([$id]);
            }
        }
        $this->temporaryProIds = [];
    }
}
