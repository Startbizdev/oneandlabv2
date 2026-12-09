<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../fixtures/SkipsWithoutPdo.php';
require_once __DIR__ . '/../TestDatabase.php';
require_once __DIR__ . '/../fixtures/TestFixtures.php';
require_once __DIR__ . '/../fixtures/RestoresPatientIdentity.php';
require_once __DIR__ . '/../fixtures/CreatesTemporaryPro.php';
require_once __DIR__ . '/../../lib/patient-share/PatientShareService.php';
require_once __DIR__ . '/../../lib/patient-share/OpinionRequestService.php';
require_once __DIR__ . '/../../lib/patient-share/PatientShareConversation.php';
require_once __DIR__ . '/../../lib/patient-share/PatientShareRecipientSearch.php';
require_once __DIR__ . '/../../lib/MedicalDocumentAccess.php';
require_once __DIR__ . '/../../lib/AppointmentConversation.php';
require_once __DIR__ . '/../../lib/Auth.php';
require_once __DIR__ . '/../../lib/health/HealthRecordService.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/RegistrationRequest.php';
require_once __DIR__ . '/../../lib/search/PersonSearchIndex.php';

/**
 * Partage de fiche = suivi partagé : le patient entre dans « Mes patients » du destinataire (« partagé par … »),
 * accès limité (ni modification, ni documents administratifs, ni carnet, ni échanges patient ↔ soignants),
 * discussion entre les deux professionnels, révocation et refus qui retirent le patient, journal des consultations.
 */
final class PatientShareFollowUpTest extends TestCase
{
    use SkipsWithoutPdo;
    use RestoresPatientIdentity;
    use CreatesTemporaryPro;

    private const NURSE = ['user_id' => TestFixtures::NURSE, 'role' => 'nurse'];

    private ?PDO $db = null;
    private ?string $appointmentId = null;
    /** @var list<string> */
    private array $documentIds = [];
    /** @var list<string> */
    private array $emails = [];

    protected function tearDown(): void
    {
        $this->restorePatientIdentity($this->db);
        if ($this->db !== null) {
            foreach ($this->documentIds as $id) {
                $this->db->prepare('DELETE FROM appointment_conversation_messages WHERE medical_document_id = ?')->execute([$id]);
                $this->db->prepare('DELETE FROM patient_documents WHERE medical_document_id = ?')->execute([$id]);
                $this->db->prepare('DELETE FROM medical_documents WHERE id = ?')->execute([$id]);
            }
            $this->db->prepare('DELETE FROM appointment_conversation_messages WHERE patient_share_id IN (SELECT id FROM patient_shares WHERE patient_id = ? AND sharer_id = ?)')
                ->execute([TestFixtures::PATIENT_A, TestFixtures::NURSE]);
            $this->db->prepare('DELETE FROM patient_shares WHERE patient_id = ? AND sharer_id = ?')->execute([TestFixtures::PATIENT_A, TestFixtures::NURSE]);
            $this->db->prepare('DELETE FROM opinion_requests WHERE patient_id = ? AND requester_id = ?')->execute([TestFixtures::PATIENT_A, TestFixtures::NURSE]);
            if ($this->appointmentId !== null) {
                $this->db->prepare('DELETE FROM appointments WHERE id = ?')->execute([$this->appointmentId]);
            }
            foreach ($this->emails as $email) {
                $this->db->prepare('DELETE FROM registration_requests WHERE email_hash = ?')->execute([hash('sha256', $email)]);
            }
            $this->db->prepare("DELETE FROM notifications WHERE user_id = ? AND type IN ('patient_share_declined', 'patient_share_message')")->execute([TestFixtures::NURSE]);
        }
        $this->deleteTemporaryPros($this->db);
        PatientShareFollowUp::forget();
        $this->db = null;
        $this->appointmentId = null;
        $this->documentIds = [];
        $this->emails = [];
        parent::tearDown();
    }

