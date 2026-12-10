<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../fixtures/SkipsWithoutPdo.php';
require_once __DIR__ . '/../TestDatabase.php';
require_once __DIR__ . '/../fixtures/TestFixtures.php';
require_once __DIR__ . '/../fixtures/RestoresPatientIdentity.php';
require_once __DIR__ . '/../../lib/patient-share/OpinionRequestService.php';
require_once __DIR__ . '/../../lib/patient-share/OpinionRequestHistory.php';
require_once __DIR__ . '/../../lib/patient-share/PatientShareContent.php';
require_once __DIR__ . '/../../lib/patient-share/PatientShareConversation.php';
require_once __DIR__ . '/../../models/User.php';

/**
 * Demande d'avis : motif et urgence contrôlés, identité réduite côté destinataire, photos chiffrées
 * accessibles au seul demandeur et au destinataire, réponse unique notifiée au demandeur.
 */
final class OpinionRequestServiceTest extends TestCase
{
    use SkipsWithoutPdo;
    use RestoresPatientIdentity;

    private const NURSE = ['user_id' => TestFixtures::NURSE, 'role' => 'nurse'];
    private const PRO = ['user_id' => TestFixtures::PRO, 'role' => 'pro'];
    private const OTHER = ['user_id' => TestFixtures::PRELEVEUR, 'role' => 'preleveur'];
    /** PNG 1×1. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private ?PDO $db = null;
    private ?string $appointmentId = null;
    /** @var list<string> */
    private array $tmpFiles = [];

    protected function tearDown(): void
    {
        $this->restorePatientIdentity($this->db);
        if ($this->db !== null && $this->appointmentId !== null) {
            $this->db->prepare('DELETE FROM opinion_request_photos WHERE opinion_request_id IN (SELECT id FROM opinion_requests WHERE appointment_id = ?)')->execute([$this->appointmentId]);
            $this->db->prepare('DELETE FROM opinion_requests WHERE appointment_id = ?')->execute([$this->appointmentId]);
            $this->db->prepare('DELETE FROM appointment_conversation_messages WHERE patient_share_id IN (SELECT id FROM patient_shares WHERE appointment_id = ?)')->execute([$this->appointmentId]);
            $this->db->prepare('DELETE FROM patient_shares WHERE appointment_id = ?')->execute([$this->appointmentId]);
            // Une demande d'avis ouverte met le patient dans la liste du médecin : lien retiré après le test.
            $this->db->prepare("DELETE FROM patient_professional_access WHERE source = 'patient_share' AND professional_id IN (?, ?)")
                ->execute([TestFixtures::PRO, self::OTHER['user_id']]);
            $this->db->prepare('DELETE FROM appointments WHERE id = ?')->execute([$this->appointmentId]);
        }
        foreach ($this->tmpFiles as $f) {
            @unlink($f);
        }
        $this->db = null;
        $this->appointmentId = null;
        parent::tearDown();
    }

    public function testCreateValidatesReasonUrgencyAndMessage(): void
    {
        $service = $this->opinions();
        $this->assertRefused('INVALID_REASON', fn () => $service->create(self::NURSE, $this->request(['reason' => 'astrologie'])));
        $this->assertRefused('REASON_DETAIL_REQUIRED', fn () => $service->create(self::NURSE, $this->request(['reason' => 'other'])));
        $this->assertRefused('INVALID_URGENCY', fn () => $service->create(self::NURSE, $this->request(['urgency' => 'hier'])));
        $this->assertRefused('MESSAGE_REQUIRED', fn () => $service->create(self::NURSE, $this->request(['message' => 'court'])));
        $this->assertRefused('NOT_FOUND', fn () => $service->create(self::PRO, $this->request()), 'sans accès au RDV');
        $this->assertRefused('FORBIDDEN', fn () => $service->create(['user_id' => TestFixtures::PATIENT_A, 'role' => 'patient'], $this->request()));
    }

