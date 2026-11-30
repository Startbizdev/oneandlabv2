<?php

declare(strict_types=1);

/**
 * Pagination liste admin par cartes (lots multisoins regroupés côté serveur).
 */
final class AppointmentListCards
{
    /** Les passages d'une série infirmier sont des visites distinctes : une carte par passage, jamais un lot. */
    public static function cardKeyExpr(string $alias = 'a'): string
    {
        return "CASE
            WHEN {$alias}.creation_batch_id IS NOT NULL AND {$alias}.creation_batch_id != ''
                 AND {$alias}.type IN ('nursing', 'blood_test')
                 AND ({$alias}.passage_source IS NULL OR {$alias}.passage_source <> 'nurse_passage')
            THEN CONCAT({$alias}.type, ':', {$alias}.creation_batch_id)
            ELSE CONCAT('single:', {$alias}.id)
        END";
    }

    public static function cardKeyFromAppointment(array $apt): string
    {
        $bid = $apt['creation_batch_id'] ?? null;
        $type = (string) ($apt['type'] ?? '');
        if (
            is_string($bid) && $bid !== ''
            && in_array($type, ['nursing', 'blood_test'], true)
            && ($apt['passage_source'] ?? null) !== 'nurse_passage'
        ) {
            return $type . ':' . $bid;
        }

        return 'single:' . (string) ($apt['id'] ?? '');
    }

    /**
     * @param list<mixed> $params
     * @return array{keys: list<string>, total_cards: int, has_more: bool}
     */
    public static function paginateCardKeys(
        PDO $db,
        string $listSql,
        array $params,
        int $page,
        int $limit,
        bool $skipCount
    ): array {
        $cardExpr = self::cardKeyExpr('a');
        $fromWhere = preg_replace('/^\s*SELECT[\s\S]*?\bFROM\b/i', 'FROM', $listSql, 1);
        if (!is_string($fromWhere) || $fromWhere === '' || preg_match('/^\s*SELECT\b/i', $fromWhere)) {
            throw new RuntimeException('SQL liste RDV invalide pour pagination cartes');
        }

        // Parcours par l'index created_at (du plus récent au plus ancien) : on s'arrête dès que la page est
        // pleine, au lieu de regrouper toute la table à chaque chargement. Même ordre que
        // « GROUP BY carte ORDER BY MAX(created_at) DESC, carte DESC » : la 1re ligne vue d'une carte est son max.
        $offset = max(0, ($page - 1) * $limit);
        $needed = $offset + $limit + 1; // +1 : savoir s'il reste une page
        $chunk = max(200, $needed * 4);
        $firstSeen = [];
        $scanned = 0;
        while (true) {
            $scanSql = "SELECT {$cardExpr} AS card_key, a.created_at AS sort_created_at {$fromWhere}"
                . ' ORDER BY a.created_at DESC, a.id DESC LIMIT ' . (int) $chunk . ' OFFSET ' . (int) $scanned;
            $scanStmt = $db->prepare($scanSql);
            $scanStmt->execute($params);
            $batch = $scanStmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($batch as $row) {
                $key = (string) $row['card_key'];
                if (!isset($firstSeen[$key])) {
                    $firstSeen[$key] = (string) $row['sort_created_at'];
                }
            }
            $scanned += count($batch);
            if (count($batch) < $chunk) {
                break; // plus aucun RDV
            }
            if (count($firstSeen) >= $needed) {
                // Assez de cartes, sauf si la dernière ligne lue partage encore la date de la carte frontière.
                $dates = array_values($firstSeen);
                rsort($dates);
                $lastScanned = (string) $batch[count($batch) - 1]['sort_created_at'];
                if (strcmp($lastScanned, $dates[$needed - 1]) < 0) {
                    break;
                }
            }
            $chunk *= 2;
        }
        $ordered = array_map('strval', array_keys($firstSeen));
        usort($ordered, static function (string $a, string $b) use ($firstSeen): int {
            return strcmp($firstSeen[$b], $firstSeen[$a]) ?: strcmp($b, $a);
        });
        $keys = array_slice($ordered, $offset, $limit);

        $totalCards = 0;
        if (!$skipCount) {
            $countStmt = $db->prepare("SELECT COUNT(DISTINCT {$cardExpr}) AS total_cards {$fromWhere}");
            $countStmt->execute($params);
            $totalCards = (int) ($countStmt->fetch(PDO::FETCH_ASSOC)['total_cards'] ?? 0);
        }

        $hasMore = count($ordered) > $offset + count($keys);
        if (!$skipCount && $totalCards > 0) {
            $hasMore = ($offset + count($keys)) < $totalCards;
        }

        return [
            'keys' => $keys,
            'total_cards' => $totalCards,
            'has_more' => $hasMore,
        ];
    }