    public function testInAppShareAddsPatientToRecipientListMarkedSharedBy(): void
    {
        $doctor = $this->doctor();
        $created = $this->service()->create(self::NURSE, $this->input($doctor['user_id']));
        $this->assertSame('active', $created['share']['state']);
        $this->assertNull($created['whatsapp']);

        $this->assertTrue((new User())->isPatientVisibleInStaffList($doctor['user_id'], 'pro', TestFixtures::PATIENT_A), 'patient dans « Mes patients »');
        $rows = $this->service()->followUp()->decorateList($doctor, [['id' => TestFixtures::PATIENT_A], ['id' => TestFixtures::PATIENT_B]], $this->service()->profiles());
        $this->assertStringStartsWith('Nina I., infirmi', (string) $rows[0]['shared_by']);
        $this->assertNull($rows[1]['shared_by']);

        $file = $this->service()->followUp()->forPatientFile($doctor, TestFixtures::PATIENT_A, $this->service()->profiles());
        $this->assertSame($created['share']['id'], $file['received'][0]['share_id']);
        $this->assertTrue($file['restricted']);
        $sharerFile = $this->service()->followUp()->forPatientFile(self::NURSE, TestFixtures::PATIENT_A, $this->service()->profiles());
        $this->assertStringStartsWith('Claire B.', (string) $sharerFile['sent'][0]['shared_with']);

        $notif = $this->db()->prepare("SELECT title, message FROM notifications WHERE user_id = ? AND type = 'patient_share_received'");
        $notif->execute([$doctor['user_id']]);
        $row = $notif->fetch(PDO::FETCH_ASSOC);
        $this->assertStringContainsString('Robert, 72 ans (Marseille 3e)', (string) $row['message'], 'prénom, âge, secteur');
        $this->assertStringNotContainsString('Durand', $row['title'] . $row['message'], 'jamais le nom');

        $events = array_column($this->service()->journal(self::NURSE, (string) $created['share']['id'])['events'], 'event');
        $this->assertSame(['created', 'added_to_list'], $events);
        $this->assertRefused('ALREADY_SHARED', fn () => $this->service()->create(self::NURSE, $this->input($doctor['user_id'])));
    }

    public function testRecipientAccessIsLimited(): void
    {
        $doctor = $this->doctor();
        $this->service()->create(self::NURSE, $this->input($doctor['user_id']));
        $db = $this->db();

        $this->assertTrue(PatientShareFollowUp::isRestricted($db, $doctor['user_id'], TestFixtures::PATIENT_A));
        $card = $this->profileDocument('carte_vitale');
        $prescription = $this->appointmentDocument('ordonnance');
        $this->assertFalse(MedicalDocumentAccess::userCanAccess($db, $doctor, MedicalDocumentAccess::loadForAccess($db, $card)), 'carte Vitale masquée');
        $this->assertTrue(MedicalDocumentAccess::userCanAccess($db, $doctor, MedicalDocumentAccess::loadForAccess($db, $prescription)), 'ordonnance visible');
        $this->assertTrue(MedicalDocumentAccess::userCanAccess($db, self::NURSE, MedicalDocumentAccess::loadForAccess($db, $card)), 'le soignant qui suit garde tout');

        try {
            (new HealthRecordService())->getRecapForViewer($doctor, TestFixtures::PATIENT_A);
            $this->fail('Carnet de santé masqué au destinataire');
        } catch (RuntimeException $e) {
            $this->assertSame('Accès carnet refusé', $e->getMessage());
        }
        $appointment = ['patient_id' => TestFixtures::PATIENT_A, 'created_by' => TestFixtures::PATIENT_A, 'assigned_pro_id' => null, 'status' => 'confirmed'];
        $this->assertFalse(AppointmentConversation::canAccess($doctor, $appointment), 'échanges patient ↔ soignants masqués');
    }

