<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../fixtures/TestFixtures.php';
require_once __DIR__ . '/../TestDatabase.php';
require_once __DIR__ . '/../../lib/AppointmentListCards.php';

/**
 * Pagination par cartes (parcours de l'index created_at) : même résultat que l'ancien
 * « GROUP BY carte ORDER BY MAX(created_at) DESC, carte DESC », lots multisoins et dates égales compris.
 */
final class AppointmentListCardsPaginationTest extends TestCase
{
    private PDO $db;
    /** @var list<string> */
    private array $ids = [];
    private string $tag = '';
    private string $creatorId = '';

    protected function setUp(): void
    {
        if (!TestDatabase::isConfigured()) {
            $this->markTestSkipped('TEST_DATABASE_DSN non défini');
        }
        $this->db = TestDatabase::pdo();
        $this->tag = 'cards-' . bin2hex(random_bytes(4));
        $this->creatorId = TestFixtures::insertProfile($this->db, 'nurse');
        $base = new DateTimeImmutable('2031-03-01 10:00:00');
        // 9 RDV seuls, 3 lots de 3 RDV (créés à la même seconde), plusieurs dates identiques.
        for ($i = 0; $i < 9; $i++) {
            $this->insert(null, $base->modify('-' . intdiv($i, 2) . ' hour'));
        }
        for ($b = 0; $b < 3; $b++) {
            $batch = $this->tag . '-b' . $b;
            for ($k = 0; $k < 3; $k++) {
                $this->insert($batch, $base->modify('-' . $b . ' hour'));
            }
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->db) && $this->ids !== []) {
            $ph = implode(',', array_fill(0, count($this->ids), '?'));
            $this->db->prepare("DELETE FROM appointments WHERE id IN ($ph)")->execute($this->ids);
        }
        if (isset($this->db) && $this->creatorId !== '') {
            $this->db->prepare('DELETE FROM profiles WHERE id = ?')->execute([$this->creatorId]);
        }
        parent::tearDown();
    }

    public function testSameCardsAndOrderAsGroupByOnEveryPage(): void
    {
        $sql = 'SELECT a.* FROM appointments a WHERE 1=1 AND a.created_by = ?';
        $params = [$this->creatorId];
        $expr = AppointmentListCards::cardKeyExpr('a');
        $all = $this->db->prepare("SELECT $expr AS k, MAX(a.created_at) AS m FROM appointments a WHERE a.created_by = ? GROUP BY k ORDER BY m DESC, k DESC");
        $all->execute($params);
        $expected = $all->fetchAll(PDO::FETCH_COLUMN);
        $this->assertCount(12, $expected, '9 RDV seuls + 3 lots');

        foreach ([1, 2, 3] as $page) {
            $result = AppointmentListCards::paginateCardKeys($this->db, $sql, $params, $page, 5, false);
            $this->assertSame(array_slice($expected, ($page - 1) * 5, 5), $result['keys'], "page $page");
            $this->assertSame(12, $result['total_cards']);
            $this->assertSame($page < 3, $result['has_more'], "has_more page $page");
        }
    }

    public function testRepresentativeIsTheFirstSlotOfEachBatch(): void
    {
        $sql = 'SELECT a.* FROM appointments a WHERE 1=1 AND a.created_by = ?';
        $key = 'nursing:' . $this->tag . '-b0';
        $rows = AppointmentListCards::fetchRepresentativeIdRows($this->db, $sql, [$key], [$this->creatorId]);
        $this->assertCount(1, $rows);
        $this->assertSame($key, $rows[0]['card_key']);
    }

    private function insert(?string $batchId, DateTimeImmutable $createdAt): void
    {
        $id = sprintf('%08x-%04x-4%03x-8%03x-%012x', random_int(0, 0xffffffff), random_int(0, 0xffff), random_int(0, 0xfff), random_int(0, 0xfff), random_int(0, 0xffffffffffff));
        $this->db->prepare(
            'INSERT INTO appointments (
                id, type, status, created_by, created_by_role, form_type, location_lat, location_lng,
                address_encrypted, address_dek, scheduled_at, patient_id, creation_batch_id, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, 48.86, 2.35, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $id, 'nursing', 'confirmed', $this->creatorId, 'nurse', 'nursing', 'fixture-addr', 'fixture-dek',
            '2031-04-01 09:00:00', TestFixtures::PATIENT_A, $batchId, $createdAt->format('Y-m-d H:i:s'),
        ]);
        $this->ids[] = $id;
    }
}
