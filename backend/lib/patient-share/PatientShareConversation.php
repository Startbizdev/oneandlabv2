<?php

declare(strict_types=1);

require_once __DIR__ . '/PatientShareService.php';
require_once __DIR__ . '/../AppointmentConversation.php';
require_once __DIR__ . '/../NotificationService.php';
require_once __DIR__ . '/../Logger.php';

/**
 * « Discuter » : la discussion des rendez-vous (même table, même écran, mêmes pièces jointes), rattachée à un
 * partage. Seuls les deux professionnels du partage y ont accès, jamais le patient.
 * - partage actif : les deux lisent et écrivent ;
 * - demande d'avis close : lecture seule pour les deux ;
 * - partage révoqué ou refusé : celui qui a partagé garde la lecture, le destinataire n'y a plus accès.
 */
final class PatientShareConversation
{
    /** @param array<string, mixed> $share ligne patient_shares */
    public static function canRead(array $user, array $share): bool
    {
        $uid = (string) ($user['user_id'] ?? '');
        if ($uid === '') {
            return false;
        }
        if ($share['sharer_id'] === $uid) {
            return $share['recipient_profile_id'] !== null;
        }

        return $share['recipient_profile_id'] === $uid && PatientShareService::state($share) === 'active';
    }

    /** @param array<string, mixed> $share ligne patient_shares */
    public static function canPost(PDO $db, array $user, array $share): bool
    {
        if (!self::canRead($user, $share) || PatientShareService::state($share) !== 'active') {
            return false;
        }
        if ($share['kind'] === 'opinion' && $share['opinion_request_id'] !== null) {
            $closed = $db->prepare('SELECT closed_at FROM opinion_requests WHERE id = ?');
            $closed->execute([(string) $share['opinion_request_id']]);

            return ($closed->fetchColumn() ?: null) === null;
        }

        return true;
    }

    /**
     * Pièce jointe d'un message de partage (document sans RDV ni patient) : lisible par les participants.
     */
    public static function canReadAttachment(PDO $db, array $user, string $documentId): bool
    {
        $stmt = $db->prepare('
            SELECT s.*, (s.expires_at <= NOW()) AS is_expired FROM appointment_conversation_messages m
            JOIN patient_shares s ON s.id = m.patient_share_id
            WHERE m.medical_document_id = ? AND m.patient_share_id IS NOT NULL
            LIMIT 1
        ');
        $stmt->execute([$documentId]);
        $share = $stmt->fetch(PDO::FETCH_ASSOC);

        return $share !== false && self::canRead($user, $share);
    }

    /**
     * Prévient l'autre professionnel. Texte : auteur et début du message dans Cary ; le push n'affiche jamais
     * le message (ExpoPushService::pushBody).
     *
     * @param array<string, mixed> $share
     */
    public static function notifyOther(PDO $db, PatientShareService $shares, array $user, array $share, string $messageId, string $body): void
    {
        $authorId = (string) $user['user_id'];
        $recipientId = $share['sharer_id'] === $authorId ? (string) $share['recipient_profile_id'] : (string) $share['sharer_id'];
        if ($recipientId === '') {
            return;
        }
        $title = $share['kind'] === 'opinion' ? 'Demande d’avis · nouveau message' : 'Patient partagé · nouveau message';
        try {
            (new NotificationService())->createNotification(
                $recipientId,
                'patient_share_message',
                $title,
                $shares->profiles()->sharerLabel($authorId) . ' : ' . mb_substr($body, 0, 120),
                ['share_id' => (string) $share['id'], 'message_id' => $messageId]
            );
        } catch (Throwable $e) {
            error_log('[patient-share] notification message : ' . $e->getMessage());
        }
    }

    /** Trace HDS de la lecture ou de l'écriture (jamais le contenu). */
    public static function log(array $user, string $action, string $shareId, ?string $messageId = null): void
    {
        try {
            (new Logger())->log(
                (string) $user['user_id'],
                (string) $user['role'],
                $action,
                'patient_share_conversation',
                $messageId ?? $shareId,
                $messageId !== null ? ['share_id' => $shareId] : null
            );
        } catch (Throwable $e) {
            error_log('[patient-share] access_logs discussion : ' . $e->getMessage());
        }
    }
}
