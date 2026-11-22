<?php

header('Content-Type: application/json');
// Fil de santé, propre à chaque lecteur : aucun cache HTTP (sinon le cache d'URL iOS rejoue un fil périmé).
header('Cache-Control: no-store, private, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/../../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../middleware/CSRFMiddleware.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/upload-limits.php';
require_once __DIR__ . '/../../../config/cors.php';
require_once __DIR__ . '/../../../lib/AppointmentConversation.php';
require_once __DIR__ . '/../../../lib/Crypto.php';
require_once __DIR__ . '/../../../lib/MedicalDocumentsInternal.php';
require_once __DIR__ . '/../../../lib/Logger.php';
require_once __DIR__ . '/../../../lib/NotificationService.php';
require_once __DIR__ . '/../../../lib/BusinessNotificationPolicy.php';
require_once __DIR__ . '/../../../lib/UploadMimeTypes.php';
require_once __DIR__ . '/../../../models/User.php';

$corsConfig = require __DIR__ . '/../../../config/cors.php';
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $corsConfig['allowed_origins'], true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-Token');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$authMiddleware = new AuthMiddleware();
$user = $authMiddleware->handle();

$config = require __DIR__ . '/../../../config/database.php';
$db = new PDO(
    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']),
    $config['username'],
    $config['password'],
    $config['options'] ?? []
);
$crypto = new Crypto();
$logger = new Logger();
$notificationService = new NotificationService();
$userModel = new User();

$appointmentId = $_GET['id'] ?? null;
if (!$appointmentId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'ID rendez-vous requis']);
    exit;
}

$stmt = $db->prepare('
    SELECT id, type, status, patient_id, assigned_nurse_id, assigned_lab_id, assigned_to,
           assigned_pro_id, created_by, created_by_role
    FROM appointments WHERE id = ?
');
$stmt->execute([$appointmentId]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$appointment) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Rendez-vous introuvable']);
    exit;
}

if (!AppointmentConversation::canAccess($user, $appointment)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Accès refusé']);
    exit;
}

function notifyConversationParticipants(
    NotificationService $notificationService,
    User $userModel,
    array $user,
    array $appointment,
    string $appointmentId,
    string $messageId,
    string $preview
): void {
    $authorId = (string) ($user['user_id'] ?? '');

    $names = $userModel->getDisplayNamesByIds([$authorId]);
    $authorName = $names[$authorId] ?? 'Interlocuteur';
    $recipients = BusinessNotificationPolicy::conversationRecipientIds($appointment, $authorId);

    foreach ($recipients as $recipientId) {
        $notificationService->createNotification(
            $recipientId,
            'conversation_message',
            'Nouveau message',
            $authorName . ' : ' . mb_substr($preview, 0, 120),
            [
                'appointment_id' => $appointmentId,
                'message_id' => $messageId,
            ]
        );
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'success' => true,
        'data' => [
            'messages' => AppointmentConversation::listMessages($db, (string) $appointmentId, $userModel),
            'can_post' => AppointmentConversation::canPost($user, $appointment),
        ],
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRFMiddleware::handle();

    if (!AppointmentConversation::canPost($user, $appointment)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Conversation fermée pour ce rendez-vous']);
        exit;
    }

    $body = '';
    $medicalDocumentId = null;

    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['file'];
        if ($file['size'] > ONEANDLAB_MAX_UPLOAD_BYTES) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Fichier trop volumineux (max 25 Mo)']);
            exit;
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        $allowed = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf', 'image/webp'];
        if (!in_array($mimeType, $allowed, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Formats acceptés : JPG, PNG, PDF, WEBP']);
            exit;
        }
        $fileContent = file_get_contents($file['tmp_name']);
        if ($fileContent === false) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Lecture fichier impossible']);
            exit;
        }
        $encryptedData = $crypto->encryptFile($fileContent);
        $encryptedBytes = base64_decode($encryptedData['encrypted'], true);
        if ($encryptedBytes === false) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Chiffrement du fichier impossible']);
            exit;
        }
        $docId = AppointmentConversation::newUuid();
        $fileName = UploadMimeTypes::safeFilename((string) $file['name'], $mimeType);
        $relativePath = MedicalDocumentsInternal::storeBytes($docId, $fileName, $encryptedBytes);
        $insDoc = $db->prepare('
            INSERT INTO medical_documents (
                id, appointment_id, uploaded_by, file_name, file_path,
                file_size, mime_type, document_type, encrypted, file_dek, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, \'conversation_attachment\', 1, ?, NOW())
        ');
        $insDoc->execute([
            $docId,
            $appointmentId,
            $user['user_id'],
            $fileName,
            $relativePath,
            $file['size'],
            $mimeType,
            $encryptedData['dek'],
        ]);
        $medicalDocumentId = $docId;
        $body = trim((string) ($_POST['body'] ?? ''));
        if ($body === '') {
            $body = '[Pièce jointe]';
        }
    } else {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $body = trim((string) ($input['body'] ?? ''));
    }

    if ($body === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Message requis']);
        exit;
    }
    if (mb_strlen($body) > 4000) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Message trop long (max 4000 caractères)']);
        exit;
    }

    $message = AppointmentConversation::insertMessage(
        $db,
        $userModel,
        (string) $appointmentId,
        (string) $user['user_id'],
        $body,
        $medicalDocumentId
    );
    $messageId = (string) $message['id'];

    $logger->log($user['user_id'], $user['role'], 'create', 'appointment_conversation_message', $messageId, [
        'appointment_id' => $appointmentId,
    ]);

    notifyConversationParticipants(
        $notificationService,
        $userModel,
        $user,
        $appointment,
        (string) $appointmentId,
        $messageId,
        $body
    );

    echo json_encode(['success' => true, 'data' => $message]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
