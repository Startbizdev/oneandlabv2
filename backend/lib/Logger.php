<?php

require_once __DIR__ . '/../config/database.php';

/**
 * Classe de logging HDS pour conformité
 * Enregistre tous les accès aux données sensibles dans access_logs
 */

class Logger
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        if ($db !== null) {
            $this->db = $db;
            return;
        }
        $config = require __DIR__ . '/../config/database.php';
        
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );
        
        // Une seule connexion par requête pour tous les Logger (chaque `new Logger()` en ouvrait une).
        self::$sharedDb ??= new PDO($dsn, $config['username'], $config['password'], $config['options']);
        $this->db = self::$sharedDb;
    }

    private static ?PDO $sharedDb = null;

    /**
     * Traces de déchiffrement d'une requête web, écrites en une seule insertion à la fin de la requête
     * (une ligne d'audit par ressource, comme avant ; seule l'écriture est groupée).
     *
     * @var list<array{0: PDO, 1: list<mixed>}>
     */
    private static array $pendingDecrypts = [];
    private static bool $flushRegistered = false;

    /** Écrit les traces de déchiffrement en attente (appelé automatiquement en fin de requête). */
    public static function flushPendingDecrypts(): void
    {
        $pending = self::$pendingDecrypts;
        self::$pendingDecrypts = [];
        $byConnection = [];
        foreach ($pending as [$db, $row]) {
            $byConnection[spl_object_id($db)]['db'] = $db;
            $byConnection[spl_object_id($db)]['rows'][] = $row;
        }
        foreach ($byConnection as $group) {
            foreach (array_chunk($group['rows'], 250) as $chunk) {
                try {
                    $stmt = $group['db']->prepare('INSERT INTO access_logs
                        (user_id, role, action, resource_type, resource_id, details, ip_address, user_agent, created_at)
                        VALUES ' . implode(',', array_fill(0, count($chunk), '(?, ?, ?, ?, ?, ?, ?, ?, NOW())')));
                    $stmt->execute(array_merge(...$chunk));
                } catch (Throwable $e) {
                    error_log('access_logs flush: ' . $e->getMessage());
                }
            }
        }
    }

    /**
     * Log une action dans access_logs
     */
    private const ALLOWED_ROLES = ['super_admin', 'lab', 'subaccount', 'preleveur', 'nurse', 'pro', 'patient'];

    public function log(
        ?string $userId,
        ?string $role,
        string $action,
        string $resourceType,
        ?string $resourceId = null,
        ?array $details = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): void {
        // user_id doit référencer profiles.id : 'system' ou autre acteur non-profil → NULL
        if ($userId === 'system' || $userId === '' || $userId === null) {
            $userId = null;
        }
        // Sanitize role to match the access_logs ENUM — invalid values (e.g. 'system') become NULL
        if ($role !== null && !in_array($role, self::ALLOWED_ROLES, true)) {
            $role = null;
        }

        $stmt = $this->db->prepare('
            INSERT INTO access_logs
            (user_id, role, action, resource_type, resource_id, details, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ');

        $stmt->execute([
            $userId,
            $role,
            $action,
            $resourceType,
            $resourceId,
            $details ? json_encode($details) : null,
            $ipAddress ?? $this->getIpAddress(),
            $userAgent ?? $this->getUserAgent(),
        ]);
    }

    /**
     * Log un déchiffrement (obligatoire pour HDS)
     */
    public function logDecrypt(
        string $userId,
        string $role,
        string $resourceType,
        string $resourceId,
        array $decryptedFields,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): void {
        // Scripts CLI et tests : écriture immédiate, comme avant.
        if (PHP_SAPI === 'cli') {
            $this->log(
                $userId,
                $role,
                'decrypt',
                $resourceType,
                $resourceId,
                ['fields' => array_keys($decryptedFields)],
                $ipAddress,
                $userAgent
            );
            return;
        }
        self::$pendingDecrypts[] = [$this->db, [
            ($userId === '' || $userId === 'system') ? null : $userId,
            in_array($role, self::ALLOWED_ROLES, true) ? $role : null,
            'decrypt',
            $resourceType,
            $resourceId,
            json_encode(['fields' => array_keys($decryptedFields)]),
            $ipAddress ?? $this->getIpAddress(),
            $userAgent ?? $this->getUserAgent(),
        ]];
        if (!self::$flushRegistered) {
            self::$flushRegistered = true;
            register_shutdown_function([self::class, 'flushPendingDecrypts']);
        }
        if (count(self::$pendingDecrypts) >= 250) {
            self::flushPendingDecrypts();
        }
    }

    /** Preserve one audit record per resource while avoiding one commit per profile. */
    public function logDecryptBatch(string $userId, string $role, string $resourceType, array $resources): void
    {
        foreach (array_chunk($resources, 250, true) as $chunk) {
            $values = [];
            $params = [];
            foreach ($chunk as $id => $fields) {
                $values[] = '(?, ?, ?, ?, ?, ?, ?, ?, NOW())';
                array_push($params,
                    ($userId === '' || $userId === 'system') ? null : $userId,
                    in_array($role, self::ALLOWED_ROLES, true) ? $role : null,
                    'decrypt', $resourceType, (string) $id,
                    json_encode(['fields' => $fields]), $this->getIpAddress(), $this->getUserAgent()
                );
            }
            $stmt = $this->db->prepare('INSERT INTO access_logs
                (user_id, role, action, resource_type, resource_id, details, ip_address, user_agent, created_at)
                VALUES ' . implode(',', $values));
            $stmt->execute($params);
        }
    }

    /**
     * Récupère l'adresse IP de la requête
     */
    private function getIpAddress(): ?string
    {
        $headers = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR',
        ];
        
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = $_SERVER[$header];
                // Prendre la première IP si plusieurs (X-Forwarded-For)
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                return $ip;
            }
        }
        
        return null;
    }

    /**
     * Récupère le User Agent de la requête
     */
    private function getUserAgent(): ?string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? null;
    }
}


