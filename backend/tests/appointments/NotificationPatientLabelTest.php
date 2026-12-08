<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../fixtures/SkipsWithoutPdo.php';
require_once __DIR__ . '/../TestDatabase.php';
require_once __DIR__ . '/../fixtures/TestFixtures.php';
require_once __DIR__ . '/../fixtures/RestoresPatientIdentity.php';
require_once __DIR__ . '/../../lib/NotificationPatientLabel.php';
require_once __DIR__ . '/../../lib/NotificationService.php';
require_once __DIR__ . '/../../lib/ExpoPushService.php';
require_once __DIR__ . '/../../lib/Uuid.php';

/**
 * Fonctionnalité 7 : le nom de la personne soignée apparaît dans l'app, seulement ses initiales dans le push ;
 * le patient ne voit un nom que pour un proche ; les partages et demandes d'avis ne sont pas concernés.
 */
final class NotificationPatientLabelTest extends TestCase
{
    use SkipsWithoutPdo;
    use RestoresPatientIdentity;

    private ?PDO $db = null;
    /** @var list<string> */
    private array $appointmentIds = [];
    private ?string $relativeId = null;

    protected function tearDown(): void
    {
        if ($this->db !== null) {
            foreach ($this->appointmentIds as $id) {
                $this->db->prepare('DELETE FROM notifications WHERE JSON_UNQUOTE(JSON_EXTRACT(data, "$.appointment_id")) = ?')->execute([$id]);
                $this->db->prepare('DELETE FROM appointments WHERE id = ?')->execute([$id]);
            }
            if ($this->relativeId !== null) {
                $this->db->prepare('DELETE FROM patient_relatives WHERE id = ?')->execute([$this->relativeId]);
            }
        }
        $this->restorePatientIdentity($this->db);
        $this->db = null;
        $this->appointmentIds = [];
        $this->relativeId = null;
        parent::tearDown();
    }

    public function testInitialsAndMaskKeepOrdinaryWords(): void
    {
        $this->assertSame('B. M.', NotificationPatientLabel::initials('Bruno', 'Martin'));
        $this->assertSame('J.-P. D.', NotificationPatientLabel::initials('Jean-Pierre', 'Dupont'));
        $names = [['first' => 'Lucie', 'last' => 'Petit', 'full' => 'Lucie Petit']];
        $this->assertSame('RDV de L. P. · un petit retard', NotificationPatientLabel::mask('RDV de Lucie Petit · un petit retard', $names));
        $this->assertSame('M. P. a écrit à L.', NotificationPatientLabel::mask('M. PETIT a écrit à Lucie', $names));
    }

    public function testProSeesPatientNameInAppAndInitialsInPush(): void
    {
        $appointmentId = $this->appointment(null);
        $label = new NotificationPatientLabel($this->db());

        $out = $label->apply(TestFixtures::NURSE, 'appointment_confirmed_for_creator', 'RDV confirmé', 'Le laboratoire a confirmé le rendez-vous.', ['appointment_id' => $appointmentId]);
        $this->assertSame('RDV confirmé · Robert Durand', $out['title']);
        $this->assertSame('RDV confirmé · R. D.', $out['push_title']);
        $this->assertStringNotContainsString('Durand', $out['push_message']);

        $already = $label->apply(TestFixtures::NURSE, 'appointment_canceled_by_pro', 'RDV annulé', 'Nina a annulé le RDV de Robert Durand.', ['appointment_id' => $appointmentId]);
        $this->assertSame('RDV annulé', $already['title'], 'Nom déjà présent : pas de doublon');
        $this->assertSame('Nina a annulé le RDV de R. D.', $already['push_message']);
    }

    public function testPatientSeesNoNameForHimselfButTheRelativeName(): void
    {
        $label = new NotificationPatientLabel($this->db());
        $own = $label->apply(TestFixtures::PATIENT_A, 'appointment_confirmed', 'RDV confirmé', 'Votre rendez-vous est confirmé.', ['appointment_id' => $this->appointment(null)]);
        $this->assertSame('RDV confirmé', $own['title']);

        $forRelative = $label->apply(TestFixtures::PATIENT_A, 'appointment_confirmed', 'RDV confirmé', 'Votre rendez-vous est confirmé.', ['appointment_id' => $this->appointment($this->relative())]);
        $this->assertSame('RDV confirmé · Léa Durand', $forRelative['title']);
        $this->assertSame('RDV confirmé · L. D.', $forRelative['push_title']);
    }