    public function testOpinionRecipientGetsThePatientAndTheBillingCardButNotTheMutual(): void
    {
        $doctor = $this->doctor();
        $opinion = (new OpinionRequestService($this->db(), $this->service()))->create(self::NURSE, [
            'appointment_id' => $this->appointment(),
            'reason' => 'wound',
            'urgency' => 'none',
            'message' => 'Plaie au talon qui ne cicatrise pas.',
            'include_full_identity' => false,
        ]);
        $created = $this->service()->create(self::NURSE, [
            'kind' => 'opinion',
            'opinion_request_id' => $opinion['id'],
            'patient_informed' => true,
            'recipient_source' => 'search',
            'recipient_profile_id' => $doctor['user_id'],
        ]);
        $db = $this->db();

        $this->assertTrue((new User())->isPatientVisibleInStaffList($doctor['user_id'], 'pro', TestFixtures::PATIENT_A), 'patient dans « Mes patients » du médecin');
        $this->assertTrue(PatientShareFollowUp::isRestricted($db, $doctor['user_id'], TestFixtures::PATIENT_A), 'fiche en lecture seule');
        $flag = $db->prepare('SELECT include_full_identity FROM opinion_requests WHERE id = ?');
        $flag->execute([$opinion['id']]);
        $this->assertSame(1, (int) $flag->fetchColumn(), 'identité complète pour facturer');

        $card = $this->profileDocument('carte_vitale');
        $mutual = $this->profileDocument('carte_mutuelle');
        $this->assertTrue(MedicalDocumentAccess::userCanAccess($db, $doctor, MedicalDocumentAccess::loadForAccess($db, $card)), 'carte Vitale visible pour facturer');
        $this->assertFalse(MedicalDocumentAccess::userCanAccess($db, $doctor, MedicalDocumentAccess::loadForAccess($db, $mutual)), 'mutuelle masquée');
        $this->assertSame(['carte_mutuelle', 'autres_assurances'], PatientShareFollowUp::maskedDocumentTypes($db, $doctor, TestFixtures::PATIENT_A));

        $file = $this->service()->followUp()->forPatientFile($doctor, TestFixtures::PATIENT_A, $this->service()->profiles());
        $this->assertSame($created['share']['id'], $file['received'][0]['share_id']);
        $sharerFile = $this->service()->followUp()->forPatientFile(self::NURSE, TestFixtures::PATIENT_A, $this->service()->profiles());
        $this->assertSame([], $sharerFile['sent'], 'demande déjà listée dans « Demandes d’avis »');

        $this->service()->revoke(self::NURSE, (string) $created['share']['id']);
        PatientShareFollowUp::forget();
        $this->assertFalse((new User())->isPatientVisibleInStaffList($doctor['user_id'], 'pro', TestFixtures::PATIENT_A), 'accès retiré : patient retiré');
    }