    /**
     * @param list<string> $cardKeys
     * @param list<mixed> $params
     */
    public static function appendCardKeysFilter(string $listSql, array $cardKeys, array &$params): string
    {
        if ($cardKeys === []) {
            return $listSql . ' AND 1=0';
        }

        $singleIds = [];
        $nursingBatches = [];
        $bloodBatches = [];

        foreach ($cardKeys as $key) {
            if (str_starts_with($key, 'single:')) {
                $singleIds[] = substr($key, 7);
            } elseif (str_starts_with($key, 'nursing:')) {
                $nursingBatches[] = substr($key, 8);
            } elseif (str_starts_with($key, 'blood_test:')) {
                $bloodBatches[] = substr($key, 11);
            }
        }

        $parts = [];
        if ($singleIds !== []) {
            $ph = implode(',', array_fill(0, count($singleIds), '?'));
            $parts[] = "a.id IN ($ph)";
            foreach ($singleIds as $id) {
                $params[] = $id;
            }
        }
        if ($nursingBatches !== []) {
            $ph = implode(',', array_fill(0, count($nursingBatches), '?'));
            $parts[] = "(a.type = 'nursing' AND a.creation_batch_id IN ($ph)"
                . " AND (a.passage_source IS NULL OR a.passage_source <> 'nurse_passage'))";
            foreach ($nursingBatches as $bid) {
                $params[] = $bid;
            }
        }
        if ($bloodBatches !== []) {
            $ph = implode(',', array_fill(0, count($bloodBatches), '?'));
            $parts[] = "(a.type = 'blood_test' AND a.creation_batch_id IN ($ph))";
            foreach ($bloodBatches as $bid) {
                $params[] = $bid;
            }
        }

        return $listSql . ' AND (' . implode(' OR ', $parts) . ')';
    }