    public function testRecipientSeesFullIdentityToBillTheTeleexpertise(): void
    {
        [, $share] = $this->sharedRequest();
        $view = $this->content($share, self::PRO)['opinion'];
        $this->assertSame('Robert', $view['patient']['first_name']);
        $this->assertSame('Durand', $view['patient']['last_name'], 'identité complète : le médecin facture');
        $this->assertSame(72, $view['patient']['age']);
        $this->assertSame('Marseille 3e', $view['patient']['sector']);
        $this->assertSame('Plaie / cicatrisation', $view['reason_label']);
        $this->assertSame('Urgent', $view['urgency_label']);
        $this->assertFalse($view['can_answer'], 'la réponse se fait dans la discussion');
        $this->assertFalse($view['can_close'], 'seul le demandeur clôt');
        $this->assertArrayNotHasKey('address', $view['patient']);

    }

    public function testPhotosAreLimitedEncryptedAndOnlyVisibleToParticipants(): void
    {
        [$requestId, $share, $token] = $this->sharedRequest();
        $service = $this->opinions();
        $ids = [];
        for ($i = 0; $i < OpinionRequestService::PHOTO_MAX; $i++) {
            $ids[] = $service->addRequestPhoto(self::NURSE, $requestId, $this->upload())['id'];
        }
        $this->assertRefused('TOO_MANY_PHOTOS', fn () => $service->addRequestPhoto(self::NURSE, $requestId, $this->upload()));
        $this->assertRefused('NOT_FOUND', fn () => $service->addRequestPhoto(self::PRO, $requestId, $this->upload()), 'seul le demandeur ajoute des photos');
        $this->assertRefused('FILE_TYPE_NOT_ALLOWED', fn () => $this->opinions()->addRequestPhoto(self::NURSE, $this->opinions()->create(self::NURSE, $this->request())['id'], $this->upload('%PDF-1.4 faux')));

        $stored = $this->db()->prepare('SELECT file_path FROM opinion_request_photos WHERE id = ?');
        $stored->execute([$ids[0]]);
        $raw = MedicalDocumentsInternal::readStoredFile((string) $stored->fetchColumn());
        $this->assertNotSame(base64_decode(self::PNG), $raw, 'photo chiffrée sur le disque');

        $this->assertSame(base64_decode(self::PNG), $service->photo(self::NURSE, $ids[0])['bytes']);
        $this->assertRefused('NOT_FOUND', fn () => $service->photo(self::PRO, $ids[0]), 'destinataire pas encore rattaché');
        $this->shares()->openByToken(self::PRO, $token);
        $this->assertSame('image/png', $service->photo(self::PRO, $ids[0])['mime_type']);
        $this->assertRefused('NOT_FOUND', fn () => $service->photo(self::OTHER, $ids[0]));
        $this->shares()->revoke(self::NURSE, (string) $share['id']);
        $this->assertRefused('NOT_FOUND', fn () => $service->photo(self::PRO, $ids[0]), 'partage révoqué : plus d\'accès');
    }

