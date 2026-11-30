<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../TestDatabase.php';
require_once __DIR__ . '/../fixtures/PharmacyFixtures.php';
require_once __DIR__ . '/../../lib/pharmacy/bootstrap.php';
require_once __DIR__ . '/../../lib/users/PatientProfessionalAccessService.php';

/**
 * Patient d'une commande acceptée : il entre dans « Mes patients » de la pharmacie et n'en sort plus
 * (clôture, annulation, seconde commande sans doublon). Une commande jamais acceptée ne crée aucun lien.
 */
final class PharmacyOrderPatientListTest extends TestCase
{
    private PDO $db;
    private PharmacyOrderService $service;
    private PatientProfessionalAccessService $access;
    private string $documentId = '';
    /** @var list<string> */
    private array $profileIds = [];

    protected function setUp(): void
    {
        if (!TestDatabase::isConfigured()) {
            $this->markTestSkipped('TEST_DATABASE_DSN non défini');
        }
        $this->db = TestDatabase::pdo();
        $this->service = new PharmacyOrderService($this->db, new PharmacyModuleConfig($this->db));
        $this->access = new PatientProfessionalAccessService($this->db);

        $this->documentId = PharmacyOrderService::newUuid();
        $this->db->prepare('
            INSERT INTO medical_documents (id, appointment_id, uploaded_by, file_name, file_path, file_size, mime_type,
                document_type, patient_id)
            VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?)
        ')->execute([
            $this->documentId, TestFixtures::PATIENT_A, 'ordonnance.pdf', 'phpunit/' . $this->documentId . '.pdf',
            128, 'application/pdf', 'ordonnance', TestFixtures::PATIENT_A,
        ]);
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            foreach ($this->profileIds as $id) {
                $this->db->prepare('DELETE FROM pharmacy_orders WHERE pharmacy_id = ?')->execute([$id]);
                PharmacyFixtures::deleteProfile($this->db, $id);
            }
            $this->db->prepare('DELETE FROM medical_documents WHERE id = ?')->execute([$this->documentId]);
        }
        unset($this->service, $this->access, $this->db);
        parent::tearDown();
    }

    public function testAcceptedOrderAddsThePatientToThePharmacyList(): void
    {
        $pharmacyId = $this->track(PharmacyFixtures::pharmacy($this->db));
        $orderId = $this->order($pharmacyId);

        $this->assertFalse($this->visible($pharmacyId), 'Avant validation, le patient n\'est pas dans la liste');

        $this->service->updateStatus($this->pharmacy($pharmacyId), $orderId, 'acceptee');

        $this->assertTrue($this->visible($pharmacyId));
        $this->assertSame(['pharmacy_order'], $this->linkSources($pharmacyId));
    }

    public function testPatientStaysAfterClosureAndCancellation(): void
    {
        $pharmacyId = $this->track(PharmacyFixtures::pharmacy($this->db));
        $closed = $this->order($pharmacyId);
        $pharmacy = $this->pharmacy($pharmacyId);
        $this->service->updateStatus($pharmacy, $closed, 'acceptee');
        $this->service->updateStatus($pharmacy, $closed, 'en_cours');
        $this->service->updateStatus($pharmacy, $closed, 'terminee');
        $this->assertTrue($this->visible($pharmacyId));

        $cancelled = $this->order($pharmacyId);
        $this->service->updateStatus($pharmacy, $cancelled, 'acceptee');
        $this->service->updateStatus($this->patientA(), $cancelled, 'annulee');

        $this->assertTrue($this->visible($pharmacyId));
        $this->assertCount(1, $this->linkSources($pharmacyId), 'Deux commandes acceptées : un seul lien');
    }

    public function testOrderCancelledBeforeAcceptanceCreatesNoLink(): void
    {
        $pharmacyId = $this->track(PharmacyFixtures::pharmacy($this->db));
        $orderId = $this->order($pharmacyId);

        $this->service->updateStatus($this->patientA(), $orderId, 'annulee');

        $this->assertFalse($this->visible($pharmacyId));
        $this->assertSame([], $this->linkSources($pharmacyId));
    }

    public function testRefusedOrderCreatesNoLink(): void
    {
        $pharmacyId = $this->track(PharmacyFixtures::pharmacy($this->db));
        $orderId = $this->order($pharmacyId);

        $this->service->updateStatus($this->pharmacy($pharmacyId), $orderId, 'refusee', ['rejection_reason' => 'Rupture']);

        $this->assertFalse($this->visible($pharmacyId));
    }

    public function testPatientFileListsOnlyOwnOrdersNewestFirstWithPagination(): void
    {
        $pharmacyId = $this->track(PharmacyFixtures::pharmacy($this->db));
        $otherId = $this->track(PharmacyFixtures::pharmacy($this->db));
        $first = $this->order($pharmacyId);
        $second = $this->order($pharmacyId);
        $this->order($otherId);
        $this->db->prepare('UPDATE pharmacy_orders SET created_at = DATE_SUB(NOW(), INTERVAL 1 DAY) WHERE id = ?')
            ->execute([$first]);

        $page1 = $this->service->listForPatientFile($this->pharmacy($pharmacyId), TestFixtures::PATIENT_A, 1, 1);
        $page2 = $this->service->listForPatientFile($this->pharmacy($pharmacyId), TestFixtures::PATIENT_A, 2, 1);

        $this->assertSame(2, $page1['pagination']['total'], 'La commande d\'une autre pharmacie reste invisible');
        $this->assertSame(2, $page1['pagination']['pages']);
        $this->assertSame($second, $page1['data'][0]['id']);
        $this->assertSame($first, $page2['data'][0]['id']);
    }

    public function testPatientFileIsEmptyForAnUnrelatedProfessional(): void
    {
        $pharmacyId = $this->track(PharmacyFixtures::pharmacy($this->db));
        $strangerId = $this->track(PharmacyFixtures::pharmacy($this->db));
        $this->order($pharmacyId);

        $result = $this->service->listForPatientFile($this->pharmacy($strangerId), TestFixtures::PATIENT_A);

        $this->assertSame([], $result['data']);
        $this->assertSame(0, $result['pagination']['total']);
    }

    public function testOrderIsBlockedWhenThePharmacyPausedSinceTheListWasShown(): void
    {
        $pharmacyId = $this->track(PharmacyFixtures::pharmacy($this->db));
        $this->db->prepare('UPDATE profiles SET pharmacy_orders_paused = 1 WHERE id = ?')->execute([$pharmacyId]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('n\'accepte plus de commandes');
        $this->order($pharmacyId);
    }

    public function testSundayOrderIsBlockedForAPharmacyClosedOnSunday(): void
    {
        $pharmacyId = $this->track(PharmacyFixtures::pharmacy($this->db));
        $this->db->prepare("UPDATE profiles SET pharmacy_click_collect_days_json = '[1,2,3,4,5,6]' WHERE id = ?")
            ->execute([$pharmacyId]);
        $sunday =(new DateTimeImmutable('next sunday', new DateTimeZone('Europe/Paris')))->format('Y-m-d');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('pas disponible à cette date');
        $this->order($pharmacyId, $sunday);
    }

    public function testProfessionalWhoIsNotAPharmacyCannotReceiveOrders(): void
    {
        $pharmacyId = $this->track(PharmacyFixtures::pharmacy($this->db));
        $this->db->prepare('UPDATE profiles SET emploi = ? WHERE id = ?')->execute(['Kinésithérapeute', $pharmacyId]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Pharmacie introuvable');
        $this->order($pharmacyId);
    }

    private function order(string $pharmacyId, ?string $date = null): string
    {
        $result = $this->service->create($this->patientA(), [
            'patient_id' => TestFixtures::PATIENT_A,
            'pharmacy_id' => $pharmacyId,
            'fulfillment_mode' => 'click_collect',
            'desired_fulfillment_date' => $date ?? $this->nextWeekday(),
            'prescription_document_ids' => [$this->documentId],
        ]);

        return (string) $result['order']['id'];
    }

    private function nextWeekday(): string
    {
        $day = new DateTimeImmutable('tomorrow', new DateTimeZone('Europe/Paris'));
        while ((int) $day->format('N') === 7) {
            $day = $day->modify('+1 day');
        }

        return $day->format('Y-m-d');
    }

    private function visible(string $pharmacyId): bool
    {
        return $this->access->isPatientVisibleInStaffList($pharmacyId, 'pro', TestFixtures::PATIENT_A);
    }

    /** @return list<string> */
    private function linkSources(string $pharmacyId): array
    {
        $stmt = $this->db->prepare('SELECT source FROM patient_professional_access WHERE patient_id = ? AND professional_id = ?');
        $stmt->execute([TestFixtures::PATIENT_A, $pharmacyId]);

        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    }

    /** @return array{user_id: string, role: string} */
    private function patientA(): array
    {
        return ['user_id' => TestFixtures::PATIENT_A, 'role' => 'patient'];
    }

    /** @return array{user_id: string, role: string} */
    private function pharmacy(string $id): array
    {
        return ['user_id' => $id, 'role' => 'pro'];
    }

    private function track(string $id): string
    {
        $this->profileIds[] = $id;

        return $id;
    }
}
