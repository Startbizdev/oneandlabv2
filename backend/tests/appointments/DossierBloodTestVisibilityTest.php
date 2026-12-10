<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../fixtures/SkipsWithoutPdo.php';
require_once __DIR__ . '/../TestDatabase.php';
require_once __DIR__ . '/../fixtures/TestFixtures.php';
require_once __DIR__ . '/../fixtures/CreatesTemporaryPro.php';
require_once __DIR__ . '/../../lib/Crypto.php';
require_once __DIR__ . '/../../lib/Uuid.php';
require_once __DIR__ . '/../../lib/appointments/AppointmentListQuery.php';
require_once __DIR__ . '/../../lib/appointments/AppointmentListQueryBuilder.php';
require_once __DIR__ . '/../../lib/appointments/AppointmentDetailAccess.php';

/**
 * Historique du dossier patient : l'infirmier ou le médecin qui suit le patient voit aussi ses prises de
 * sang faites par un labo (et peut les ouvrir), pas un soignant sans lien avec le patient.
 */
final class DossierBloodTestVisibilityTest extends TestCase
{
    use SkipsWithoutPdo;
    use CreatesTemporaryPro;

    private ?PDO $db = null;
    private ?string $appointmentId = null;

    protected function tearDown(): void
    {
        if ($this->db !== null && $this->appointmentId !== null) {
            $this->db->prepare('DELETE FROM appointments WHERE id = ?')->execute([$this->appointmentId]);
        }
        $this->deleteTemporaryPros($this->db);
        $this->db = null;
        $this->appointmentId = null;
        $_GET = [];
        parent::tearDown();
    }

    public function testNurseFollowingThePatientSeesAndOpensHisLabBloodTest(): void
    {
        $bloodTest = $this->labBloodTest();
        $nurse = ['user_id' => $this->linkedPro('nurse'), 'role' => 'nurse'];

        $this->assertContains($bloodTest, $this->dossierList($nurse), 'prise de sang du labo dans l’historique du patient');
        $this->assertTrue($this->canOpen($nurse), 'ouverture en lecture depuis l’historique');

        // Onglets de travail de l'infirmière : pas de prise de sang d'un labo.
        $_GET = ['nurse_tab' => 'soins'];
        $this->assertNotContains($bloodTest, $this->dossierList($nurse, ['nurse_tab' => 'soins']));
    }

    public function testDoctorFollowingThePatientSeesHisLabBloodTest(): void
    {
        $bloodTest = $this->labBloodTest();
        $doctor = ['user_id' => $this->linkedPro('pro'), 'role' => 'pro'];

        $this->assertContains($bloodTest, $this->dossierList($doctor));
        $this->assertTrue($this->canOpen($doctor));
    }

    public function testNurseWithoutLinkToThePatientSeesNothing(): void
    {
        $bloodTest = $this->labBloodTest();
        $stranger = ['user_id' => $this->createTemporaryPro($this->db(), 'nurse', 'Iris', 'Inconnue'), 'role' => 'nurse'];

        $this->assertNotContains($bloodTest, $this->dossierList($stranger));
        $this->assertFalse($this->canOpen($stranger));
    }

    /**
     * @param array{user_id: string, role: string} $user
     * @param array<string, string> $extra
     * @return list<string>
     */
    private function dossierList(array $user, array $extra = []): array
    {
        $db = $this->db();
        $flags = AppointmentListQueryBuilder::schemaFlags($db);
        $builder = new AppointmentListQueryBuilder(
            $db,
            AppointmentListQuery::fromArray(['patient_id' => TestFixtures::PATIENT_A, 'limit' => '200'] + $extra),
            $user,
            $flags['useRelativeJoin'],
            $flags['hasMergedColumn'],
        );
        $sql = $builder->build();
        $stmt = $db->prepare($sql->selectSql);
        $stmt->execute($sql->params);

        return array_map('strval', array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'id'));
    }

    /** @param array{user_id: string, role: string} $user */
    private function canOpen(array $user): bool
    {
        $row = $this->db()->prepare('SELECT * FROM appointments WHERE id = ?');
        $row->execute([$this->appointmentId]);

        return AppointmentDetailAccess::userHasDetailAccess($this->db(), $user, $row->fetch(PDO::FETCH_ASSOC), (string) $this->appointmentId, false);
    }

    /** Soignant ayant le patient dans sa liste (ajouté par e-mail), sans RDV commun. */
    private function linkedPro(string $role): string
    {
        $id = $this->createTemporaryPro($this->db(), $role, 'Léa', 'Suivi');
        $this->db()->prepare("INSERT INTO patient_professional_access (id, patient_id, professional_id, source) VALUES (?, ?, ?, 'manual_link')")
            ->execute([Uuid::v4(), TestFixtures::PATIENT_A, $id]);

        return $id;
    }

    /** Prise de sang réservée par le patient, assignée au labo. */
    private function labBloodTest(): string
    {
        $address = (new Crypto())->encryptField('12 Rue Bouès, 13003 Marseille, France');
        $this->appointmentId = Uuid::v4();
        $this->db()->prepare(
            "INSERT INTO appointments (id, type, status, created_by, created_by_role, form_type, location_lat, location_lng,
                address_encrypted, address_dek, scheduled_at, patient_id, assigned_lab_id)
             VALUES (?, 'blood_test', 'confirmed', ?, 'patient', 'blood_test', 43.3, 5.38, ?, ?, NOW() + INTERVAL 1 DAY, ?, ?)"
        )->execute([$this->appointmentId, TestFixtures::PATIENT_A, $address['encrypted'], $address['dek'], TestFixtures::PATIENT_A, TestFixtures::LAB]);

        return $this->appointmentId;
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
