<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../fixtures/SkipsWithoutPdo.php';
require_once __DIR__ . '/../TestDatabase.php';
require_once __DIR__ . '/../fixtures/TestFixtures.php';
require_once __DIR__ . '/../../lib/patient-share/PatientShareService.php';
require_once __DIR__ . '/../../lib/patient-share/ShareSignupInvitation.php';
require_once __DIR__ . '/../../models/RegistrationRequest.php';
require_once __DIR__ . '/../../models/User.php';

/**
 * Professionnel non inscrit arrivé par un lien de partage : la demande d'inscription retient le partage
 * (sans le jeton), l'administrateur voit « invité via un partage », et la validation rattache le partage
 * au nouveau compte, l'écrit au journal et prévient le compte.
 */
final class ShareSignupInvitationTest extends TestCase
{
    use SkipsWithoutPdo;

    private const NURSE = ['user_id' => TestFixtures::NURSE, 'role' => 'nurse'];

    private ?PDO $db = null;
    private ?string $appointmentId = null;
    /** @var list<string> */
    private array $emails = [];

    protected function tearDown(): void
    {
        if ($this->db !== null) {
            foreach ($this->emails as $email) {
                $hash = hash('sha256', strtolower($email));
                $this->db->prepare('DELETE FROM registration_requests WHERE email_hash = ?')->execute([$hash]);
                $this->db->prepare('DELETE FROM notifications WHERE user_id IN (SELECT id FROM profiles WHERE email_hash = ?)')->execute([$hash]);
                $this->db->prepare('DELETE FROM patient_professional_access WHERE professional_id IN (SELECT id FROM profiles WHERE email_hash = ?)')->execute([$hash]);
            }
            if ($this->appointmentId !== null) {
                $this->db->prepare('DELETE FROM patient_shares WHERE appointment_id = ?')->execute([$this->appointmentId]);
                $this->db->prepare('DELETE FROM appointments WHERE id = ?')->execute([$this->appointmentId]);
            }
            // Lien ouvert par le médecin de test (partage réclamé avant la validation) : retiré de sa liste.
            $this->db->prepare("DELETE FROM patient_professional_access WHERE patient_id = ? AND source = 'patient_share'")->execute([TestFixtures::PATIENT_A]);
        }
        $this->db = null;
        $this->appointmentId = null;
        $this->emails = [];
        parent::tearDown();
    }

    public function testInvitedSignupIsFlaggedThenLinkedToTheNewAccountOnAcceptance(): void
    {
        $created = $this->shares()->create(self::NURSE, $this->shareInput());
        $shareId = (string) $created['share']['id'];
        $model = new RegistrationRequest();
        $requestId = $model->create($this->signup((string) $created['token']));

        $stored = $this->db()->prepare('SELECT * FROM registration_requests WHERE id = ?');
        $stored->execute([$requestId]);
        $raw = $stored->fetch(PDO::FETCH_ASSOC);
        $this->assertSame($shareId, $raw['invited_via_share_id']);
        $this->assertStringNotContainsString((string) $created['token'], json_encode($raw), 'le jeton du lien n\'est jamais stocké');

        $listed = array_values(array_filter($model->getAll('pending', 'pro'), fn ($r) => $r['id'] === $requestId));
        $this->assertStringStartsWith('Invité via un partage de Nina I.', (string) $listed[0]['invited_via_share']);

        $accepted = $model->accept($requestId, TestFixtures::ADMIN);
        $this->assertSame('/partages/' . $shareId, $accepted['shared_destination']);
        $share = $this->shares()->load($shareId);
        $this->assertSame($accepted['user_id'], $share['recipient_profile_id'], 'partage rattaché au nouveau compte');

        $this->assertSame('active', PatientShareService::state($share), 'actif dès la validation du compte');
        $this->assertTrue(
            (new User())->isPatientVisibleInStaffList((string) $accepted['user_id'], 'pro', TestFixtures::PATIENT_A),
            'le patient partagé est dans « Mes patients » du nouveau compte'
        );
        $opened = $this->shares()->openById(['user_id' => $accepted['user_id'], 'role' => 'pro'], $shareId);
        $this->assertSame('active', PatientShareService::state($opened));
        $events = array_column($this->shares()->journal(self::NURSE, $shareId)['events'], 'event');
        $this->assertSame(['created', 'signup_linked', 'added_to_list', 'opened'], $events);

        $admin = $this->db()->prepare("SELECT message FROM notifications WHERE user_id = ? AND type = 'registration_invited_via_share' AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.registration_request_id')) = ?");
        $admin->execute([TestFixtures::ADMIN, $requestId]);
        $this->assertStringStartsWith('Invité via un partage de Nina I.', (string) $admin->fetchColumn(), 'l\'administrateur est prévenu pour valider vite');

        $notif = $this->db()->prepare("SELECT type, data FROM notifications WHERE user_id = ? AND type = 'patient_share_received'");
        $notif->execute([$accepted['user_id']]);
        $row = $notif->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($row, 'le nouveau compte est prévenu dans Cary');
        $this->assertSame($shareId, json_decode((string) $row['data'], true)['share_id']);
    }

