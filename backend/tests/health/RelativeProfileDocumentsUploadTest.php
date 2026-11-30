<?php

declare(strict_types=1);

require_once __DIR__ . '/../fixtures/SkipsWithoutPdo.php';
require_once __DIR__ . '/../TestDatabase.php';
require_once __DIR__ . '/../fixtures/TestFixtures.php';
require_once __DIR__ . '/../support/HttpHarness.php';
require_once __DIR__ . '/../../config/upload-limits.php';
require_once __DIR__ . '/../../lib/UploadMimeTypes.php';
require_once __DIR__ . '/../../lib/MedicalDocumentsInternal.php';
require_once __DIR__ . '/../../lib/RelativeProfile.php';
require_once __DIR__ . '/../../models/PatientRelative.php';

use PHPUnit\Framework\TestCase;

/**
 * Documents de profil d'un proche (POST /api/patient-documents/upload) : l'admin dépose pour le proche depuis le compte
 * du titulaire, le titulaire les voit et en ajoute, un autre patient ne voit rien. Fichiers fictifs, aucune donnée réelle.
 */
final class RelativeProfileDocumentsUploadTest extends TestCase
{
    use SkipsWithoutPdo;

    /** PNG 1x1 transparent. */
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private PDO $db;
    private string $ownerId;
    private string $otherPatientId;
    private string $adminId;
    private string $relativeId;
    private string $otherRelativeId;
    /** @var list<string> */
    private array $profileIds = [];
    /** @var list<string> */
    private array $tmpFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->requirePdo();
        if (!TestDatabase::isConfigured()) {
            $this->markTestSkipped('TEST_DATABASE_DSN');
        }
        if (!function_exists('curl_init')) {
            $this->markTestSkipped('ext-curl requise');
        }
        $this->db = TestDatabase::pdo();
        $this->ownerId = $this->profile('patient');
        $this->otherPatientId = $this->profile('patient');
        $this->adminId = $this->profile('super_admin');
        $relatives = new PatientRelative($this->db);
        $this->relativeId = $relatives->create([
            'first_name' => 'Proche',
            'last_name' => 'Fictif',
            'relationship_type' => 'parent',
            'birth_date' => '1950-01-01',
        ], $this->ownerId);
        $this->otherRelativeId = $relatives->create([
            'first_name' => 'Autre',
            'last_name' => 'Fictif',
            'relationship_type' => 'child',
            'birth_date' => '2015-01-01',
        ], $this->otherPatientId);
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            $owners = array_values(array_unique($this->profileIds));
            if ($owners !== []) {
                $in = implode(',', array_fill(0, count($owners), '?'));
                $docs = $this->db->prepare("
                    SELECT md.id, md.file_path FROM medical_documents md
                    WHERE md.id IN (SELECT medical_document_id FROM patient_relative_documents WHERE patient_id IN ($in))
                       OR md.id IN (SELECT medical_document_id FROM patient_documents WHERE patient_id IN ($in))
                       OR md.uploaded_by IN ($in)
                ");
                $docs->execute([...$owners, ...$owners, ...$owners]);
                $rows = $docs->fetchAll(PDO::FETCH_ASSOC);
                $this->db->prepare("DELETE FROM patient_relative_documents WHERE patient_id IN ($in)")->execute($owners);
                $this->db->prepare("DELETE FROM patient_documents WHERE patient_id IN ($in)")->execute($owners);
                foreach ($rows as $row) {
                    MedicalDocumentsInternal::deleteStoredFile((string) $row['file_path']);
                    $this->db->prepare('DELETE FROM medical_documents WHERE id = ?')->execute([$row['id']]);
                }
                $stmt = $this->db->prepare("SELECT profile_id FROM patient_relatives WHERE patient_id IN ($in) AND profile_id IS NOT NULL");
                $stmt->execute($owners);
                $relativeProfiles = $stmt->fetchAll(PDO::FETCH_COLUMN);
                $this->db->prepare("DELETE FROM patient_relatives WHERE patient_id IN ($in)")->execute($owners);
                $all = array_values(array_unique(array_merge($owners, $relativeProfiles)));
                $allIn = implode(',', array_fill(0, count($all), '?'));
                $this->db->prepare("DELETE FROM profiles WHERE id IN ($allIn)")->execute($all);
                foreach ($relativeProfiles as $profileId) {
                    RelativeProfile::forget((string) $profileId);
                }
            }
        }
        foreach ($this->tmpFiles as $file) {
            @unlink($file);
        }
        unset($this->db);
        parent::tearDown();
    }

    public function testAdminUploadForARelativeLandsOnTheRelativeAndTheHolderSeesIt(): void
    {
        $uploaded = $this->upload($this->adminId, 'super_admin', [
            'user_id' => $this->ownerId,
            'relative_id' => $this->relativeId,
            'document_type' => 'carte_vitale',
        ], $this->pngFile());
        $this->assertSame(200, $uploaded['status'], $uploaded['raw']);
        $this->assertTrue($uploaded['json']['success'] ?? false);

        $stored = $this->db->prepare('SELECT medical_document_id FROM patient_relative_documents WHERE patient_id = ? AND relative_id = ? AND document_type = ?');
        $stored->execute([$this->ownerId, $this->relativeId, 'carte_vitale']);
        $documentId = (string) $stored->fetchColumn();
        $this->assertNotSame('', $documentId, 'Document rangé chez le proche');
        $holderDocs = $this->db->prepare('SELECT COUNT(*) FROM patient_documents WHERE patient_id = ?');
        $holderDocs->execute([$this->ownerId]);
        $this->assertSame(0, (int) $holderDocs->fetchColumn(), 'Rien dans les documents du titulaire');
        $uploader = $this->db->prepare('SELECT uploaded_by FROM medical_documents WHERE id = ?');
        $uploader->execute([$documentId]);
        $this->assertSame($this->adminId, $uploader->fetchColumn());

        $ownerToken = HttpHarness::token($this->ownerId, 'patient');
        $listed = HttpHarness::request('GET', '/api/patient-documents?relative_id=' . $this->relativeId, $ownerToken);
        $this->assertSame(200, $listed['status'], $listed['raw']);
        $this->assertContains($documentId, array_column($listed['json']['data'] ?? [], 'medical_document_id'));

        $download = HttpHarness::request('GET', '/api/medical-documents/' . $documentId . '/download', $ownerToken);
        $this->assertSame(200, $download['status'], 'Le titulaire ouvre le document déposé par l\'admin');
    }

    public function testAnotherPatientCannotListOrDownloadTheRelativeDocuments(): void
    {
        $uploaded = $this->upload($this->adminId, 'super_admin', [
            'user_id' => $this->ownerId,
            'relative_id' => $this->relativeId,
            'document_type' => 'carte_mutuelle',
        ], $this->pngFile());
        $this->assertSame(200, $uploaded['status'], $uploaded['raw']);
        $documentId = (string) ($uploaded['json']['data']['id'] ?? '');
        $this->assertNotSame('', $documentId);

        $otherToken = HttpHarness::token($this->otherPatientId, 'patient');
        $byRelative = HttpHarness::request('GET', '/api/patient-documents?relative_id=' . $this->relativeId, $otherToken);
        $this->assertSame(403, $byRelative['status']);
        $byHolder = HttpHarness::request('GET', '/api/patient-documents?user_id=' . $this->ownerId . '&relative_id=' . $this->relativeId, $otherToken);
        $this->assertSame(403, $byHolder['status']);
        $relativeProfileId = (string) RelativeProfile::profileIdForRelative($this->db, $this->relativeId);
        $byDossier = HttpHarness::request('GET', '/api/patient-documents?user_id=' . $relativeProfileId, $otherToken);
        $this->assertSame(403, $byDossier['status']);
        $this->assertStringNotContainsString($documentId, $byDossier['raw']);

        $download = HttpHarness::request('GET', '/api/medical-documents/' . $documentId . '/download', $otherToken);
        $this->assertSame(403, $download['status']);
    }

    public function testAdminCannotFileADocumentOnARelativeOfAnotherHolder(): void
    {
        $refused = $this->upload($this->adminId, 'super_admin', [
            'user_id' => $this->ownerId,
            'relative_id' => $this->otherRelativeId,
            'document_type' => 'carte_vitale',
        ], $this->pngFile());
        $this->assertSame(403, $refused['status'], $refused['raw']);
        $this->assertSame(0, $this->relativeDocumentCount($this->otherPatientId));
        $this->assertSame(0, $this->relativeDocumentCount($this->ownerId));
    }

    public function testHolderUploadsForTheRelative(): void
    {
        $uploaded = $this->upload($this->ownerId, 'patient', [
            'relative_id' => $this->relativeId,
            'document_type' => 'attestation_droits_ame',
        ], $this->pngFile());
        $this->assertSame(200, $uploaded['status'], $uploaded['raw']);

        $listed = HttpHarness::request('GET', '/api/patient-documents?relative_id=' . $this->relativeId, HttpHarness::token($this->ownerId, 'patient'));
        $this->assertSame(200, $listed['status']);
        $this->assertContains('attestation_droits_ame', array_column($listed['json']['data'] ?? [], 'document_type'));

        $intruder = $this->upload($this->otherPatientId, 'patient', [
            'relative_id' => $this->relativeId,
            'document_type' => 'carte_vitale',
        ], $this->pngFile());
        $this->assertSame(403, $intruder['status'], 'Un autre patient ne dépose rien chez ce proche');
        $this->assertSame(1, $this->relativeDocumentCount($this->ownerId));
    }

    public function testUnsupportedFileOrDocumentTypeIsRejected(): void
    {
        $text = $this->tmpFile('Contenu texte fictif', '.txt');
        $mime = $this->upload($this->ownerId, 'patient', [
            'relative_id' => $this->relativeId,
            'document_type' => 'carte_vitale',
        ], $text, 'text/plain');
        $this->assertSame(400, $mime['status'], $mime['raw']);
        $this->assertSame('Type de fichier non autorisé', $mime['json']['error'] ?? null);

        $type = $this->upload($this->ownerId, 'patient', [
            'relative_id' => $this->relativeId,
            'document_type' => 'ordonnance',
        ], $this->pngFile());
        $this->assertSame(400, $type['status'], $type['raw']);

        $this->assertSame(0, $this->relativeDocumentCount($this->ownerId));
    }

    public function testUploadLimitsMatchTheClients(): void
    {
        $this->assertSame(25 * 1024 * 1024, ONEANDLAB_MAX_UPLOAD_BYTES);
        foreach (['image/jpeg', 'image/png', 'image/heic', 'image/heif', 'image/webp', 'application/pdf'] as $mime) {
            $this->assertContains($mime, UploadMimeTypes::MEDICAL_DOCUMENT);
        }
        $this->assertNotContains('text/plain', UploadMimeTypes::MEDICAL_DOCUMENT);
    }

    /**
     * Upload multipart authentifié (Bearer) avec jeton CSRF de session, comme l'app.
     *
     * @param array<string, string> $fields
     * @return array{status: int, raw: string, json: array<string, mixed>|null}
     */
    private function upload(string $userId, string $role, array $fields, string $filePath, string $mime = 'image/png'): array
    {
        $base = HttpHarness::baseUrl();
        $token = HttpHarness::token($userId, $role);

        $cookie = '';
        $ch = curl_init($base . '/api/auth/csrf-token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$cookie): int {
                if (stripos($line, 'Set-Cookie:') === 0 && preg_match('/Set-Cookie:\s*([^;]+)/i', $line, $m)) {
                    $cookie = trim($m[1]);
                }

                return strlen($line);
            },
        ]);
        $csrfRaw = (string) curl_exec($ch);
        curl_close($ch);
        $csrf = (string) (json_decode($csrfRaw, true)['data']['csrf_token'] ?? '');
        $this->assertNotSame('', $csrf, 'Jeton CSRF : ' . $csrfRaw);

        $ch = curl_init($base . '/api/patient-documents/upload');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'X-CSRF-Token: ' . $csrf,
                'X-Client-Platform: mobile',
                'Cookie: ' . $cookie,
            ],
            CURLOPT_POSTFIELDS => [...$fields, 'file' => new CURLFile($filePath, $mime, basename($filePath))],
        ]);
        $raw = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $json = json_decode($raw, true);

        return ['status' => $status, 'raw' => $raw, 'json' => is_array($json) ? $json : null];
    }

    private function relativeDocumentCount(string $holderId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM patient_relative_documents WHERE patient_id = ?');
        $stmt->execute([$holderId]);

        return (int) $stmt->fetchColumn();
    }

    private function pngFile(): string
    {
        return $this->tmpFile((string) base64_decode(self::PNG_BASE64, true), '.png');
    }

    private function tmpFile(string $content, string $extension): string
    {
        $path = sys_get_temp_dir() . '/cary-relative-doc-' . bin2hex(random_bytes(6)) . $extension;
        file_put_contents($path, $content);
        $this->tmpFiles[] = $path;

        return $path;
    }

    private function profile(string $role): string
    {
        $id = TestFixtures::insertProfile($this->db, $role);
        $this->profileIds[] = $id;

        return $id;
    }
}
