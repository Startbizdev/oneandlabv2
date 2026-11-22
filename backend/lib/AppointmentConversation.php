<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/LabTeamAccess.php';

/**
 * Fil de conversation patient ↔ staff par rendez-vous.
 */
final class AppointmentConversation
{
    private const MAX_MESSAGES = 500;

    private static function db(): PDO
    {
        static $pdo = null;
        if ($pdo instanceof PDO) {
            return $pdo;
        }
        $config = require __DIR__ . '/../config/database.php';
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']),
            $config['username'],
            $config['password'],
            $config['options'] ?? []
        );

        return $pdo;
    }

    public static function newUuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    public static function canAccess(array $user, array $appointment): bool
    {
        $role = (string) ($user['role'] ?? '');
        $uid = (string) ($user['user_id'] ?? '');

        if ($role === 'super_admin') {
            return true;
        }

        if ($role === 'patient' && (string) ($appointment['patient_id'] ?? '') === $uid) {
            return true;
        }

        if ($role === 'pro') {
            if ((string) ($appointment['created_by'] ?? '') === $uid) {
                return true;
            }
            if ((string) ($appointment['assigned_pro_id'] ?? '') === $uid) {
                return true;
            }
            $userModel = new User();

            return $userModel->hasProfessionalAccessToPatient($uid, (string) ($appointment['patient_id'] ?? ''));
        }

        if ($role === 'nurse') {
            if ((string) ($appointment['assigned_nurse_id'] ?? '') === $uid) {
                return true;
            }
            // Un infirmier qui crée un RDV reste l'interlocuteur du patient,
            // y compris lorsqu'une prise de sang est ensuite attribuée à un labo.
            if ((string) ($appointment['created_by'] ?? '') === $uid) {
                return true;
            }
        }

        if (in_array($role, ['lab', 'subaccount', 'preleveur'], true)) {
            $assignedLabId = (string) ($appointment['assigned_lab_id'] ?? '');
            if ($assignedLabId === '') {
                return false;
            }
            if ($role === 'preleveur' && (string) ($appointment['assigned_to'] ?? '') === $uid) {
                return true;
            }
            $teamIds = LabTeamAccess::teamMemberIds(self::db(), $uid, $role);
            if (in_array($assignedLabId, $teamIds, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Fil complet du rendez-vous, identique pour chaque participant (aucun filtre par auteur ni par rôle).
     *
     * @return list<array<string, mixed>>
     */
    public static function listMessages(PDO $db, string $appointmentId, User $userModel): array
    {
        $stmt = $db->prepare('
            SELECT m.id, m.appointment_id, m.author_id, m.body, m.medical_document_id, m.created_at,
                   md.file_name, md.mime_type, md.document_type
            FROM appointment_conversation_messages m
            LEFT JOIN medical_documents md ON md.id = m.medical_document_id
            WHERE m.appointment_id = ?
            ORDER BY m.created_at DESC, m.id DESC
            LIMIT ' . self::MAX_MESSAGES . '
        ');
        $stmt->execute([$appointmentId]);

        // Les plus récents d'abord pour la limite (un long fil ne masque jamais le dernier message), puis ordre chronologique.
        return self::formatRows(array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC)), $userModel);
    }

    /**
     * Enregistre un message et le renvoie tel que le GET le listera (même `created_at`).
     *
     * @return array<string, mixed>
     */
    public static function insertMessage(
        PDO $db,
        User $userModel,
        string $appointmentId,
        string $authorId,
        string $body,
        ?string $medicalDocumentId = null
    ): array {
        $messageId = self::newUuid();
        $db->prepare('
            INSERT INTO appointment_conversation_messages (id, appointment_id, author_id, body, medical_document_id, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ')->execute([$messageId, $appointmentId, $authorId, $body, $medicalDocumentId]);

        $stmt = $db->prepare('
            SELECT m.id, m.appointment_id, m.author_id, m.body, m.medical_document_id, m.created_at,
                   md.file_name, md.mime_type, md.document_type
            FROM appointment_conversation_messages m
            LEFT JOIN medical_documents md ON md.id = m.medical_document_id
            WHERE m.id = ?
        ');
        $stmt->execute([$messageId]);

        return self::formatRows($stmt->fetchAll(PDO::FETCH_ASSOC), $userModel)[0];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function formatRows(array $rows, User $userModel): array
    {
        $authorIds = array_values(array_unique(array_map('strval', array_column($rows, 'author_id'))));
        $names = $authorIds !== [] ? $userModel->getDisplayNamesByIds($authorIds) : [];

        $messages = [];
        foreach ($rows as $row) {
            $documentId = $row['medical_document_id'] ?? null;
            $messages[] = [
                'id' => (string) $row['id'],
                'appointment_id' => (string) $row['appointment_id'],
                'author_id' => (string) $row['author_id'],
                'author_name' => $names[(string) $row['author_id']] ?? '',
                'body' => (string) $row['body'],
                'medical_document_id' => $documentId,
                'attachment' => $documentId
                    ? [
                        'id' => $documentId,
                        'file_name' => $row['file_name'] ?? null,
                        'mime_type' => $row['mime_type'] ?? null,
                        'document_type' => $row['document_type'] ?? null,
                    ]
                    : null,
                'created_at' => (string) $row['created_at'],
            ];
        }

        return $messages;
    }

    public static function canPost(array $user, array $appointment): bool
    {
        if (!self::canAccess($user, $appointment)) {
            return false;
        }
        $status = (string) ($appointment['status'] ?? '');

        return !in_array($status, ['canceled', 'cancelled', 'refused', 'expired'], true);
    }
}