    public function testSingleAnswerNotifiesRequesterAndIsTraced(): void
    {
        [, $share, $token] = $this->sharedRequest();
        $service = $this->opinions();
        $this->assertRefused('NOT_FOUND', fn () => $service->answer(self::PRO, (string) $share['id'], 'Avant ouverture'), 'lien pas encore ouvert');
        $this->shares()->openByToken(self::PRO, $token);
        $this->assertRefused('FORBIDDEN', fn () => $service->answer(self::NURSE, (string) $share['id'], 'Je réponds à moi-même'));
        $this->assertRefused('ANSWER_REQUIRED', fn () => $service->answer(self::PRO, (string) $share['id'], ' '));

        $view = $service->answer(self::PRO, (string) $share['id'], 'Pansement hydrocolloïde, revoir dans 48 h.', $this->upload());
        $this->assertSame('Pansement hydrocolloïde, revoir dans 48 h.', $view['answer']['text']);
        $this->assertStringStartsWith('Pierre M.', $view['answer']['answered_by']);
        $this->assertFalse($view['can_answer']);
        $this->assertCount(1, array_filter($view['photos'], fn ($p) => $p['side'] === 'answer'));
        $this->assertRefused('OPINION_ALREADY_ANSWERED', fn () => $service->answer(self::PRO, (string) $share['id'], 'Deuxième réponse'));

        $sharerView = $this->content($this->shares()->load((string) $share['id']), self::NURSE);
        $this->assertSame('Durand', $sharerView['opinion']['patient']['last_name'], 'le demandeur voit l\'identité complète');
        $this->assertNotNull($sharerView['share']['answered_at']);

        $notif = $this->db()->prepare("SELECT title, message, data FROM notifications WHERE user_id = ? AND type = 'opinion_request_answered' ORDER BY created_at DESC LIMIT 1");
        $notif->execute([TestFixtures::NURSE]);
        $row = $notif->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($row, 'demandeur notifié');
        $this->assertStringNotContainsString('Robert', $row['title'] . $row['message']);
        $this->assertSame((string) $share['id'], json_decode((string) $row['data'], true)['share_id']);

        $events = array_column($this->shares()->journal(self::NURSE, (string) $share['id'])['events'], 'event');
        $this->assertContains('opinion_answered', $events);
    }

    public function testAnswerInConversationNotifiesRequesterThenRequesterCloses(): void
    {
        [, $share, $token] = $this->sharedRequest();
        $shareId = (string) $share['id'];
        $this->assertFalse(PatientShareConversation::canRead(self::PRO, $share), 'pas de discussion avant l\'ouverture du lien');
        $this->shares()->openByToken(self::PRO, $token);
        $share = $this->shares()->load($shareId);
        $this->assertTrue(PatientShareConversation::canPost($this->db(), self::PRO, $share));

        AppointmentConversation::insertShareMessage($this->db(), new User(), $shareId, TestFixtures::PRO, 'Pansement hydrocolloïde, revoir dans 48 h.');
        $this->assertTrue($this->opinions()->markAnsweredByMessage(self::PRO, $share), 'première réponse');
        $this->assertFalse($this->opinions()->markAnsweredByMessage(self::PRO, $share), 'une seule notification « a répondu »');
        $this->assertFalse($this->opinions()->markAnsweredByMessage(self::NURSE, $share), 'le demandeur ne « répond » pas');
        $notif = $this->db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'opinion_request_answered' AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.share_id')) = ?");
        $notif->execute([TestFixtures::NURSE, $shareId]);
        $this->assertSame(1, (int) $notif->fetchColumn());

        $messages = AppointmentConversation::listShareMessages($this->db(), $shareId, new User());
        $this->assertSame('Pansement hydrocolloïde, revoir dans 48 h.', $messages[0]['body']);

        $this->assertRefused('NOT_FOUND', fn () => $this->opinions()->close(self::PRO, $shareId), 'seul le demandeur clôt');
        $closed = $this->opinions()->close(self::NURSE, $shareId);
        $this->assertNotNull($closed['closed_at']);
        $this->assertFalse($closed['can_close']);
        $share = $this->shares()->load($shareId);
        $this->assertFalse(PatientShareConversation::canPost($this->db(), self::PRO, $share), 'discussion close');
        $this->assertFalse(PatientShareConversation::canPost($this->db(), self::NURSE, $share));
        $this->assertTrue(PatientShareConversation::canRead(self::PRO, $share), 'reste lisible');
        $events = array_column($this->shares()->journal(self::NURSE, $shareId)['events'], 'event');
        $this->assertSame(['created', 'opened', 'added_to_list', 'opinion_answered', 'opinion_closed'], $events);
        // Patient dans la liste du médecin, quelle que soit l'origine du lien (il pouvait déjà le suivre).
        $listed = $this->db()->prepare('SELECT 1 FROM patient_professional_access WHERE patient_id = ? AND professional_id = ?');
        $listed->execute([TestFixtures::PATIENT_A, TestFixtures::PRO]);
        $this->assertNotFalse($listed->fetchColumn(), 'la demande d\'avis ajoute le patient à la liste du médecin (facturation)');
    }

