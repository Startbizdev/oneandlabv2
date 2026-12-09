<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../fixtures/SkipsWithoutPdo.php';
require_once __DIR__ . '/../TestDatabase.php';
require_once __DIR__ . '/../fixtures/TestFixtures.php';
require_once __DIR__ . '/../fixtures/RestoresPatientIdentity.php';
require_once __DIR__ . '/../fixtures/CreatesTemporaryPro.php';
require_once __DIR__ . '/../../lib/patient-share/PatientShareService.php';
require_once __DIR__ . '/../../lib/patient-share/PatientShareContent.php';

/**
 * Lien de partage personnel : jeton haché, 7 jours, révocable, réouvrable par son destinataire,
 * refusé à tout autre compte ; la page publique ne montre aucune donnée patient. Un préleveur ne reçoit pas de partage.
 */
final class PatientShareServiceTest extends TestCase
{
    use SkipsWithoutPdo;
    use RestoresPatientIdentity;
    use CreatesTemporaryPro;

    private const NURSE = ['user_id' => TestFixtures::NURSE, 'role' => 'nurse'];
    private const PRO = ['user_id' => TestFixtures::PRO, 'role' => 'pro'];
    private const OTHER = ['user_id' => TestFixtures::PRELEVEUR, 'role' => 'preleveur'];

    private ?PDO $db = null;
    private ?string $appointmentId = null;

    protected function tearDown(): void
    {
        $this->restorePatientIdentity($this->db);
        if ($this->db !== null && $this->appointmentId !== null) {
            $this->db->prepare('DELETE FROM patient_shares WHERE appointment_id = ?')->execute([$this->appointmentId]);
            $this->db->prepare('DELETE FROM appointments WHERE id = ?')->execute([$this->appointmentId]);
            $this->db->prepare("DELETE FROM patient_professional_access WHERE patient_id = ? AND source = 'patient_share'")->execute([TestFixtures::PATIENT_A]);
        }
        $this->deleteTemporaryPros($this->db);
        $this->db = null;
        $this->appointmentId = null;
        parent::tearDown();
    }

    public function testCreateRequiresInformedPatientAndValidRecipient(): void
    {
        $service = $this->service();
        $this->assertRefused('PATIENT_NOT_INFORMED', fn () => $service->create(self::NURSE, ['patient_informed' => false] + $this->input()));
        $this->assertRefused('INVALID_PHONE', fn () => $service->create(self::NURSE, $this->input(['phone' => '12'])));
        $this->assertRefused('INVALID_PROFESSION', fn () => $service->create(self::NURSE, $this->input(['profession' => 'astronaute'])));
        $this->assertRefused('NOT_FOUND', fn () => $service->create(self::PRO, $this->input()), 'sans accès au RDV');
    }

    public function testTokenIsOnlyStoredHashedAndPublicViewHasNoPatientData(): void
    {
        $created = $this->service()->create(self::NURSE, $this->input());
        $token = (string) $created['token'];
        $this->assertSame('/p/fiche/' . $token, $created['path']);
        $this->assertGreaterThanOrEqual(43, strlen($token));

        $stored = $this->db()->query("SELECT token_hash FROM patient_shares WHERE appointment_id = '{$this->appointmentId}'")->fetchColumn();
        $this->assertSame(PatientShareService::hashToken($token), $stored);
        $this->assertStringNotContainsString($token, (string) $stored);

        $public = $this->service()->publicView($token);
        $this->assertSame('valid', $public['state']);
        $this->assertSame('Bonjour Docteur Martin', $public['salutation']);
        $this->assertStringNotContainsString('Robert', json_encode($public, JSON_UNESCAPED_UNICODE));
        $this->assertSame(['state' => 'invalid'], $this->service()->publicView(str_repeat('x', 43)));
    }

    public function testWhatsappRecordMessageGivesFirstNameAgeSectorOnly(): void
    {
        $created = $this->service()->create(self::NURSE, $this->input(['profession' => 'infirmier', 'first_name' => 'Julie']));
        $text = (string) $created['whatsapp']['text'];
        $this->assertStringStartsWith("Bonjour Julie,\n", $text, 'prénom pour un non-médecin');
        $this->assertStringContainsString(', souhaite partager avec vous la fiche d’un patient via Cary.', $text);
        $this->assertStringContainsString('Patient : Robert, 72 ans.', $text);
        $this->assertStringContainsString('Secteur : Marseille 3e.', $text);
        $this->assertStringContainsString('/p/fiche/' . $created['token'], $text);
        foreach (['Durand', 'Bouès', '12 Rue', '13003'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $text, 'ni nom ni adresse : ' . $forbidden);
        }
        $this->assertStringStartsWith('https://wa.me/33612345678?text=', (string) $created['whatsapp']['url']);

        $stored = $this->db()->prepare('SELECT recipient_phone_encrypted FROM patient_shares WHERE id = ?');
        $stored->execute([$created['share']['id']]);
        $this->assertStringNotContainsString('0612345678', (string) $stored->fetchColumn(), 'numéro stocké chiffré');
    }