    public function testClosedOrAlreadyClaimedSharesAreNotLinked(): void
    {
        $service = $this->shares();
        $revoked = $service->create(self::NURSE, $this->shareInput());
        $service->revoke(self::NURSE, (string) $revoked['share']['id']);
        $invitations = new ShareSignupInvitation($this->db(), $service);
        $this->assertNull($invitations->shareIdForToken((string) $revoked['token']), 'lien révoqué : inscription normale');
        $this->assertNull($invitations->shareIdForToken('pas-un-jeton'));

        $claimed = $service->create(self::NURSE, $this->shareInput());
        $model = new RegistrationRequest();
        $requestId = $model->create($this->signup((string) $claimed['token']));
        // Un autre professionnel ouvre le lien avant la validation de l'inscription.
        $service->openByToken(['user_id' => TestFixtures::PRO, 'role' => 'pro'], (string) $claimed['token']);
        $accepted = $model->accept($requestId, TestFixtures::ADMIN);
        $this->assertNull($accepted['shared_destination']);
        $this->assertSame(TestFixtures::PRO, $service->load((string) $claimed['share']['id'])['recipient_profile_id']);
    }

    public function testLinkExpiredDuringValidationIsStillLinked(): void
    {
        $created = $this->shares()->create(self::NURSE, $this->shareInput());
        $shareId = (string) $created['share']['id'];
        $model = new RegistrationRequest();
        $requestId = $model->create($this->signup((string) $created['token']));
        $this->db()->prepare('UPDATE patient_shares SET expires_at = NOW() - INTERVAL 1 DAY WHERE id = ?')->execute([$shareId]);

        $accepted = $model->accept($requestId, TestFixtures::ADMIN);
        $this->assertSame('/partages/' . $shareId, $accepted['shared_destination']);
        $this->assertSame('active', PatientShareService::state($this->shares()->load($shareId)));
    }

    /** @return array<string, mixed> */
    private function signup(string $token): array
    {
        $email = 'invite-' . bin2hex(random_bytes(4)) . '@test.invalid';
        $this->emails[] = $email;

        return [
            'role' => 'pro',
            'email' => $email,
            'first_name' => 'Paul',
            'last_name' => 'Martin',
            'emploi' => 'Médecin généraliste',
            'rpps' => '10101010101',
            'share_token' => $token,
        ];
    }

    /** @return array<string, mixed> */
    private function shareInput(): array
    {
        return [
            'kind' => 'record',
            'appointment_id' => $this->appointment(),
            'patient_informed' => true,
            'recipient' => ['first_name' => 'Paul', 'last_name' => 'Martin', 'profession' => 'medecin', 'phone' => '06 12 34 56 78'],
        ];
    }

    private function appointment(): string
    {
        if ($this->appointmentId !== null) {
            return $this->appointmentId;
        }
        $address = (new Crypto())->encryptField('12 Rue Bouès, 13003 Marseille, France');
        $this->appointmentId = Uuid::v4();
        $this->db()->prepare(
            "INSERT INTO appointments (id, type, status, created_by, created_by_role, form_type, location_lat, location_lng,
                address_encrypted, address_dek, scheduled_at, patient_id, assigned_nurse_id)
             VALUES (?, 'nursing', 'confirmed', ?, 'patient', 'nursing', 43.3, 5.38, ?, ?, NOW() + INTERVAL 1 DAY, ?, ?)"
        )->execute([$this->appointmentId, TestFixtures::PATIENT_A, $address['encrypted'], $address['dek'], TestFixtures::PATIENT_A, TestFixtures::NURSE]);

        return $this->appointmentId;
    }

    private function shares(): PatientShareService
    {
        return new PatientShareService($this->db());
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
