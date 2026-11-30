<?php

declare(strict_types=1);

require_once __DIR__ . '/../TestDatabase.php';
require_once __DIR__ . '/../fixtures/TestFixtures.php';
require_once __DIR__ . '/../support/HttpHarness.php';
require_once __DIR__ . '/../../lib/Crypto.php';
require_once __DIR__ . '/../../lib/RelativePhoto.php';
require_once __DIR__ . '/../../lib/RelativeProfile.php';
require_once __DIR__ . '/../../lib/storage/LocalObjectStore.php';
require_once __DIR__ . '/../../models/PatientRelative.php';

use PHPUnit\Framework\TestCase;

/**
 * Photo d'un proche : réservée au titulaire (écriture) et au titulaire / soignants du dossier (lecture),
 * format contrôlé sur le contenu, fichier chiffré supprimé au remplacement, au retrait et à la suppression du proche.
 */
final class RelativePhotoTest extends TestCase
{
    private PDO $db;
    private Crypto $crypto;
    private string $root;
    private string $ownerId;
    private string $otherPatientId;
    private string $relativeId;
    /** @var list<string> */
    private array $profileIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!TestDatabase::isConfigured()) {
            $this->markTestSkipped('TEST_DATABASE_DSN');
        }
        if (!function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('Extension gd requise');
        }
        $this->db = TestDatabase::pdo();
        $this->crypto = new Crypto();
        $this->root = sys_get_temp_dir() . '/cary-relative-photo-' . bin2hex(random_bytes(6));
        mkdir($this->root);
        MedicalFileStore::useStore(new LocalObjectStore($this->root));
        $this->ownerId = $this->profile('patient');
        $this->otherPatientId = $this->profile('patient');
        $this->relativeId = (new PatientRelative($this->db))->create([
            'first_name' => 'Test',
            'last_name' => 'Photo',
            'relationship_type' => 'child',
        ], $this->ownerId);
    }

    protected function tearDown(): void
    {
        MedicalFileStore::useStore(null);
        if (isset($this->root)) {
            exec('rm -rf ' . escapeshellarg($this->root));
        }
        if (isset($this->db)) {
            $owners = $this->profileIds;
            $in = implode(',', array_fill(0, count($owners), '?'));
            $stmt = $this->db->prepare("SELECT profile_id FROM patient_relatives WHERE patient_id IN ($in) AND profile_id IS NOT NULL");
            $stmt->execute($owners);
            $relativeProfiles = array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            $this->db->prepare("DELETE FROM patient_relatives WHERE patient_id IN ($in)")->execute($owners);
            $all = array_values(array_unique(array_merge($owners, $relativeProfiles)));
            $allIn = implode(',', array_fill(0, count($all), '?'));
            $this->db->prepare("DELETE FROM person_search_tokens WHERE subject_id IN ($allIn)")->execute($all);
            $this->db->prepare("DELETE FROM profiles WHERE id IN ($allIn)")->execute($all);
            foreach ($relativeProfiles as $profileId) {
                RelativeProfile::forget($profileId);
            }
        }
        parent::tearDown();
    }

    public function testHolderStoresReadsAndSeesThePhotoInThePayload(): void
    {
        $path = RelativePhoto::store($this->db, $this->crypto, $this->relativeId, $this->ownerId, $this->jpeg(2000, 1500));

        $this->assertStringStartsWith('/patient-relatives/' . $this->relativeId . '/photo?v=', $path);
        $relative = (new PatientRelative($this->db))->getById($this->relativeId, $this->ownerId);
        $this->assertSame($path, $relative['photo_api_path']);

        $photo = RelativePhoto::read($this->db, $this->crypto, $this->relativeId);
        $this->assertSame($this->ownerId, $photo['holder_id']);
        $this->assertSame('image/jpeg', $photo['mime']);
        $size = getimagesizefromstring((string) $photo['bytes']);
        $this->assertSame(RelativePhoto::MAX_SIDE, max($size[0], $size[1]), 'Photo lourde réduite à 1024 px');

        $stored = $this->storedFiles();
        $this->assertCount(1, $stored);
        $this->assertStringStartsNotWith("\xFF\xD8\xFF", (string) file_get_contents($stored[0]), 'Fichier chiffré sur disque');
    }

    public function testAnotherPatientCannotStoreOrDeleteThePhoto(): void
    {
        RelativePhoto::store($this->db, $this->crypto, $this->relativeId, $this->ownerId, $this->jpeg(40, 40));

        foreach ([
            fn () => RelativePhoto::store($this->db, $this->crypto, $this->relativeId, $this->otherPatientId, $this->jpeg(40, 40)),
            fn () => RelativePhoto::delete($this->db, $this->relativeId, $this->otherPatientId),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Proche d’un autre titulaire accepté');
            } catch (HttpStatusException $e) {
                $this->assertSame(404, $e->httpStatus);
            }
        }
        $this->assertNotNull(RelativePhoto::read($this->db, $this->crypto, $this->relativeId)['bytes'], 'Photo intacte');
    }

    public function testNonImageAndDisguisedFilesAreRefused(): void
    {
        $cases = [
            'pdf' => "%PDF-1.4\n" . str_repeat('x', 600),
            'texte' => str_repeat('pas une image ', 60),
            'faux jpeg' => "\xFF\xD8\xFF\xE0" . str_repeat("\x00", 600),
            'vide' => '',
        ];
        foreach ($cases as $label => $bytes) {
            try {
                RelativePhoto::store($this->db, $this->crypto, $this->relativeId, $this->ownerId, $bytes);
                $this->fail($label . ' accepté');
            } catch (HttpStatusException $e) {
                $this->assertSame(422, $e->httpStatus, $label);
            }
        }
        $this->assertNull(RelativePhoto::read($this->db, $this->crypto, $this->relativeId)['bytes']);
        $this->assertSame([], $this->storedFiles());
    }

    public function testTooLargeFileIsRefused(): void
    {
        $this->expectException(HttpStatusException::class);
        RelativePhoto::store($this->db, $this->crypto, $this->relativeId, $this->ownerId, str_repeat('a', RelativePhoto::MAX_BYTES + 1));
    }

    public function testReplaceAndDeleteRemoveTheEncryptedFiles(): void
    {
        $first = RelativePhoto::store($this->db, $this->crypto, $this->relativeId, $this->ownerId, $this->jpeg(40, 40));
        $second = RelativePhoto::store($this->db, $this->crypto, $this->relativeId, $this->ownerId, $this->png(50, 50));
        $this->assertNotSame($first, $second, 'Nouvelle URL à chaque photo');
        $this->assertCount(1, $this->storedFiles(), 'Ancienne photo supprimée');

        RelativePhoto::delete($this->db, $this->relativeId, $this->ownerId);
        $this->assertSame([], $this->storedFiles());
        $relative = (new PatientRelative($this->db))->getById($this->relativeId, $this->ownerId);
        $this->assertNull($relative['photo_api_path'], 'Avatar dessiné de retour');
        RelativePhoto::delete($this->db, $this->relativeId, $this->ownerId);
        $this->addToAssertionCount(1);
    }

    public function testDeletingTheRelativeDeletesItsPhoto(): void
    {
        RelativePhoto::store($this->db, $this->crypto, $this->relativeId, $this->ownerId, $this->jpeg(40, 40));
        $this->assertTrue((new PatientRelative($this->db))->delete($this->relativeId, $this->ownerId));
        $this->assertSame([], $this->storedFiles());
    }

    public function testPhotoIsOnlyServedToTheHolderOverHttp(): void
    {
        // Le serveur HTTP de test utilise le stockage de l'environnement (disque du backend).
        MedicalFileStore::useStore(null);
        RelativePhoto::store($this->db, $this->crypto, $this->relativeId, $this->ownerId, $this->jpeg(40, 40));
        $nurseId = $this->profile('nurse');
        $url = '/api/patient-relatives/' . $this->relativeId . '/photo';

        try {
            $this->assertSame(401, HttpHarness::request('GET', $url)['status']);
            $this->assertSame(404, HttpHarness::request('GET', $url, HttpHarness::token($this->otherPatientId, 'patient'))['status']);
            $this->assertSame(404, HttpHarness::request('GET', $url, HttpHarness::token($nurseId, 'nurse'))['status'], 'Soignant sans accès');

            $own = HttpHarness::request('GET', $url, HttpHarness::token($this->ownerId, 'patient'));
            $this->assertSame(200, $own['status']);
            $this->assertSame('image/jpeg', $own['headers']['content-type'] ?? null);
            $this->assertStringContainsString('private', $own['headers']['cache-control'] ?? '');
            $this->assertNotFalse(getimagesizefromstring($own['raw']));

            $admin = HttpHarness::request('GET', $url, HttpHarness::token(TestFixtures::ADMIN, 'super_admin'));
            $this->assertSame(200, $admin['status']);
            $this->assertSame(403, HttpHarness::request('DELETE', $url, HttpHarness::token($nurseId, 'nurse'))['status']);
            // L'admin Cary gère la photo pour le titulaire.
            $adminDelete = $this->deleteWithCsrf($url, TestFixtures::ADMIN, 'super_admin');
            $this->assertSame(200, $adminDelete, 'Suppression par l\'admin : ' . $this->lastBody);
            $this->assertSame(404, HttpHarness::request('GET', $url, HttpHarness::token($this->ownerId, 'patient'))['status']);
        } finally {
            RelativePhoto::delete($this->db, $this->relativeId, $this->ownerId);
        }
    }

    private string $lastBody = '';

    /** DELETE authentifié avec jeton CSRF de session, comme l'app web. */
    private function deleteWithCsrf(string $path, string $userId, string $role): int
    {
        $base = HttpHarness::baseUrl();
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
        $csrf = (string) (json_decode((string) curl_exec($ch), true)['data']['csrf_token'] ?? '');
        curl_close($ch);

        $ch = curl_init($base . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'DELETE',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . HttpHarness::token($userId, $role),
                'X-CSRF-Token: ' . $csrf,
                'Cookie: ' . $cookie,
            ],
        ]);
        $body = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $this->lastBody = $body . ' csrf=' . strlen($csrf) . ' cookie=' . ($cookie !== '' ? 'y' : 'n');

        return $status;
    }

    private function profile(string $role): string
    {
        $id = TestFixtures::insertProfile($this->db, $role);
        $this->profileIds[] = $id;

        return $id;
    }

    /** @return list<string> */
    private function storedFiles(): array
    {
        return glob($this->root . '/uploads/medical/relative-photos/*') ?: [];
    }

    private function jpeg(int $w, int $h): string
    {
        $image = imagecreatetruecolor($w, $h);
        imagefill($image, 0, 0, imagecolorallocate($image, 30, 160, 150));
        ob_start();
        imagejpeg($image);

        return (string) ob_get_clean();
    }

    private function png(int $w, int $h): string
    {
        $image = imagecreatetruecolor($w, $h);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