    public function testRelativeAppointmentNamesTheCaredPersonNotTheAccountHolder(): void
    {
        $label = new NotificationPatientLabel($this->db());
        $out = $label->apply(TestFixtures::NURSE, 'appointment_canceled_by_pro', 'RDV annulé', 'Nina a annulé le RDV de Robert Durand.', ['appointment_id' => $this->appointment($this->relative())]);
        $this->assertSame('Nina a annulé le RDV de Léa Durand.', $out['message']);
        $this->assertSame('RDV annulé', $out['title']);
        $this->assertSame('Nina a annulé le RDV de L. D.', $out['push_message']);
    }

    public function testShareAndOpinionNotificationsAreUntouched(): void
    {
        $label = new NotificationPatientLabel($this->db());
        foreach (['patient_share_received', 'opinion_request_received', 'opinion_request_answered', 'new_appointment_available'] as $type) {
            $out = $label->apply(TestFixtures::NURSE, $type, 'Titre', 'Message', ['appointment_id' => $this->appointment(null)]);
            $this->assertSame(['title' => 'Titre', 'message' => 'Message', 'push_title' => 'Titre', 'push_message' => 'Message'], $out, $type);
        }
    }

    public function testPharmacyOrderAndTransmissionResolveThePatient(): void
    {
        $this->appointment(null);
        $label = new NotificationPatientLabel($this->db());
        $out = $label->apply(TestFixtures::NURSE, 'patient_transmission', 'Nouvelle transmission', 'Paul a ajouté une transmission.', ['patient_id' => TestFixtures::PATIENT_A]);
        $this->assertSame('Nouvelle transmission · Robert Durand', $out['title']);
        $this->assertSame('Nouvelle transmission · R. D.', $out['push_title']);
    }

    public function testCreateNotificationStoresFullNameAndPushDataHasOnlyIdentifiers(): void
    {
        $appointmentId = $this->appointment(null);
        (new NotificationService())->createNotification(TestFixtures::NURSE, 'conversation_message', 'Nouveau message', 'Bonjour', ['appointment_id' => $appointmentId, 'message_id' => 'm1']);
        $stmt = $this->db()->prepare('SELECT title FROM notifications WHERE user_id = ? AND JSON_UNQUOTE(JSON_EXTRACT(data, "$.appointment_id")) = ?');
        $stmt->execute([TestFixtures::NURSE, $appointmentId]);
        $this->assertSame('Nouveau message · Robert Durand', $stmt->fetchColumn());
        $this->assertSame(['appointment_id' => $appointmentId, 'message_id' => 'm1'], ExpoPushService::pushData(['appointment_id' => $appointmentId, 'message_id' => 'm1', 'patient_name' => 'Robert Durand']));
    }

    private function appointment(?string $relativeId): string
    {
        $this->backupPatientIdentity($this->db(), TestFixtures::PATIENT_A);
        $crypto = new Crypto();
        $first = $crypto->encryptField('Robert');
        $last = $crypto->encryptField('Durand');
        $this->db()->prepare('UPDATE profiles SET first_name_encrypted = ?, first_name_dek = ?, last_name_encrypted = ?, last_name_dek = ? WHERE id = ?')
            ->execute([$first['encrypted'], $first['dek'], $last['encrypted'], $last['dek'], TestFixtures::PATIENT_A]);
        $address = $crypto->encryptField('12 Rue Bouès, 13003 Marseille, France');
        $id = Uuid::v4();
        $this->db()->prepare(
            "INSERT INTO appointments (id, type, status, created_by, created_by_role, form_type, location_lat, location_lng,
                address_encrypted, address_dek, scheduled_at, patient_id, relative_id, assigned_nurse_id)
             VALUES (?, 'nursing', 'confirmed', ?, 'patient', 'nursing', 43.3, 5.38, ?, ?, NOW() + INTERVAL 1 DAY, ?, ?, ?)"
        )->execute([$id, TestFixtures::PATIENT_A, $address['encrypted'], $address['dek'], TestFixtures::PATIENT_A, $relativeId, TestFixtures::NURSE]);
        $this->appointmentIds[] = $id;

        return $id;
    }

    private function relative(): string
    {
        if ($this->relativeId !== null) {
            return $this->relativeId;
        }
        $crypto = new Crypto();
        $first = $crypto->encryptField('Léa');
        $last = $crypto->encryptField('Durand');
        $this->relativeId = Uuid::v4();
        $this->db()->prepare(
            'INSERT INTO patient_relatives (id, patient_id, first_name_encrypted, first_name_dek, last_name_encrypted, last_name_dek, relationship_type, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        )->execute([$this->relativeId, TestFixtures::PATIENT_A, $first['encrypted'], $first['dek'], $last['encrypted'], $last['dek'], 'parent']);

        return $this->relativeId;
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
