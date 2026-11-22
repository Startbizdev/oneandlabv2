<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../fixtures/SkipsWithoutPdo.php';
require_once __DIR__ . '/../fixtures/TestFixtures.php';
require_once __DIR__ . '/../TestDatabase.php';
require_once __DIR__ . '/../support/HttpHarness.php';
require_once __DIR__ . '/../../lib/AppointmentConversation.php';
require_once __DIR__ . '/../../lib/Uuid.php';
require_once __DIR__ . '/../../models/User.php';

/**
 * Fil d'un soin créé par un professionnel de santé : chaque participant lit le même fil,
 * le message renvoyé à l'auteur est celui que le GET liste, et la réponse n'est jamais mise en cache.
 */
final class AppointmentConversationThreadTest extends TestCase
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
            $this->db->prepare('DELETE FROM appointment_conversation_messages WHERE appointment_id = ?')->execute([$this->appointmentId]);
            $this->db->prepare('DELETE FROM appointments WHERE id = ?')->execute([$this->appointmentId]);
        }
        foreach ($this->profiles as $id) {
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

    /** Soin infirmier créé par un pro pour son patient, attribué à un infirmier. */
    private function proCreatedNursingAppointment(string $patientId, string $proId, string $nurseId): string
    {
        $id = Uuid::v4();
        $this->db->prepare('
            INSERT INTO appointments (
                id, type, status, created_by, created_by_role, form_type, assigned_nurse_id,
                location_lat, location_lng, address_encrypted, address_dek, scheduled_at, patient_id
            ) VALUES (?, \'nursing\', \'confirmed\', ?, \'pro\', \'nursing\', ?, 48.86, 2.35, \'fixture-addr\', \'fixture-dek\', ?, ?)
        ')->execute([$id, $proId, $nurseId, (new DateTimeImmutable('+1 day 09:30'))->format('Y-m-d H:i:s'), $patientId]);
        $this->appointmentId = $id;

        return $id;
    }

    public function testNurseMessageIsReturnedToAuthorAndListedForEveryParticipant(): void
    {
        $patientId = $this->profile('patient');
        $proId = $this->profile('pro');
        $nurseId = $this->profile('nurse');
        $appointmentId = $this->proCreatedNursingAppointment($patientId, $proId, $nurseId);
        $userModel = new User();

        $sent = AppointmentConversation::insertMessage($this->db, $userModel, $appointmentId, $nurseId, 'Passage effectué, pansement refait.');

        $this->assertSame($nurseId, $sent['author_id']);
        $this->assertSame('Passage effectué, pansement refait.', $sent['body']);
        $this->assertNotSame('', $sent['created_at']);

        $listed = AppointmentConversation::listMessages($this->db, $appointmentId, $userModel);
        $this->assertCount(1, $listed);
        $this->assertSame($sent, $listed[0], 'Le POST renvoie exactement la ligne que le GET liste');

        foreach ([$patientId => 'patient', $proId => 'pro', $nurseId => 'nurse'] as $userId => $role) {
            $res = HttpHarness::request('GET', '/api/appointments/' . $appointmentId . '/conversation', HttpHarness::token($userId, $role));
            $this->assertSame(200, $res['status'], $role . ' : ' . $res['raw']);
            $this->assertSame([$sent['id']], array_column($res['json']['data']['messages'], 'id'), $role . ' voit le message de l’infirmier');
            $this->assertTrue($res['json']['data']['can_post'], $role . ' peut répondre');
            $this->assertStringContainsString('no-store', $res['headers']['cache-control'] ?? '', 'Fil jamais mis en cache');
        }
    }

    public function testUnrelatedProfessionalsCannotReadThread(): void
    {
        $patientId = $this->profile('patient');
        $proId = $this->profile('pro');
        $nurseId = $this->profile('nurse');
        $appointmentId = $this->proCreatedNursingAppointment($patientId, $proId, $nurseId);
        AppointmentConversation::insertMessage($this->db, new User(), $appointmentId, $nurseId, 'Message privé du soin');

        foreach (['pro', 'nurse', 'patient'] as $role) {
            $outsider = $this->profile($role);
            $res = HttpHarness::request('GET', '/api/appointments/' . $appointmentId . '/conversation', HttpHarness::token($outsider, $role));
            $this->assertSame(403, $res['status'], $role . ' étranger au soin : ' . $res['raw']);
        }
    }

    public function testLongThreadAlwaysIncludesLatestMessage(): void
    {
        $patientId = $this->profile('patient');
        $proId = $this->profile('pro');
        $nurseId = $this->profile('nurse');
        $appointmentId = $this->proCreatedNursingAppointment($patientId, $proId, $nurseId);
        $insert = $this->db->prepare('
            INSERT INTO appointment_conversation_messages (id, appointment_id, author_id, body, created_at)
            VALUES (?, ?, ?, ?, ?)
        ');
        $start = new DateTimeImmutable('-2 days');
        for ($i = 0; $i < 501; $i++) {
            $insert->execute([Uuid::v4(), $appointmentId, $proId, 'Ancien ' . $i, $start->modify('+' . $i . ' minutes')->format('Y-m-d H:i:s')]);
        }
        $latest = AppointmentConversation::insertMessage($this->db, new User(), $appointmentId, $nurseId, 'Dernier message');

        $listed = AppointmentConversation::listMessages($this->db, $appointmentId, new User());

        $this->assertCount(500, $listed);
        $this->assertSame($latest['id'], $listed[499]['id'], 'Le dernier message reste visible et en bas du fil');
        $this->assertSame('Ancien 2', $listed[0]['body'], 'Ordre chronologique conservé');
    }
}