    public function testInAppShareHasNoWhatsappMessage(): void
    {
        $hash = UserIdentityLookup::patientPhoneDigitsHash('0611223344');
        $this->db()->prepare('UPDATE profiles SET phone_digits_hash = ? WHERE id = ?')->execute([$hash, TestFixtures::PRO]);
        try {
            $created = $this->service()->create(self::NURSE, ['recipient_profile_id' => TestFixtures::PRO] + $this->input(['phone' => '0611223344']));
            $this->assertSame('in_app', $created['share']['channel']);
            $this->assertNull($created['whatsapp']);
        } finally {
            $this->db()->prepare('UPDATE profiles SET phone_digits_hash = NULL WHERE id = ?')->execute([TestFixtures::PRO]);
        }
    }

    public function testFirstProClaimsLinkReopensItAndOthersAreRefused(): void
    {
        $service = $this->service();
        $token = (string) $service->create(self::NURSE, $this->input())['token'];

        $share = $service->openByToken(self::PRO, $token);
        $this->assertSame(TestFixtures::PRO, $share['recipient_profile_id']);
        $content = (new PatientShareContent($this->db(), $service))->forViewer($share, self::PRO);
        $this->assertSame('Robert', $content['record']['first_name']);
        $this->assertSame(72, $content['record']['age']);

        $again = $service->openByToken(self::PRO, $token);
        $this->assertNotNull($again['first_opened_at'], 'lien réouvrable par son destinataire');
        $otherPro = ['user_id' => $this->createTemporaryPro($this->db(), 'pro', 'Claire', 'Benoit', 'Médecin généraliste'), 'role' => 'pro'];
        $this->assertRefused('SHARE_OTHER_RECIPIENT', fn () => $service->openByToken($otherPro, $token));
        $this->assertRefused('FORBIDDEN', fn () => $service->openByToken(self::OTHER, $token), 'un préleveur ne reçoit pas de partage');
        $this->assertSame('active', PatientShareService::state($service->load((string) $share['id'])));
    }

    public function testRevokedAndExpiredLinksAreClosed(): void
    {
        $service = $this->service();
        $created = $service->create(self::NURSE, $this->input());
        $token = (string) $created['token'];
        $this->assertSame('revoked', $service->revoke(self::NURSE, $created['share']['id'])['state']);
        $this->assertSame(['state' => 'revoked'], $service->publicView($token));
        $this->assertRefused('SHARE_REVOKED', fn () => $service->openByToken(self::PRO, $token));
        $this->assertRefused('NOT_FOUND', fn () => $service->revoke(self::PRO, $created['share']['id']), 'seul le partageur révoque');

        $other = $service->create(self::NURSE, $this->input());
        $this->db()->prepare('UPDATE patient_shares SET expires_at = NOW() - INTERVAL 1 MINUTE WHERE id = ?')->execute([$other['share']['id']]);
        $this->assertSame(['state' => 'expired'], $service->publicView((string) $other['token']));
        $this->assertRefused('SHARE_EXPIRED', fn () => $service->openByToken(self::PRO, (string) $other['token']));
    }

    public function testSharerListsLinksWithState(): void
    {
        $service = $this->service();
        $service->create(self::NURSE, $this->input());
        $list = array_values(array_filter($service->listForSharer(self::NURSE), fn ($s) => $s['appointment_id'] === $this->appointmentId));
        $this->assertCount(1, $list);
        $this->assertSame('pending', $list[0]['state']);
        $this->assertSame('Martin', $list[0]['recipient']['last_name']);
        $this->assertSame('Robert', $list[0]['patient']['first_name']);
    }

