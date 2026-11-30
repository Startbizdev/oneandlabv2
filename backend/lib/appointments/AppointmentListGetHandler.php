<?php

declare(strict_types=1);

require_once __DIR__ . '/../nurse-collaboration/NurseCollaboration.php';
require_once __DIR__ . '/AppointmentListSearchScan.php';

final class AppointmentListGetHandler
{
    /**
     * @param array<string, mixed> $user
     */
    public static function handle(
        PDO $db,
        Appointment $appointmentModel,
        AppointmentListEnricher $listEnricher,
        array $user,
    ): void {
        @ini_set('memory_limit', '512M');

        AppointmentApiLogging::logAppointment('=== DEBUT GET /appointments ===');

        $listQuery = AppointmentListQuery::fromGlobals();
        $status = $listQuery->status;
        $type = $listQuery->type;
        $page = $listQuery->page;
        $limit = $listQuery->limit;
        $calendarView = $listQuery->calendarView;
        $listScope = $listQuery->listScope;
        $lightListPayload = $listQuery->lightListPayload;
        $offset = $listQuery->offset;
        $patientPeriod = $listQuery->patientPeriod;
        $dateFrom = $listQuery->dateFrom;
        $dateTo = $listQuery->dateTo;

        AppointmentApiLogging::logAppointment('Paramètres GET', [
            'status' => $status,
            'type' => $type,
            'page' => $page,
            'limit' => $limit,
            'offset' => $offset,
            'GET_array' => $_GET,
        ]);

        $schemaFlags = AppointmentListQueryBuilder::schemaFlags($db);
        $useRelativeJoin = $schemaFlags['useRelativeJoin'];
        $hasMergedColumn = $schemaFlags['hasMergedColumn'];

        $listSqlBuilder = new AppointmentListQueryBuilder(
            $db,
            $listQuery,
            $user,
            $useRelativeJoin,
            $hasMergedColumn
        );
        $listSql = $listSqlBuilder->build();
        $sql = $listSql->selectSql;
        $params = $listSql->params;
        $userId = $listSql->effectiveUserId;

        if ($user && ($user['role'] ?? '') === 'super_admin' && !empty($_GET['user_id']) && $listSql->effectiveRole !== ($user['role'] ?? '')) {
            AppointmentApiLogging::logAppointment('Super admin: RDV pour user_id', ['user_id' => $userId, 'role' => $listSql->effectiveRole]);
        }
        if ($user && ($user['role'] ?? '') === 'nurse') {
            $nurseTab = isset($_GET['nurse_tab']) ? trim((string) $_GET['nurse_tab']) : '';
            $nurseSegment = isset($_GET['nurse_segment']) ? trim((string) $_GET['nurse_segment']) : '';
            AppointmentApiLogging::logAppointment('Filtrage pour infirmier', ['user_id' => $userId, 'status' => $status, 'nurse_tab' => $nurseTab, 'nurse_segment' => $nurseSegment]);
        }

        $view = isset($_GET['view']) ? trim((string) $_GET['view']) : '';
        $search = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
        $skipCount = !empty($_GET['skip_count'])
            && in_array(strtolower(trim((string) $_GET['skip_count'])), ['1', 'true', 'yes'], true);

        if ($view === 'cards') {
            require_once __DIR__ . '/../AppointmentListCards.php';
            require_once __DIR__ . '/../AppointmentListPayload.php';

            if ($search !== '') {
                [$sql, $params] = self::withPersonSearch($db, $sql, $params, $search);
            }

            $cardLimit = min(max($limit, 1), 48);
            $cardPage = max(1, $page);

            try {
                $cardMeta = AppointmentListCards::paginateCardKeys(
                    $db,
                    $sql,
                    $params,
                    $cardPage,
                    $cardLimit,
                    $skipCount
                );
            } catch (Throwable $e) {
                AppointmentApiLogging::logAppointmentError('pagination cartes RDV', ['error' => $e->getMessage()]);
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Erreur pagination cartes']);
                exit;
            }

            $fetchParams = $params;
            $repIdRows = AppointmentListCards::fetchRepresentativeIdRows(
                $db,
                $sql,
                $cardMeta['keys'],
                $fetchParams
            );
            $representativeIds = array_values(array_filter(array_map(
                static fn (array $row): string => (string) ($row['id'] ?? ''),
                $repIdRows
            )));

            if ($representativeIds === []) {
                echo json_encode([
                    'success' => true,
                    'data' => ['rows' => []],
                    'pagination' => [
                        'page' => $cardPage,
                        'limit' => $cardLimit,
                        'total_cards' => $cardMeta['total_cards'],
                        'has_more' => $cardMeta['has_more'],
                    ],
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $repPlaceholders = implode(',', array_fill(0, count($representativeIds), '?'));
            $fetchSql = $sql . " AND a.id IN ($repPlaceholders)";
            $fetchParams = array_merge($fetchParams, $representativeIds);
            $fetchSql .= ' ORDER BY a.created_at DESC, a.scheduled_at DESC';

            $fetchStmt = $db->prepare($fetchSql);
            $fetchStmt->execute($fetchParams);
            $appointments = $fetchStmt->fetchAll(PDO::FETCH_ASSOC);

            if ($user) {
                $decrypted = AppointmentListPayload::decryptRowsForList(
                    $appointmentModel,
                    $appointments,
                    $user['user_id'],
                    $user['role']
                );
                $decrypted = AppointmentListPayload::enrichForListCards(
                    $db,
                    $appointmentModel,
                    $decrypted,
                    $hasMergedColumn
                );
                $appointmentModel->enrichListAssigneeReviewStats($decrypted);
                if (($user['role'] ?? '') === 'nurse') {
                    $decrypted = NurseCollaboration::withCoNurses($db, $decrypted, (string) $user['user_id']);
                }
                $rows = AppointmentListCards::groupIntoRows($decrypted, $cardMeta['keys']);
            } else {
                $rows = [];
            }

            $totalCards = $cardMeta['total_cards'];
            if ($skipCount && $totalCards === 0) {
                $totalCards = ($cardPage - 1) * $cardLimit + count($rows);
                if ($cardMeta['has_more']) {
                    $totalCards = max($totalCards, $cardPage * $cardLimit + 1);
                }
            }

            AppointmentApiLogging::logAppointment('=== FIN GET /appointments view=cards ===', [
                'page' => $cardPage,
                'limit' => $cardLimit,
                'rows' => count($rows),
                'appointments_fetched' => count($appointments),
                'representatives_fetched' => count($representativeIds),
                'has_more' => $cardMeta['has_more'],
            ]);

            echo json_encode([
                'success' => true,
                'data' => [
                    'rows' => $rows,
                ],
                'pagination' => [
                    'page' => $cardPage,
                    'limit' => $cardLimit,
                    'total_cards' => $totalCards,
                    'has_more' => $cardMeta['has_more'],
                ],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $countSql = $listSql->countSql;
        AppointmentApiLogging::logAppointment('Construction de la requête COUNT');
        AppointmentApiLogging::logAppointment('SQL avant COUNT', ['sql' => $sql, 'params' => $params]);
        AppointmentApiLogging::logAppointment('Requête COUNT construite', ['countSql' => $countSql]);

        $total = 0;
        if (!$skipCount && $search === '') {
            try {
                AppointmentApiLogging::logAppointment('Exécution de la requête COUNT');
                $countStmt = $db->prepare($countSql);
                $countStmt->execute($params);
                $countResult = $countStmt->fetch();
                $total = $countResult ? (int) $countResult['total'] : 0;
                AppointmentApiLogging::logAppointment('Requête COUNT réussie', ['total' => $total]);
            } catch (PDOException $e) {
                // En cas d'erreur, logger et utiliser 0 comme valeur par défaut
                AppointmentApiLogging::logAppointment('ERREUR lors du comptage des rendez-vous', [
                    'error' => $e->getMessage(),
                    'code' => $e->getCode(),
                    'countSql' => $countSql,
                    'params' => $params,
                ]);
                $total = 0;
            }
        }

        [$orderBy, $orderParams] = $listSqlBuilder->buildOrderByClause();
        $params = array_merge($params, $orderParams);

        if ($search !== '') {
            self::respondSearch($db, $appointmentModel, $listEnricher, $user, $userId, $sql . $orderBy, $params, $search, [
                'page' => $page,
                'limit' => $limit,
                'cursor' => isset($_GET['cursor']) ? (int) $_GET['cursor'] : $offset,
                'light' => $lightListPayload,
                'merged' => $hasMergedColumn,
            ]);
            return;
        }

        // Deux temps : les IDs de la page via l'index de tri (sans jointures si le filtre n'en a pas besoin),
        // puis les lignes complètes de ces seuls IDs. Avant, MySQL joignait et triait toute la table à chaque page.
        $whereParams = array_slice($params, 0, count($params) - count($orderParams));
        $wherePos = strpos($sql, ' WHERE 1=1');
        if ($wherePos !== false) {
            $whereSql = substr($sql, $wherePos);
            $idFrom = preg_match('/\b(?:pr|cc)\./', $whereSql . $orderBy)
                ? (string) preg_replace('/^\s*SELECT[\s\S]*?\bFROM\b/i', 'FROM', substr($sql, 0, $wherePos), 1)
                : 'FROM appointments a';
            $idStmt = $db->prepare('SELECT a.id ' . $idFrom . $whereSql . $orderBy
                . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset);
            $idStmt->execute($params);
            $pageIds = array_map('strval', $idStmt->fetchAll(PDO::FETCH_COLUMN));
            if ($pageIds === []) {
                $sql .= ' AND 1=0';
                $params = $whereParams;
            } else {
                $sql .= ' AND a.id IN (' . implode(',', array_fill(0, count($pageIds), '?')) . ')' . $orderBy;
                $params = array_merge($whereParams, $pageIds, $orderParams);
            }
        } else {
            $sql .= $orderBy . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        }

        AppointmentApiLogging::logAppointment('Exécution de la requête principale', ['sql' => $sql, 'params' => $params]);

        try {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $appointments = $stmt->fetchAll();
            AppointmentApiLogging::logAppointment('Requête principale réussie', [
                'count' => count($appointments),
                'user_role' => $user['role'] ?? null,
                'status_filter' => $status,
            ]);

            // Log détaillé pour les infirmiers
            if ($user && $user['role'] === 'nurse') {
                $pendingCount = 0;
                $assignedCount = 0;
                $inZoneCount = 0;
                foreach ($appointments as $apt) {
                    if ($apt['status'] === 'pending') {
                        $pendingCount++;
                        if (empty($apt['assigned_nurse_id'])) {
                            $inZoneCount++;
                        } else {
                            $assignedCount++;
                        }
                    }
                }
                AppointmentApiLogging::logAppointment('Détails rendez-vous infirmier', [
                    'total' => count($appointments),
                    'pending' => $pendingCount,
                    'pending_assigned' => $assignedCount,
                    'pending_in_zone' => $inZoneCount,
                    'appointment_ids' => array_column($appointments, 'id'),
                ]);
            }
        } catch (PDOException $e) {
            $errorMessage = $e->getMessage();

            AppointmentApiLogging::logAppointment('ERREUR FATALE lors de la récupération des rendez-vous', [
                'error' => $errorMessage,
                'code' => $e->getCode(),
                'sql' => $sql,
                'params' => $params,
                'trace' => $e->getTraceAsString(),
            ]);
            AppointmentApiLogging::logAppointmentError('PDO liste RDV', [
                'error' => $errorMessage,
                'role' => $user['role'] ?? null,
                'limit' => $limit,
                'page' => $page,
            ]);

            ApiServerError::respond('liste RDV user=' . ($user['user_id'] ?? 'inconnu'), $e, 'Erreur lors de la récupération des rendez-vous. Réessayez plus tard.');
            exit;
        }

        $decryptedAppointments = [];
        if ($user) {
            $decryptedAppointments = $listEnricher->enrich(
                $db,
                $appointmentModel,
                $appointments,
                $user,
                $userId,
                $lightListPayload,
                $hasMergedColumn
            );
        } else {
            foreach ($appointments as $appointment) {
                $decryptedAppointments[] = [
                    'id' => $appointment['id'],
                    'type' => $appointment['type'],
                    'status' => $appointment['status'],
                    'scheduled_at' => $appointment['scheduled_at'],
                ];
            }
        }

        $returnedCount = count($decryptedAppointments);
        // COUNT SQL incohérent (total=0 alors qu’il y a des lignes) : borne minimale pour l’UI.
        $countIncoherent = ($total === 0 && $returnedCount > 0);
        if ($countIncoherent) {
            $total = ($page - 1) * $limit + $returnedCount;
        }
        $hasMore = false;
        if ($limit > 0 && $returnedCount >= $limit) {
            if ($countIncoherent) {
                // Page pleine alors que le comptage global était à 0 : il peut exister d’autres pages.
                $hasMore = true;
            } else {
                $hasMore = ((($page - 1) * $limit + $returnedCount) < $total);
            }
        }

        AppointmentApiLogging::logAppointment('=== FIN GET /appointments - SUCCES ===', [
            'total' => $total,
            'returned' => $returnedCount,
            'has_more' => $hasMore,
        ]);

        $pages = $limit > 0 ? (int) ceil($total / $limit) : 0;
        $payload = [
            'success' => true,
            'data' => $decryptedAppointments,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => (int) $total,
                'pages' => $pages,
                'has_more' => $hasMore,
            ],
        ];
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            AppointmentApiLogging::logAppointmentError('json_encode liste RDV échoué', [
                'error' => json_last_error_msg(),
                'returned' => $returnedCount,
                'role' => $user['role'] ?? null,
                'memory_peak_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
            ]);
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Réponse trop volumineuse. Réessayez avec une pagination plus petite.',
                'code' => 'PAYLOAD_TOO_LARGE',
            ]);
            exit;
        }
        echo $json;
    }

    /**
     * Recherche (`q`) : parcours de la liste triée côté serveur, les champs patient étant chiffrés.
     * `pagination.next_cursor` reprend la recherche ; `page` est ignoré.
     *
     * @param array<string, mixed> $user
     * @param array<int|string, mixed> $params
     * @param array{page: int, limit: int, cursor: int, light: bool, merged: bool} $options
     */
    private static function respondSearch(
        PDO $db,
        Appointment $appointmentModel,
        AppointmentListEnricher $listEnricher,
        array $user,
        string $userId,
        string $orderedSql,
        array $params,
        string $search,
        array $options,
    ): void {
        $scan = AppointmentListSearchScan::run(
            static function (int $from, int $count) use ($db, $appointmentModel, $listEnricher, $user, $userId, $orderedSql, $params, $options): array {
                $stmt = $db->prepare($orderedSql . ' LIMIT ' . $count . ' OFFSET ' . $from);
                $stmt->execute($params);

                return $listEnricher->enrich(
                    $db,
                    $appointmentModel,
                    $stmt->fetchAll(),
                    $user,
                    $userId,
                    $options['light'],
                    $options['merged']
                );
            },
            self::searchMatcher($search),
            $options['limit'],
            $options['cursor']
        );

        echo json_encode([
            'success' => true,
            'data' => $scan['items'],
            'pagination' => [
                'page' => $options['page'],
                'limit' => $options['limit'],
                'total' => count($scan['items']),
                'pages' => 1,
                'has_more' => $scan['has_more'],
                'next_cursor' => $scan['next_cursor'],
            ],
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Recherche par nom / téléphone via l'index des personnes (noms chiffrés en base) :
     * RDV dont le patient ou le proche correspond, sur toute la liste (pas seulement la page affichée).
     *
     * @param list<mixed> $params
     * @return array{0: string, 1: list<mixed>}
     */
    public static function withPersonSearch(PDO $db, string $sql, array $params, string $search): array
    {
        require_once __DIR__ . '/../search/PersonSearchIndex.php';
        if (!PersonSearchIndex::available($db)) {
            return [$sql, $params];
        }
        $found = (new PersonSearchIndex($db))->find($search);
        if (!$found['searchable']) {
            return [$sql, $params];
        }
        $clauses = [];
        if ($found['profile_ids'] !== []) {
            $clauses[] = 'a.patient_id IN (' . implode(',', array_fill(0, count($found['profile_ids']), '?')) . ')';
            $params = array_merge($params, $found['profile_ids']);
        }
        if ($found['relative_ids'] !== []) {
            $clauses[] = 'a.relative_id IN (' . implode(',', array_fill(0, count($found['relative_ids']), '?')) . ')';
            $params = array_merge($params, $found['relative_ids']);
        }

        return [$sql . ' AND ' . ($clauses === [] ? '1 = 0' : '(' . implode(' OR ', $clauses) . ')'), $params];
    }

    /**
     * Nom, téléphone, soin ou adresse contenant la recherche (insensible à la casse).
     *
     * @return callable(array<string, mixed>): bool
     */
    public static function searchMatcher(string $search): callable
    {
        $needle = mb_strtolower(trim($search));

        return static function (array $appointment) use ($needle): bool {
            $form = is_array($appointment['form_data'] ?? null) ? $appointment['form_data'] : [];
            $formAddress = is_array($form['address'] ?? null) ? (string) ($form['address']['label'] ?? '') : '';
            $haystack = mb_strtolower(implode(' ', [
                (string) ($form['first_name'] ?? ''),
                (string) ($form['last_name'] ?? ''),
                (string) ($form['phone'] ?? ''),
                (string) ($appointment['category_name'] ?? ''),
                is_string($appointment['address'] ?? null) ? $appointment['address'] : '',
                $formAddress,
            ]));

            return str_contains($haystack, $needle);
        };
    }
}
