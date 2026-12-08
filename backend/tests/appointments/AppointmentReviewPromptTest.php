<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../fixtures/SkipsWithoutPdo.php';
require_once __DIR__ . '/../TestDatabase.php';
require_once __DIR__ . '/../fixtures/TestFixtures.php';
require_once __DIR__ . '/../../lib/appointments/AppointmentReviewPrompt.php';
require_once __DIR__ . '/../../lib/Uuid.php';

/**
 * Invitation à laisser un avis : demandes ponctuelles seulement (jamais un passage de tournée),
 * un avis par soignant, une seule invitation par lot de soins.
 */
final class AppointmentReviewPromptTest extends TestCase
{
    use SkipsWithoutPdo;

    private ?PDO $db = null;
    /** @var list<string> */
    private array $appointmentIds = [];

    protected function tearDown(): void
    {
        if ($this->db !== null && $this->appointmentIds !== []) {
            $in = implode(',', array_fill(0, count($this->appointmentIds), '?'));
            $this->db->prepare("DELETE FROM reviews WHERE appointment_id IN ($in)")->execute($this->appointmentIds);
            $this->db->prepare("DELETE FROM appointments WHERE id IN ($in)")->execute($this->appointmentIds);
        }
        $this->db = null;
        $this->appointmentIds = [];
        parent::tearDown();
    }

    public function testSingleCompletedAppointmentIsEligibleOnlyWhenCompletedWithAssignee(): void
    {
        $done = $this->insertNursing('completed');
        $this->assertSame(['eligible' => true, 'reviewed_here' => false], $this->prompt($done));

        $this->assertFalse($this->prompt($this->insertNursing('confirmed'))['eligible']);
        $this->assertFalse($this->prompt($this->insertNursing('completed', null, null))['eligible']);
    }

    public function testAlreadyReviewedNurseIsNotAskedAgainButReviewStaysVisibleWhereGiven(): void
    {
        $first = $this->insertNursing('completed');
        $second = $this->insertNursing('completed');
        $this->insertReview($first);

        $this->assertSame(['eligible' => false, 'reviewed_here' => true], $this->prompt($first));
        $this->assertSame(['eligible' => false, 'reviewed_here' => false], $this->prompt($second));
    }

    public function testTourPassagesAreNeverReviewedNorInvited(): void
    {
        $series = Uuid::v4();
        $passages = [];
        for ($i = 0; $i < 4; $i++) {
            $passages[] = $this->insertNursing('completed', $series);
        }
        foreach ($passages as $id) {
            $this->assertFalse($this->prompt($id)['eligible']);
            $this->assertFalse(AppointmentReviewPrompt::invitationAllowed($this->db(), $this->row($id)));
        }

        $bySource = $this->insertNursing('completed', null, TestFixtures::NURSE, null, 'nurse_passage');
        $this->assertFalse($this->prompt($bySource)['eligible']);
        $this->assertFalse(AppointmentReviewPrompt::invitationAllowed($this->db(), $this->row($bySource)));
    }

    public function testSingleRequestIsInvitedOnceThenNotAfterReview(): void
    {
        $first = $this->insertNursing('completed');
        $this->assertTrue(AppointmentReviewPrompt::invitationAllowed($this->db(), $this->row($first)));

        $this->insertReview($first);
        $next = $this->insertNursing('completed');
        $this->assertFalse(AppointmentReviewPrompt::invitationAllowed($this->db(), $this->row($next)), 'soignant déjà noté');
    }

    public function testBatchInvitesOnlyOnFirstCompletedCare(): void
    {
        $batch = Uuid::v4();
        $a = $this->insertNursing('completed', null, TestFixtures::NURSE, $batch);
        $b = $this->insertNursing('confirmed', null, TestFixtures::NURSE, $batch);
        $this->assertTrue(AppointmentReviewPrompt::invitationAllowed($this->db(), $this->row($a)), 'premier soin du lot');

        $this->db()->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?")->execute([$b]);
        $this->assertFalse(AppointmentReviewPrompt::invitationAllowed($this->db(), $this->row($b)), 'deuxième soin du lot');
    }

    /** @return array<string, mixed> */
    private function row(string $appointmentId): array
    {
        $stmt = $this->db()->prepare('SELECT * FROM appointments WHERE id = ?');
        $stmt->execute([$appointmentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertIsArray($row);

        return $row;
    }

    /** @return array{eligible: bool, reviewed_here: bool} */
    private function prompt(string $appointmentId): array
    {
        return AppointmentReviewPrompt::forPatient($this->db(), $this->row($appointmentId), TestFixtures::PATIENT_A);
    }

    private function insertNursing(
        string $status,
        ?string $seriesId = null,
        ?string $nurseId = TestFixtures::NURSE,
        ?string $batchId = null,
        ?string $passageSource = null
    ): string {
        $id = Uuid::v4();
        $tour = $seriesId !== null || $passageSource !== null;
        if ($seriesId !== null) {
            $passageSource = 'nurse_passage';
        }
        $this->db()->prepare(
            'INSERT INTO appointments (
                id, type, status, created_by, created_by_role, form_type,
                location_lat, location_lng, address_encrypted, address_dek, scheduled_at, patient_id,
                assigned_nurse_id, passage_series_id, passage_source, creation_batch_id
            ) VALUES (?, ?, ?, ?, ?, ?, 48.86, 2.35, ?, ?, NOW(), ?, ?, ?, ?, ?)'
        )->execute([
            $id, 'nursing', $status,
            $tour ? TestFixtures::NURSE : TestFixtures::PATIENT_A, $tour ? 'nurse' : 'patient', 'nursing',
            'fixture-addr', 'fixture-dek', TestFixtures::PATIENT_A, $nurseId, $seriesId, $passageSource, $batchId,
        ]);
        $this->appointmentIds[] = $id;

        return $id;
    }

    private function insertReview(string $appointmentId): void
    {
        $this->db()->prepare("INSERT INTO reviews (id, appointment_id, patient_id, reviewee_id, reviewee_type, rating) VALUES (?, ?, ?, ?, 'nurse', 5)")
            ->execute([Uuid::v4(), $appointmentId, TestFixtures::PATIENT_A, TestFixtures::NURSE]);
    }

    private function db(): PDO
    {
        if ($this->db === null) {
            $this->requirePdo();
            if (!TestDatabase::isConfigured()) {
                $this->markTestSkipped('TEST_DATABASE_DSN');
            }
            $this->db = TestDatabase::pdo();
        }

        return $this->db;
    }
}