    public function testRecipientWhoAlreadyFollowedThePatientKeepsFullAccessAndThePatient(): void
    {
        $doctor = $this->doctor();
        $this->db()->prepare("
            INSERT INTO patient_professional_access (id, patient_id, professional_id, source, appointment_id, created_at)
            VALUES (?, ?, ?, 'manual_link', NULL, NOW() - INTERVAL 1 DAY)
        ")->execute([Uuid::v4(), TestFixtures::PATIENT_A, $doctor['user_id']]);
        $created = $this->service()->create(self::NURSE, $this->input($doctor['user_id']));
        $this->assertFalse(PatientShareFollowUp::isRestricted($this->db(), $doctor['user_id'], TestFixtures::PATIENT_A));

        $this->service()->revoke(self::NURSE, (string) $created['share']['id']);
        $this->assertTrue((new User())->isPatientVisibleInStaffList($doctor['user_id'], 'pro', TestFixtures::PATIENT_A), 'suivi antérieur conservé');
    }

    public function testRevocationRemovesThePatientAndClosesTheConversation(): void
    {
        $doctor = $this->doctor();
        $shareId = (string) $this->service()->create(self::NURSE, $this->input($doctor['user_id']))['share']['id'];
        $share = $this->service()->load($shareId);
        $this->assertTrue(PatientShareConversation::canPost($this->db(), $doctor, $share));
        AppointmentConversation::insertShareMessage($this->db(), new User(), $shareId, $doctor['user_id'], 'Je passe demain.');

        $this->service()->revoke(self::NURSE, $shareId);
        $this->assertFalse((new User())->isPatientVisibleInStaffList($doctor['user_id'], 'pro', TestFixtures::PATIENT_A), 'patient retiré de la liste');
        $share = $this->service()->load($shareId);
        $this->assertFalse(PatientShareConversation::canRead($doctor, $share), 'plus d\'accès à la discussion');
        $this->assertTrue(PatientShareConversation::canRead(self::NURSE, $share), 'le partageur garde la lecture');
        $this->assertFalse(PatientShareConversation::canPost($this->db(), self::NURSE, $share));
        $this->assertCount(1, AppointmentConversation::listShareMessages($this->db(), $shareId, new User()));
        $this->assertRefused('SHARE_REVOKED', fn () => $this->service()->openById($doctor, $shareId));
    }

    public function testRecipientDeclinesAndSharerIsNotified(): void
    {
        $doctor = $this->doctor();
        $shareId = (string) $this->service()->create(self::NURSE, $this->input($doctor['user_id']))['share']['id'];
        $this->assertRefused('NOT_FOUND', fn () => $this->service()->decline(self::NURSE, $shareId), 'seul le destinataire refuse');

        $this->assertSame('declined', $this->service()->decline($doctor, $shareId)['state']);
        $this->assertFalse((new User())->isPatientVisibleInStaffList($doctor['user_id'], 'pro', TestFixtures::PATIENT_A));
        $this->assertRefused('SHARE_DECLINED', fn () => $this->service()->openById($doctor, $shareId));
        $notif = $this->db()->prepare("SELECT message FROM notifications WHERE user_id = ? AND type = 'patient_share_declined' AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.share_id')) = ?");
        $notif->execute([TestFixtures::NURSE, $shareId]);
        $this->assertStringStartsWith('Claire B.', (string) $notif->fetchColumn());
        $this->assertContains('declined', array_column($this->service()->journal(self::NURSE, $shareId)['events'], 'event'));
        // Après un refus, le soignant peut partager à nouveau.
        $this->assertSame('active', $this->service()->create(self::NURSE, $this->input($doctor['user_id']))['share']['state']);
    }

    public function testShareFromThePatientFileWithoutAppointment(): void
    {
        $this->appointment();
        $doctor = $this->doctor();
        $input = $this->input($doctor['user_id']);
        unset($input['appointment_id']);
        $created = $this->service()->create(self::NURSE, $input + ['patient_id' => TestFixtures::PATIENT_A]);
        $this->assertNull($created['share']['appointment_id']);
        $this->assertSame(TestFixtures::PATIENT_A, $created['share']['patient_dossier_id']);
        $this->assertSame('Robert', $this->service()->recordContent($this->service()->load((string) $created['share']['id']))['first_name']);
        $this->assertRefused('NOT_FOUND', fn () => $this->service()->create($doctor, ['patient_id' => TestFixtures::PATIENT_B] + $input), 'patient non suivi');
        $other = $this->createTemporaryPro($this->db(), 'nurse', 'Julie', 'Benoiton');
        $reshare = ['patient_id' => TestFixtures::PATIENT_A, 'recipient_profile_id' => $other] + $input;
        $this->assertRefused('SHARED_PATIENT_NO_RESHARE', fn () => $this->service()->create($doctor, $reshare), 'le destinataire ne re-partage pas');
    }

    public function testConsultationsAreTracedAtMostOncePerHour(): void
    {
        $doctor = $this->doctor();
        $shareId = (string) $this->service()->create(self::NURSE, $this->input($doctor['user_id']))['share']['id'];
        $this->service()->followUp()->recordView($doctor, TestFixtures::PATIENT_A);
        $this->service()->followUp()->recordView($doctor, TestFixtures::PATIENT_A);
        $this->service()->followUp()->recordView(self::NURSE, TestFixtures::PATIENT_A);
        $events = array_column($this->service()->journal(self::NURSE, $shareId)['events'], 'event');
        $this->assertSame(['created', 'added_to_list', 'viewed'], $events);
    }

    public function testConversationAttachmentIsReadableByParticipantsOnly(): void
    {
        $doctor = $this->doctor();
        $shareId = (string) $this->service()->create(self::NURSE, $this->input($doctor['user_id']))['share']['id'];
        $docId = Uuid::v4();
        $this->db()->prepare("
            INSERT INTO medical_documents (id, appointment_id, uploaded_by, file_name, file_path, file_size, mime_type, document_type, encrypted, created_at)
            VALUES (?, NULL, ?, 'plaie.jpg', 'x/plaie.encrypted', 10, 'image/jpeg', 'conversation_attachment', 1, NOW())
        ")->execute([$docId, TestFixtures::NURSE]);
        $this->documentIds[] = $docId;
        AppointmentConversation::insertShareMessage($this->db(), new User(), $shareId, TestFixtures::NURSE, '[Pièce jointe]', $docId);

        $doc = MedicalDocumentAccess::loadForAccess($this->db(), $docId);
        $this->assertTrue(MedicalDocumentAccess::userCanAccess($this->db(), $doctor, $doc));
        $this->assertFalse(MedicalDocumentAccess::userCanAccess($this->db(), ['user_id' => TestFixtures::PATIENT_A, 'role' => 'patient'], $doc), 'jamais le patient');
        $this->assertFalse(MedicalDocumentAccess::userCanAccess($this->db(), ['user_id' => TestFixtures::PRO, 'role' => 'pro'], $doc));
    }

    public function testRecipientSearchByNameAndProfession(): void
    {
        $doctor = $this->doctor();
        $nurse = $this->createTemporaryPro($this->db(), 'nurse', 'Julie', 'Benoiton');
        $index = new PersonSearchIndex($this->db());
        $index->reindexProfile($doctor['user_id']);
        $index->reindexProfile($nurse);
        $search = new PatientShareRecipientSearch($this->db(), $this->service());

        $ids = array_column($search->search(TestFixtures::NURSE, 'beno'), 'id');
        $this->assertContains($doctor['user_id'], $ids);
        $this->assertContains($nurse, $ids);
        $doctors = $search->search(TestFixtures::NURSE, 'beno', 'medecin');
        $this->assertSame([$doctor['user_id']], array_column($doctors, 'id'));
        $this->assertStringStartsWith('Claire B.', $doctors[0]['label']);
        $this->assertSame('Médecin généraliste', $doctors[0]['profession_label']);
        $this->assertArrayNotHasKey('phone', $doctors[0]);
        $this->assertNotContains($nurse, array_column($search->search($nurse, 'beno'), 'id'), 'jamais soi-même');
        $this->assertSame([], $search->search(TestFixtures::NURSE, 'b'), 'au moins 2 lettres ou une profession');

        $created = $this->service()->create(self::NURSE, ['recipient_source' => 'search', 'recipient_profile_id' => $nurse] + $this->input(null));
        $this->assertSame('in_app', $created['share']['channel']);
        $this->assertSame('Julie', $created['share']['recipient']['first_name']);
        $this->assertSame('infirmier', $created['share']['recipient']['profession']);
    }

    public function testPendingAccountSeesValidationMessageAtLogin(): void
    {
        $email = 'attente-' . bin2hex(random_bytes(4)) . '@test.invalid';
        $this->emails[] = $email;
        (new RegistrationRequest())->create([
            'role' => 'pro', 'email' => $email, 'first_name' => 'Paul', 'last_name' => 'Martin',
            'emploi' => 'Médecin généraliste', 'rpps' => '10101010101',
        ]);
        try {
            (new Auth())->loginWithPassword($email, 'peu-importe-1234');
            $this->fail('Connexion refusée attendue');
        } catch (DomainException $e) {
            $this->assertStringStartsWith('Votre compte est en cours de validation', $e->getMessage());
        }
        try {
            (new Auth())->checkEmail($email);
            $this->fail('Message dès la saisie de l’e-mail attendu');
        } catch (DomainException $e) {
            $this->assertStringStartsWith('Votre compte est en cours de validation', $e->getMessage());
        }
        try {
            (new Auth())->loginWithPassword('inconnu-' . bin2hex(random_bytes(3)) . '@test.invalid', 'x-1234567');
            $this->fail('Connexion refusée attendue');
        } catch (DomainException $e) {
            $this->assertSame('Email ou mot de passe incorrect', $e->getMessage());
        }
    }

    /** @return array{user_id: string, role: string} */
    private function doctor(): array
    {
        return ['user_id' => $this->createTemporaryPro($this->db(), 'pro', 'Claire', 'Benoit', 'Médecin généraliste'), 'role' => 'pro'];
    }

    /** @return array<string, mixed> */
    private function input(?string $recipientId): array
    {
        $input = [
            'kind' => 'record',
            'appointment_id' => $this->appointment(),
            'patient_informed' => true,
        ];
        if ($recipientId !== null) {
            $input += ['recipient_source' => 'search', 'recipient_profile_id' => $recipientId];
        }

        return $input;
    }

    private function profileDocument(string $type): string
    {
        $id = Uuid::v4();
        $this->db()->prepare("
            INSERT INTO medical_documents (id, appointment_id, patient_id, uploaded_by, file_name, file_path, file_size, mime_type, document_type, encrypted, created_at)
            VALUES (?, NULL, ?, ?, 'doc.pdf', 'x/doc.encrypted', 10, 'application/pdf', ?, 1, NOW())
        ")->execute([$id, TestFixtures::PATIENT_A, TestFixtures::PATIENT_A, $type]);
        $this->db()->prepare('INSERT INTO patient_documents (id, patient_id, document_type, medical_document_id, created_at) VALUES (?, ?, ?, ?, NOW())')
            ->execute([Uuid::v4(), TestFixtures::PATIENT_A, $type, $id]);
        $this->documentIds[] = $id;

        return $id;
    }

    private function appointmentDocument(string $type): string
    {
        $id = Uuid::v4();
        $this->db()->prepare("
            INSERT INTO medical_documents (id, appointment_id, uploaded_by, file_name, file_path, file_size, mime_type, document_type, encrypted, created_at)
            VALUES (?, ?, ?, 'doc.pdf', 'x/doc.encrypted', 10, 'application/pdf', ?, 1, NOW())
        ")->execute([$id, $this->appointment(), TestFixtures::NURSE, $type]);
        $this->documentIds[] = $id;

        return $id;
    }

    private function appointment(): string
    {
        if ($this->appointmentId !== null) {
            return $this->appointmentId;
        }
        $this->backupPatientIdentity($this->db(), TestFixtures::PATIENT_A);
        $crypto = new Crypto();
        $address = $crypto->encryptField('12 Rue Bouès, 13003 Marseille, France');
        $first = $crypto->encryptField('Robert');
        $last = $crypto->encryptField('Durand');
        $birth = $crypto->encryptField((new DateTimeImmutable('-72 years -10 days'))->format('Y-m-d'));
        $this->db()->prepare('UPDATE profiles SET first_name_encrypted = ?, first_name_dek = ?, last_name_encrypted = ?, last_name_dek = ?, birth_date_encrypted = ?, birth_date_dek = ? WHERE id = ?')
            ->execute([$first['encrypted'], $first['dek'], $last['encrypted'], $last['dek'], $birth['encrypted'], $birth['dek'], TestFixtures::PATIENT_A]);
        $this->appointmentId = Uuid::v4();
        $this->db()->prepare(
            "INSERT INTO appointments (id, type, status, created_by, created_by_role, form_type, location_lat, location_lng,
                address_encrypted, address_dek, scheduled_at, patient_id, assigned_nurse_id)
             VALUES (?, 'nursing', 'confirmed', ?, 'patient', 'nursing', 43.3, 5.38, ?, ?, NOW() + INTERVAL 1 DAY, ?, ?)"
        )->execute([$this->appointmentId, TestFixtures::PATIENT_A, $address['encrypted'], $address['dek'], TestFixtures::PATIENT_A, TestFixtures::NURSE]);

        return $this->appointmentId;
    }

    private function assertRefused(string $code, callable $call, string $why = ''): void
    {
        try {
            $call();
            $this->fail('Refus attendu : ' . $code . ' ' . $why);
        } catch (HttpStatusException $e) {
            $this->assertSame($code, $e->errorCode, $why);
        }
    }

    private function service(): PatientShareService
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