    public function testRequestStaysFindableInPatientFileAndInRecipientListAfterTheAnswer(): void
    {
        [$requestId, $share, $token] = $this->sharedRequest();
        $shareId = (string) $share['id'];
        $dossier = $this->db()->prepare('SELECT patient_dossier_id FROM opinion_requests WHERE id = ?');
        $dossier->execute([$requestId]);
        $dossierId = (string) $dossier->fetchColumn();
        $history = new OpinionRequestHistory($this->db(), $this->shares());

        $mine = array_values(array_filter($history->forDossier(self::NURSE, $dossierId), fn ($o) => $o['share_id'] === $shareId));
        $this->assertCount(1, $mine, 'le demandeur la voit dans la fiche du patient');
        $this->assertSame('sent', $mine[0]['direction']);
        $this->assertSame('waiting', $mine[0]['status']);
        $this->assertSame('Plaie / cicatrisation', $mine[0]['reason_label']);
        $this->assertArrayNotHasKey('message', $mine[0], 'ni le message ni la réponse dans la liste');
        $this->assertSame([], $history->received(self::PRO), "rien tant que le lien n'est pas ouvert");

        $this->shares()->openByToken(self::PRO, $token);
        $this->opinions()->answer(self::PRO, $shareId, 'Pansement hydrocolloïde, revoir dans 48 h.');
        $mine = array_values(array_filter($history->forDossier(self::NURSE, $dossierId), fn ($o) => $o['share_id'] === $shareId));
        $this->assertSame('answered', $mine[0]['status']);
        $this->assertStringStartsWith('Pierre M.', $mine[0]['counterpart']);

        $received = array_values(array_filter($history->received(self::PRO), fn ($o) => $o['share_id'] === $shareId));
        $this->assertCount(1, $received, 'le destinataire la retrouve dans son espace');
        $this->assertSame('received', $received[0]['direction']);
        $this->assertSame('Robert', $received[0]['patient']['first_name']);
        $this->assertSame('Durand', $received[0]['patient']['last_name'], 'identité complète, comme dans la demande');
        $this->assertSame([], array_filter($history->forDossier(self::OTHER, $dossierId), fn ($o) => $o['share_id'] === $shareId), "personne d'autre");

        $this->opinions()->close(self::NURSE, $shareId);
        $this->assertSame('closed', array_values(array_filter($history->forDossier(self::NURSE, $dossierId), fn ($o) => $o['share_id'] === $shareId))[0]['status']);
        $this->shares()->revoke(self::NURSE, $shareId);
        $this->assertSame([], array_filter($history->received(self::PRO), fn ($o) => $o['share_id'] === $shareId), 'révoquée : plus chez le destinataire');
    }

    public function testRegisteredRecipientIsNotifiedInAppWithoutPatientData(): void
    {
        $hash = UserIdentityLookup::patientPhoneDigitsHash('0611223344');
        $this->db()->prepare('UPDATE profiles SET phone_digits_hash = ? WHERE id = ?')->execute([$hash, TestFixtures::PRO]);
        try {
            $requestId = $this->opinions()->create(self::NURSE, $this->request())['id'];
            $created = $this->shares()->create(self::NURSE, $this->shareInput($requestId, ['phone' => '06 11 22 33 44'], TestFixtures::PRO));
            $this->assertSame('in_app', $created['share']['channel']);
            $this->assertNull($created['token'], 'pas de lien à envoyer dans Cary');

            $notif = $this->db()->prepare("SELECT title, message FROM notifications WHERE user_id = ? AND type = 'opinion_request_received' ORDER BY created_at DESC LIMIT 1");
            $notif->execute([TestFixtures::PRO]);
            $row = $notif->fetch(PDO::FETCH_ASSOC);
            $this->assertSame('Nouvelle demande d’avis · Urgent', $row['title']);
            $this->assertStringContainsString('— Motif : Plaie / cicatrisation', $row['message']);
            $this->assertStringNotContainsString('photo', $row['message'], 'aucune photo jointe');
            $this->assertStringNotContainsString('Robert', $row['message']);
            $this->assertSame('Robert', $this->content($this->shares()->openById(self::PRO, (string) $created['share']['id']), self::PRO)['opinion']['patient']['first_name']);
        } finally {
            $this->db()->prepare('UPDATE profiles SET phone_digits_hash = NULL WHERE id = ?')->execute([TestFixtures::PRO]);
        }
    }

