<?php

declare(strict_types=1);

require_once __DIR__ . '/PatientShareService.php';
require_once __DIR__ . '/../search/PersonSearchIndex.php';

/**
 * Choix du destinataire d'un partage parmi les professionnels inscrits : par nom, prénom et/ou profession.
 * Noms chiffrés en base : recherche par l'index aveugle (PersonSearchIndex). Résultats : signature
 * (« Julie M., infirmière »), profession et ville, jamais de coordonnées.
 */
final class PatientShareRecipientSearch
{
    public const MAX_RESULTS = 20;

    public function __construct(private PDO $db, private PatientShareService $shares)
    {
    }

    /**
     * @return list<array{id: string, label: string, profession: string, profession_label: string, city: ?string}>
     */
    public function search(string $excludeId, string $query, string $profession = ''): array
    {
        $query = trim($query);
        if ($profession !== '' && !isset(PatientShareProfiles::PROFESSIONS[$profession])) {
            $profession = '';
        }
        if (mb_strlen($query) < 2 && $profession === '') {
            return [];
        }
        $roles = self::rolesFor($profession);
        $in = implode(',', array_fill(0, count($roles), '?'));
        $params = [...$roles, $excludeId];
        $sql = "SELECT id, role, emploi, city_plain FROM profiles WHERE role IN ($in) AND id <> ?
                AND (banned_until IS NULL OR banned_until < NOW())";
        if (mb_strlen($query) >= 2) {
            if (!PersonSearchIndex::available($this->db)) {
                return [];
            }
            $ids = (new PersonSearchIndex($this->db))->find($query)['profile_ids'];
            if ($ids === []) {
                return [];
            }
            $sql .= ' AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            array_push($params, ...$ids);
        }
        $sql .= ' ORDER BY last_active_at IS NULL, last_active_at DESC, created_at DESC LIMIT 500';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $key = PatientShareProfiles::professionKeyFor((string) $row['role'], (string) ($row['emploi'] ?? ''));
            if ($profession !== '' && $key !== $profession) {
                continue;
            }
            $out[] = [
                'id' => (string) $row['id'],
                'label' => $this->shares->profiles()->sharerLabel((string) $row['id']),
                'profession' => $key,
                'profession_label' => PatientShareProfiles::PROFESSIONS[$key],
                'city' => trim((string) ($row['city_plain'] ?? '')) ?: null,
            ];
            if (count($out) >= self::MAX_RESULTS) {
                break;
            }
        }

        return $out;
    }

    /** @return list<string> */
    private static function rolesFor(string $profession): array
    {
        return match ($profession) {
            'infirmier', 'ipa' => ['nurse', 'pro'],
            '' => PatientShareService::RECIPIENT_ROLES,
            default => ['pro'],
        };
    }
}
