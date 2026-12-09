<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../lib/patient-share/http.php';
require_once __DIR__ . '/../../../lib/patient-share/PatientShareConversation.php';
require_once __DIR__ . '/../../../models/User.php';

/**
 * GET : messages de la discussion du partage + can_post. POST (JSON « body », ou multipart « file » + « body ») :
 * nouveau message. Même format que /appointments/{id}/conversation.
 */
share_api_cors(['GET', 'POST', 'OPTIONS']);
// Fil de santé propre à chaque lecteur : jamais en cache.
header('Cache-Control: no-store, private, max-age=0');
$user = share_api_user();
$db = share_api_db();
$shareId = share_api_route_id('#/shares/([a-f0-9-]{36})/conversation#i');

share_api_run('shares/conversation', function () use ($user, $db, $shareId): void {
    $shares = new PatientShareService($db);
    $share = $shares->load($shareId);
    if ($share === null || !PatientShareConversation::canRead($user, $share)) {
        throw HttpStatusException::notFound('Discussion introuvable');
    }
    $userModel = new User();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        PatientShareConversation::log($user, 'view', $shareId);
        share_api_json(['success' => true, 'data' => [
            'messages' => AppointmentConversation::listShareMessages($db, $shareId, $userModel),
            'can_post' => PatientShareConversation::canPost($db, $user, $share),
        ]]);
    }

    share_api_write_guard();
    if (!PatientShareConversation::canPost($db, $user, $share)) {
        throw new HttpStatusException('Discussion fermée pour ce partage', 403, 'CONVERSATION_CLOSED');
    }
    $medicalDocumentId = null;
    if (isset($_FILES['file']) && ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        try {
            $medicalDocumentId = AppointmentConversation::storeAttachment($db, new Crypto(), $_FILES['file'], (string) $user['user_id'], null);
        } catch (InvalidArgumentException $e) {
            throw new HttpStatusException($e->getMessage(), $e->getCode() ?: 400, 'ATTACHMENT_REJECTED');
        }
        $body = trim((string) ($_POST['body'] ?? '')) ?: '[Pièce jointe]';
    } else {
        $body = trim((string) (share_api_body()['body'] ?? ''));
    }
    if ($body === '') {
        throw new HttpStatusException('Message requis', 400, 'MESSAGE_REQUIRED');
    }
    if (mb_strlen($body) > 4000) {
        throw new HttpStatusException('Message trop long (max 4000 caractères)', 400, 'MESSAGE_TOO_LONG');
    }
    $message = AppointmentConversation::insertShareMessage($db, $userModel, $shareId, (string) $user['user_id'], $body, $medicalDocumentId);
    PatientShareConversation::log($user, 'create', $shareId, (string) $message['id']);
    // Demande d'avis : la première réponse du destinataire prévient le demandeur (« a répondu ») ; sinon « nouveau message ».
    require_once __DIR__ . '/../../../lib/patient-share/OpinionRequestService.php';
    $firstAnswer = (new OpinionRequestService($db, $shares))->markAnsweredByMessage($user, $share);
    if (!$firstAnswer) {
        PatientShareConversation::notifyOther($db, $shares, $user, $share, (string) $message['id'], $body);
    }
    share_api_json(['success' => true, 'data' => $message]);
});
