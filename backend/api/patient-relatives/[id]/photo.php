<?php

/**
 * Photo d'un proche.
 * GET    /api/patient-relatives/{id}/photo?v=… : image déchiffrée (titulaire ; soignant ayant accès au dossier du titulaire).
 * POST   /api/patient-relatives/{id}/photo     : multipart, champ « file » (JPEG, PNG, WebP, HEIC ; 10 Mo max). Titulaire seul.
 * DELETE /api/patient-relatives/{id}/photo     : retire la photo (l'avatar dessiné revient). Titulaire seul.
 */

require_once __DIR__ . '/../../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../middleware/CSRFMiddleware.php';
require_once __DIR__ . '/../../../models/User.php';
require_once __DIR__ . '/../../../lib/Crypto.php';
require_once __DIR__ . '/../../../lib/Logger.php';
require_once __DIR__ . '/../../../lib/ApiServerError.php';
require_once __DIR__ . '/../../../lib/HttpStatusException.php';
require_once __DIR__ . '/../../../lib/PatientDossierAccess.php';
require_once __DIR__ . '/../../../lib/RelativePhoto.php';

// JSON par défaut (erreurs d'authentification comprises) ; remplacé par le type de l'image dans la réponse GET.
header('Content-Type: application/json');
$corsConfig = require __DIR__ . '/../../../config/cors.php';
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $corsConfig['allowed_origins'], true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$respondJson = static function (int $status, array $body): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($body);
};

$authMiddleware = new AuthMiddleware();
$user = $authMiddleware->handle();
$role = (string) ($user['role'] ?? '');
$userId = (string) ($user['user_id'] ?? '');

$id = trim((string) ($_GET['id'] ?? ''));
if (!preg_match('/^[A-Za-z0-9-]{1,64}$/', $id)) {
    $respondJson(400, ['success' => false, 'error' => 'ID du proche requis']);
    exit;
}

$config = require __DIR__ . '/../../../config/database.php';
$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
    $config['host'],
    $config['port'],
    $config['database'],
    $config['charset']
);
$db = new PDO($dsn, $config['username'], $config['password'], $config['options']);
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $crypto = new Crypto();
        $photo = RelativePhoto::read($db, $crypto, $id);
        $staffRoles = ['pro', 'nurse', 'lab', 'subaccount', 'preleveur', 'super_admin'];
        $allowed = $photo !== null && (
            ($role === 'patient' && $photo['holder_id'] === $userId)
            || (in_array($role, $staffRoles, true) && PatientDossierAccess::canAccess($db, new User(), $user, $photo['holder_id']))
        );
        if (!$allowed) {
            // Même réponse pour un proche inexistant ou d'un autre titulaire : rien ne révèle son existence.
            $respondJson(404, ['success' => false, 'error' => 'Photo introuvable', 'code' => 'NOT_FOUND']);
            exit;
        }
        if ($photo['bytes'] === null) {
            $respondJson(404, ['success' => false, 'error' => 'Photo introuvable', 'code' => 'NOT_FOUND']);
            exit;
        }
        (new Logger())->logDecrypt($userId, $role, 'patient_relative_photo', $id, ['photo' => true]);

        header('Content-Type: ' . $photo['mime']);
        header('Content-Length: ' . strlen($photo['bytes']));
        // URL versionnée (?v=) : cache du seul appareil de l'utilisateur, jamais d'un proxy partagé.
        header('Cache-Control: private, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        echo $photo['bytes'];
        exit;
    }

    if ($method !== 'POST' && $method !== 'DELETE') {
        $respondJson(405, ['success' => false, 'error' => 'Méthode non autorisée']);
        exit;
    }
    // Titulaire du compte, ou administrateur Cary (agit pour le titulaire du proche).
    if ($role === 'patient') {
        $holderId = $userId;
    } elseif ($role === 'super_admin') {
        $holderStmt = $db->prepare('SELECT patient_id FROM patient_relatives WHERE id = ? LIMIT 1');
        $holderStmt->execute([$id]);
        $holderId = (string) ($holderStmt->fetchColumn() ?: '');
        if ($holderId === '') {
            $respondJson(404, ['success' => false, 'error' => 'Proche introuvable', 'code' => 'NOT_FOUND']);
            exit;
        }
    } else {
        $respondJson(403, ['success' => false, 'error' => 'Seul le titulaire du compte peut modifier la photo de son proche']);
        exit;
    }
    CSRFMiddleware::handle();
    $logger = new Logger();

    if ($method === 'DELETE') {
        RelativePhoto::delete($db, $id, $holderId);
        $logger->log($userId, $role, 'update', 'patient_relative', $id, ['fields' => ['photo'], 'photo' => 'deleted']);
        $respondJson(200, ['success' => true, 'data' => ['photo_api_path' => null]]);
        exit;
    }

    $file = $_FILES['file'] ?? null;
    $error = is_array($file) ? (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        $respondJson(422, ['success' => false, 'error' => 'Photo trop volumineuse (10 Mo maximum).', 'code' => 'FILE_TOO_LARGE']);
        exit;
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
        $respondJson(400, ['success' => false, 'error' => 'Photo requise ou envoi interrompu.', 'code' => 'FILE_REQUIRED']);
        exit;
    }
    if ((int) $file['size'] > RelativePhoto::MAX_BYTES) {
        $respondJson(422, ['success' => false, 'error' => 'Photo trop volumineuse (10 Mo maximum).', 'code' => 'FILE_TOO_LARGE']);
        exit;
    }
    $bytes = (string) file_get_contents((string) $file['tmp_name']);
    $path = RelativePhoto::store($db, new Crypto(), $id, $holderId, $bytes);
    $logger->log($userId, $role, 'update', 'patient_relative', $id, ['fields' => ['photo'], 'photo' => 'stored']);
    $respondJson(200, ['success' => true, 'data' => ['photo_api_path' => $path]]);
} catch (HttpStatusException $e) {
    $respondJson($e->httpStatus, ['success' => false, 'error' => $e->getMessage(), 'code' => $e->errorCode]);
} catch (Throwable $e) {
    header('Content-Type: application/json');
    ApiServerError::respond('photo proche ' . $id . ' user=' . $userId, $e, 'Impossible d’enregistrer la photo. Réessayez plus tard.');
}