    public function testWhatsappOpinionMessageHasNoPatientNameNorMedicalDetail(): void
    {
        $requestId = $this->opinions()->create(self::NURSE, $this->request([
            'reason' => 'other',
            'reason_detail' => 'Escarre sacrée de Robert Durand',
            'urgency' => '48h',
        ]))['id'];
        $this->opinions()->addRequestPhoto(self::NURSE, $requestId, $this->upload());
        $created = $this->shares()->create(self::NURSE, $this->shareInput($requestId, ['profession' => 'medecin_specialiste', 'last_name' => 'Martin']));

        $text = (string) $created['whatsapp']['text'];
        $this->assertStringStartsWith("Bonjour Docteur Martin,\n", $text);
        $this->assertStringContainsString('Spécialité : Médecin spécialiste.', $text);
        $this->assertStringContainsString('Motif : Autre.', $text);
        $this->assertStringContainsString('Urgence : À traiter sous 48 h.', $text);
        $this->assertStringContainsString('Photo jointe : Oui (visible après connexion).', $text);
        $this->assertStringContainsString('/p/avis/' . $created['token'], $text);
        foreach (['Robert', 'Durand', 'Escarre', 'talon', 'ans', 'Marseille'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $text, 'pas de donnée patient ni médicale : ' . $forbidden);
        }
        $this->assertStringStartsWith('https://wa.me/33612345678?text=', (string) $created['whatsapp']['url']);
        $this->assertSame($text, rawurldecode(substr((string) $created['whatsapp']['url'], strlen('https://wa.me/33612345678?text='))));
    }

    /** @return array{0: string, 1: array<string, mixed>, 2: string} demande, ligne patient_shares, jeton du lien */
    private function sharedRequest(array $overrides = []): array
    {
        $requestId = $this->opinions()->create(self::NURSE, $this->request($overrides))['id'];
        $created = $this->shares()->create(self::NURSE, $this->shareInput($requestId));

        return [$requestId, $this->shares()->load((string) $created['share']['id']), (string) $created['token']];
    }

    /** @return array<string, mixed> */
    private function content(array $share, array $user): array
    {
        return (new PatientShareContent($this->db(), $this->shares()))->forViewer($share, $user);
    }

    /** @return array<string, mixed> */
    private function request(array $overrides = []): array
    {
        return $overrides + [
            'appointment_id' => $this->appointment(),
            'reason' => 'wound',
            'urgency' => 'urgent',
            'message' => 'Plaie du talon qui ne cicatrise pas depuis 3 semaines.',
            'include_full_identity' => false,
        ];
    }

    /** @return array<string, mixed> */
    private function shareInput(string $requestId, array $recipient = [], ?string $profileId = null): array
    {
        return [
            'kind' => 'opinion',
            'opinion_request_id' => $requestId,
            'patient_informed' => true,
            'recipient_profile_id' => $profileId,
            'recipient' => $recipient + ['first_name' => 'Pierre', 'last_name' => 'Medecin', 'profession' => 'medecin', 'phone' => '06 12 34 56 78'],
        ];
    }

    /** @return array<string, mixed> entrée $_FILES */
    private function upload(?string $bytes = null): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'avis-');
        file_put_contents($path, $bytes ?? base64_decode(self::PNG));
        $this->tmpFiles[] = $path;

        return ['name' => 'photo.png', 'tmp_name' => $path, 'size' => filesize($path), 'error' => UPLOAD_ERR_OK];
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

    private function opinions(): OpinionRequestService
    {
        return new OpinionRequestService($this->db(), $this->shares());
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
