<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../fixtures/SkipsWithoutPdo.php';
require_once __DIR__ . '/../fixtures/TestFixtures.php';
require_once __DIR__ . '/../TestDatabase.php';
require_once __DIR__ . '/../../lib/PrescriptionService.php';
require_once __DIR__ . '/../../lib/Crypto.php';
require_once __DIR__ . '/../../lib/Uuid.php';

/**
 * Un infirmier qui réalise une prise de sang peut lier son ordonnance (actes infirmiers) à ce RDV,
 * comme le propose le sélecteur « Liée au RDV » ; un infirmier étranger au RDV reste refusé.
 */
final class NursePrescriptionOnBloodTestTest extends TestCase
{
    use SkipsWithoutPdo;

    private PDO $db;
    /** @var list<string> */
    private array $profiles = [];
    private string $appointmentId = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->requirePdo();
        if (!TestDatabase::isConfigured()) {
            $this->markTestSkipped('TEST_DATABASE_DSN non défini');
        }
        $this->db = TestDatabase::pdo();
    }

    protected function tearDown(): void
    {
        if ($this->appointmentId !== '') {
            $this->db->prepare('DELETE FROM medical_documents WHERE appointment_id = ?')->execute([$this->appointmentId]);
            $this->db->prepare('DELETE FROM appointments WHERE id = ?')->execute([$this->appointmentId]);
        }
        foreach ($this->profiles as $id) {
            $this->db->prepare('DELETE FROM medical_documents WHERE patient_id = ?')->execute([$id]);
            $this->db->prepare('DELETE FROM notifications WHERE user_id = ?')->execute([$id]);
            $this->db->prepare('DELETE FROM profiles WHERE id = ?')->execute([$id]);
        }
        parent::tearDown();
    }

    private function profile(string $role): string
    {
        $id = TestFixtures::insertProfile($this->db, $role);
        $this->profiles[] = $id;

        return $id;
    }

    private function prescribingNurse(): string
    {
        $id = $this->profile('nurse');
        $adeli = (new Crypto())->encryptField('751234567');
        $this->db->prepare('UPDATE profiles SET adeli_encrypted = ?, adeli_dek = ?, prescription_generation_enabled = 1 WHERE id = ?')
            ->execute([$adeli['encrypted'], $adeli['dek'], $id]);

        return $id;
    }

    private function bloodTestDoneBy(string $patientId, string $nurseId): string
    {
        $id = Uuid::v4();
        $this->db->prepare('
            INSERT INTO appointments (
                id, type, status, created_by, created_by_role, assigned_nurse_id,
                location_lat, location_lng, address_encrypted, address_dek, scheduled_at, patient_id
            ) VALUES (?, \'blood_test\', \'confirmed\', ?, \'patient\', ?, 48.86, 2.35, \'fixture-addr\', \'fixture-dek\', ?, ?)
        ')->execute([$id, $patientId, $nurseId, (new DateTimeImmutable('+1 day 08:00'))->format('Y-m-d H:i:s'), $patientId]);
        $this->appointmentId = $id;

        return $id;
    }

    private function generate(string $nurseId, string $patientId, string $appointmentId): array
    {
        return PrescriptionService::generatePrescriptionRequest(
            $this->db,
            new Crypto(),
            ['user_id' => $nurseId, 'role' => 'nurse'],
            'Pansement simple au point de ponction, à renouveler si besoin.',
            PrescriptionService::KIND_NURSING,
            $patientId,
            $appointmentId,
        );
    }

    public function testAssignedNurseCanPrescribeOnBloodTest(): void
    {
        $patientId = $this->profile('patient');
        $nurseId = $this->prescribingNurse();
        $appointmentId = $this->bloodTestDoneBy($patientId, $nurseId);

        $result = $this->generate($nurseId, $patientId, $appointmentId);

        $this->assertTrue($result['success'], (string) ($result['error'] ?? ''));
    }

    public function testUnrelatedNurseIsStillRefused(): void
    {
        $patientId = $this->profile('patient');
        $appointmentId = $this->bloodTestDoneBy($patientId, $this->prescribingNurse());

        $result = $this->generate($this->prescribingNurse(), $patientId, $appointmentId);

        $this->assertFalse($result['success']);
        $this->assertSame(403, $result['http']);
    }
}