    /**
     * IDs représentatifs (1 par carte) — premier créneau pour les lots.
     *
     * @param list<string> $cardKeys
     * @param list<mixed> $params
     * @return list<array{id: string, card_key: string}>
     */
    public static function fetchRepresentativeIdRows(
        PDO $db,
        string $listSql,
        array $cardKeys,
        array $params
    ): array {
        if ($cardKeys === []) {
            return [];
        }

        $cardExpr = self::cardKeyExpr('a');
        // Classement limité aux RDV des cartes de la page (index id / creation_batch_id), pas à toute la table.
        $restrictedSql = self::appendCardKeysFilter($listSql, $cardKeys, $params);
        $fromWhere = preg_replace('/^\s*SELECT[\s\S]*?\bFROM\b/i', 'FROM', $restrictedSql, 1);
        if (!is_string($fromWhere) || $fromWhere === '' || preg_match('/^\s*SELECT\b/i', $fromWhere)) {
            throw new RuntimeException('SQL liste RDV invalide pour IDs représentatifs');
        }

        $keyPlaceholders = implode(',', array_fill(0, count($cardKeys), '?'));
        $rankedSql = "
            SELECT id, card_key FROM (
                SELECT
                    a.id,
                    {$cardExpr} AS card_key,
                    ROW_NUMBER() OVER (
                        PARTITION BY {$cardExpr}
                        ORDER BY COALESCE(a.scheduled_at, a.created_at) ASC, a.id ASC
                    ) AS rn
                {$fromWhere}
            ) ranked
            WHERE rn = 1 AND card_key IN ({$keyPlaceholders})
        ";

        $execParams = array_merge($params, $cardKeys);
        $stmt = $db->prepare($rankedSql);
        $stmt->execute($execParams);

        return array_map(
            static fn(array $row): array => [
                'id' => (string) ($row['id'] ?? ''),
                'card_key' => (string) ($row['card_key'] ?? ''),
            ],
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    /**
     * @param list<string> $excludeIds
     * @param list<mixed> $params
     */
    public static function appendExcludeIdsFilter(string $listSql, array $excludeIds, array &$params): string
    {
        if ($excludeIds === []) {
            return $listSql;
        }
        $ph = implode(',', array_fill(0, count($excludeIds), '?'));
        foreach ($excludeIds as $id) {
            $params[] = $id;
        }

        return $listSql . " AND a.id NOT IN ($ph)";
    }

    /**
     * Frère de lot : champs planifiés + copie des données déchiffrées du représentant.
     *
     * @param array<string, mixed> $representative
     * @param array<string, mixed> $rawRow
     * @return array<string, mixed>
     */
    public static function siblingStubFromRepresentative(array $representative, array $rawRow): array
    {
        $stub = [
            'id' => $rawRow['id'] ?? null,
            'type' => $rawRow['type'] ?? null,
            'status' => $rawRow['status'] ?? null,
            'scheduled_at' => $rawRow['scheduled_at'] ?? null,
            'created_at' => $rawRow['created_at'] ?? null,
            'creation_batch_id' => $rawRow['creation_batch_id'] ?? null,
            'patient_id' => $rawRow['patient_id'] ?? $representative['patient_id'] ?? null,
            'category_id' => $rawRow['category_id'] ?? null,
            'category_name' => $rawRow['category_name'] ?? null,
            'category_type' => $rawRow['category_type'] ?? null,
            'category_icon' => $rawRow['category_icon'] ?? null,
            'category_image_url' => $rawRow['category_image_url'] ?? null,
            'assigned_nurse_id' => $rawRow['assigned_nurse_id'] ?? $representative['assigned_nurse_id'] ?? null,
            'assigned_lab_id' => $rawRow['assigned_lab_id'] ?? $representative['assigned_lab_id'] ?? null,
            'assigned_to' => $rawRow['assigned_to'] ?? $representative['assigned_to'] ?? null,
            'is_urgent' => $rawRow['is_urgent'] ?? $representative['is_urgent'] ?? null,
            'urgency_level' => $rawRow['urgency_level'] ?? $representative['urgency_level'] ?? null,
        ];

        foreach ([
            'address', 'form_data', 'relative',
            'assigned_lab_display_name', 'assigned_nurse_display_name', 'assigned_to_display_name',
            'assigned_lab_profile_image_url', 'assigned_nurse_profile_image_url', 'assigned_to_profile_image_url',
            'beneficiary_profile_image_url', 'assigned_lab_gender', 'assigned_nurse_gender', 'assigned_to_gender',
            'beneficiary_gender',
            'assigned_lab_average_rating', 'assigned_lab_reviews_count',
            'assigned_nurse_average_rating', 'assigned_nurse_reviews_count',
            'assigned_to_average_rating', 'assigned_to_reviews_count',
        ] as $copyKey) {
            if (array_key_exists($copyKey, $representative)) {
                $stub[$copyKey] = $representative[$copyKey];
            }
        }

        return $stub;
    }

    /**
     * @param list<array<string, mixed>> $decryptedRepresentatives
     * @param list<array<string, mixed>> $rawSiblings
     * @return list<array<string, mixed>>
     */
    public static function mergeRepresentativesWithSiblings(
        array $decryptedRepresentatives,
        array $rawSiblings
    ): array {
        if ($rawSiblings === []) {
            return $decryptedRepresentatives;
        }

        $repByKey = [];
        foreach ($decryptedRepresentatives as $apt) {
            $repByKey[self::cardKeyFromAppointment($apt)] = $apt;
        }

        $merged = $decryptedRepresentatives;
        foreach ($rawSiblings as $raw) {
            $key = self::cardKeyFromAppointment($raw);
            $rep = $repByKey[$key] ?? null;
            if (!is_array($rep)) {
                continue;
            }
            $merged[] = self::siblingStubFromRepresentative($rep, $raw);
        }

        return $merged;
    }

    /**
     * @param list<array<string, mixed>> $appointments
     * @param list<string> $orderedCardKeys
     * @return list<array<string, mixed>>
     */
    public static function groupIntoRows(array $appointments, array $orderedCardKeys): array
    {
        $byKey = [];
        foreach ($appointments as $apt) {
            $key = self::cardKeyFromAppointment($apt);
            if (!isset($byKey[$key])) {
                $byKey[$key] = [];
            }
            $byKey[$key][] = $apt;
        }

        $rows = [];
        foreach ($orderedCardKeys as $key) {
            $group = $byKey[$key] ?? [];
            if ($group === []) {
                continue;
            }
            usort($group, static function (array $a, array $b): int {
                $ax = strtotime((string) ($a['scheduled_at'] ?? $a['created_at'] ?? '')) ?: 0;
                $bx = strtotime((string) ($b['scheduled_at'] ?? $b['created_at'] ?? '')) ?: 0;
                return $ax <=> $bx;
            });
            if (count($group) <= 1 && str_starts_with($key, 'single:')) {
                $rows[] = [
                    'kind' => 'single',
                    'appointment' => $group[0],
                ];
            } else {
                $rows[] = [
                    'kind' => 'batch',
                    'key' => $key,
                    'appointments' => $group,
                ];
            }
        }

        return $rows;
    }
}