    public function testJournalTracesEveryStepForSharerAndAdminOnly(): void
    {
        $service = $this->service();
        $created = $service->create(self::NURSE, $this->input());
        $shareId = (string) $created['share']['id'];
        $service->publicView((string) $created['token']);
        $service->publicView((string) $created['token']); // rechargement : une seule trace
        $service->openByToken(self::PRO, (string) $created['token']);
        $otherPro = ['user_id' => $this->createTemporaryPro($this->db(), 'pro', 'Claire', 'Benoit', 'Médecin généraliste'), 'role' => 'pro'];
        try {
            $service->openByToken($otherPro, (string) $created['token']);
        } catch (HttpStatusException) {
        }
        $service->revoke(self::NURSE, $shareId);

        $journal = $service->journal(self::NURSE, $shareId);
        $this->assertSame(['created', 'link_viewed', 'opened', 'added_to_list', 'refused', 'revoked'], array_column($journal['events'], 'event'));
        $this->assertNull($journal['events'][1]['actor'], 'lien affiché sans connexion : aucun acteur');
        $this->assertStringStartsWith('Pierre M.', (string) $journal['events'][2]['actor']);
        $this->assertTrue($journal['events'][0]['is_sharer']);
        $this->assertArrayNotHasKey('patient', $journal['share'], 'le journal ne porte pas l\'identité du patient');

        $admin = $service->journal(['user_id' => TestFixtures::ADMIN, 'role' => 'super_admin'], $shareId);
        $this->assertCount(6, $admin['events']);
        $this->assertCount(6, $service->journal(self::PRO, $shareId)['events'], 'le destinataire voit l\'historique du partage');
        $this->assertRefused('NOT_FOUND', fn () => $service->journal($otherPro, $shareId), 'un autre professionnel ne le voit pas');

        $mirrored = $this->db()->prepare("SELECT action FROM access_logs WHERE resource_type = 'patient_share' AND resource_id = ? ORDER BY id");
        $mirrored->execute([$shareId]);
        $this->assertSame(
            ['patient_share_created', 'patient_share_link_viewed', 'patient_share_opened', 'patient_share_added_to_list', 'patient_share_refused', 'patient_share_revoked'],
            $mirrored->fetchAll(PDO::FETCH_COLUMN),
            'chaque événement est recopié dans le journal d\'accès HDS'
        );
    }

    public function testJournalCannotBeModifiedOrDeleted(): void
    {
        $created = $this->service()->create(self::NURSE, $this->input());
        $shareId = (string) $created['share']['id'];
        foreach ([
            'UPDATE patient_share_events SET event = \'revoked\' WHERE share_id = ?',
            'DELETE FROM patient_share_events WHERE share_id = ?',
        ] as $sql) {
            try {
                $this->db()->prepare($sql)->execute([$shareId]);
                $this->fail('Le journal doit refuser : ' . $sql);
            } catch (PDOException $e) {
                $this->assertStringContainsString('ajout seul', $e->getMessage());
            }
        }
        $count = $this->db()->prepare('SELECT COUNT(*) FROM patient_share_events WHERE share_id = ?');
        $count->execute([$shareId]);
        $this->assertSame(1, (int) $count->fetchColumn());
    }

    public function testSharerSignatureUsesGenderOrNeutralForm(): void
    {
        $profiles = $this->service()->profiles();
        $this->assertStringEndsWith(', infirmier(ère)', $profiles->sharerLabel(TestFixtures::NURSE), 'genre inconnu, prénom non reconnu');

        $female = (new Crypto())->encryptField('female');
        $this->db()->prepare('UPDATE profiles SET gender_encrypted = ?, gender_dek = ? WHERE id = ?')
            ->execute([$female['encrypted'], $female['dek'], TestFixtures::NURSE]);
        try {
            $this->assertSame('Nina I., infirmière', $profiles->sharerLabel(TestFixtures::NURSE));
        } finally {
            $this->db()->prepare('UPDATE profiles SET gender_encrypted = NULL, gender_dek = NULL WHERE id = ?')->execute([TestFixtures::NURSE]);
        }
    }

    /** @return array<string, mixed> */
    private function input(array $recipient = []): array
    {
        return [
            'kind' => 'record',
            'appointment_id' => $this->appointment(),
            'patient_informed' => true,
            'recipient' => $recipient + ['first_name' => 'Paul', 'last_name' => 'Martin', 'profession' => 'medecin', 'phone' => '06 12 34 56 78'],
        ];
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
        $this->db()->prepare('UPDATE profiles SET first_name_encrypted = ?, first_name_dek = ?, last_name_encrypted = ?, last_name_dek = ? WHERE id = ?')
            ->execute([$first['encrypted'], $first['dek'], $last['encrypted'], $last['dek'], TestFixtures::PATIENT_A]);
        $this->db()->prepare('UPDATE profiles SET birth_date_encrypted = ?, birth_date_dek = ? WHERE id = ?')
            ->execute([$birth['encrypted'], $birth['dek'], TestFixtures::PATIENT_A]);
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
