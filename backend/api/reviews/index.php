<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../middleware/CSRFMiddleware.php';
require_once __DIR__ . '/../../models/Review.php';
require_once __DIR__ . '/../../models/Notification.php';
require_once __DIR__ . '/../../lib/ApiServerError.php';
require_once __DIR__ . '/../../config/cors.php';

// CORS
$corsConfig = require __DIR__ . '/../../config/cors.php';
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $corsConfig['allowed_origins'], true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Authentification
$authMiddleware = new AuthMiddleware();
$user = $authMiddleware->handle();

$reviewModel = new Review();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Liste des avis avec filtres
    $revieweeId = $_GET['reviewee_id'] ?? null;
    $patientId = $_GET['patient_id'] ?? null;
    $appointmentId = $_GET['appointment_id'] ?? null;
    $revieweeType = $_GET['reviewee_type'] ?? null;
    $isVisible = isset($_GET['is_visible']) ? filter_var($_GET['is_visible'], FILTER_VALIDATE_BOOLEAN) : null;
    $page = (int) ($_GET['page'] ?? 1);
    $limit = (int) ($_GET['limit'] ?? 20);

    $role = $user['role'] ?? '';
    $uid = $user['user_id'] ?? '';

    // Autorisations : au moins un filtre, ou super_admin (liste complète modération)
    $hasFilter = $revieweeId || $patientId || $appointmentId;
    if (!$hasFilter && $role !== 'super_admin') {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error' => 'Paramètre requis : reviewee_id, patient_id ou appointment_id.',
            'code' => 'FORBIDDEN',
        ]);
        exit;
    }

    if ($patientId && $patientId !== $uid && $role !== 'super_admin') {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error' => 'Vous ne pouvez consulter que vos propres avis.',
            'code' => 'FORBIDDEN',
        ]);
        exit;
    }

    if ($revieweeId && $revieweeId !== $uid && $role !== 'super_admin') {
        $config = require __DIR__ . '/../../config/database.php';
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );
        $dbAuth = new PDO($dsn, $config['username'], $config['password'], $config['options'] ?? []);
        $allowedAsTeamLab = false;
        if ($role === 'subaccount') {
            $stmtLab = $dbAuth->prepare('SELECT lab_id FROM profiles WHERE id = ?');
            $stmtLab->execute([$uid]);
            $labRow = $stmtLab->fetch(PDO::FETCH_ASSOC);
            $parentLabId = $labRow['lab_id'] ?? null;
            if ($parentLabId && (string) $revieweeId === (string) $parentLabId) {
                $allowedAsTeamLab = true;
            }
        }
        if (!$allowedAsTeamLab) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'Accès non autorisé à ces avis.',
                'code' => 'FORBIDDEN',
            ]);
            exit;
        }
    }

    if ($appointmentId && $role !== 'super_admin') {
        $config = require __DIR__ . '/../../config/database.php';
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );
        $db = new PDO($dsn, $config['username'], $config['password'], $config['options'] ?? []);
        $stmtA = $db->prepare('SELECT patient_id, assigned_nurse_id, assigned_lab_id, assigned_to FROM appointments WHERE id = ?');
        $stmtA->execute([$appointmentId]);
        $aptRow = $stmtA->fetch(PDO::FETCH_ASSOC);
        if (!$aptRow) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'error' => 'Rendez-vous introuvable',
                'code' => 'NOT_FOUND',
            ]);
            exit;
        }
        $allowed = ($aptRow['patient_id'] === $uid)
            || (!empty($aptRow['assigned_nurse_id']) && $aptRow['assigned_nurse_id'] === $uid)
            || (!empty($aptRow['assigned_lab_id']) && $aptRow['assigned_lab_id'] === $uid)
            || (!empty($aptRow['assigned_to']) && $aptRow['assigned_to'] === $uid);
        if (!$allowed && $role === 'pro') {
            require_once __DIR__ . '/../../models/User.php';
            $userModel = new User();
            if ($userModel->hasProfessionalAccessToPatient($uid, (string) ($aptRow['patient_id'] ?? ''))) {
                $allowed = true;
            }
        }
        if (!$allowed) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'Accès non autorisé à cet avis.',
                'code' => 'FORBIDDEN',
            ]);
            exit;
        }
    }

    // Valider les paramètres
    if ($page < 1) {
        $page = 1;
    }
    if ($limit < 1 || $limit > 100) {
        $limit = 20;
    }

    // Construire les filtres
    $filters = [];
    if ($revieweeId) {
        $filters['reviewee_id'] = $revieweeId;
    }
    if ($patientId) {
        $filters['patient_id'] = $patientId;
    }
    if ($appointmentId) {
        $filters['appointment_id'] = $appointmentId;
    }
    if ($revieweeType) {
        $filters['reviewee_type'] = $revieweeType;
    }
    if ($isVisible !== null) {
        $filters['is_visible'] = $isVisible;
    }
    if ($role === 'super_admin') {
        $filters['include_all_visibility'] = true;
    }

    // Récupérer les avis avec pagination
    $result = $reviewModel->getAll($filters, $page, $limit);
    
    echo json_encode([
        'success' => true,
        'data' => $result['data'],
        'pagination' => [
            'page' => $result['page'],
            'limit' => $result['limit'],
            'total' => $result['total'],
            'pages' => $result['pages'],
        ],
    ]);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifier CSRF pour les requêtes modifiantes
    CSRFMiddleware::handle();

    // Seuls les patients peuvent déposer un avis
    if (($user['role'] ?? '') !== 'patient') {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error' => 'Seuls les patients peuvent déposer un avis.',
            'code' => 'FORBIDDEN',
        ]);
        exit;
    }

    // Création d'un avis
    $input = json_decode(file_get_contents('php://input'), true);
    
    try {
        if (!isset($input['appointment_id'], $input['reviewee_id'], $input['rating'])) {
            throw new InvalidArgumentException('appointment_id, reviewee_id et rating requis');
        }
        if (!isset($input['reviewee_type']) || $input['reviewee_type'] === '') {
            throw new InvalidArgumentException('reviewee_type requis');
        }
        
        if ($input['rating'] < 1 || $input['rating'] > 5) {
            throw new InvalidArgumentException('La note doit être entre 1 et 5');
        }

        $revieweeType = trim((string) $input['reviewee_type']);
        if (!in_array($revieweeType, Review::REVIEWEE_TYPES, true)) {
            throw new InvalidArgumentException('reviewee_type invalide (nurse, lab ou subaccount attendu)');
        }

        $config = require __DIR__ . '/../../config/database.php';
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );
        $db = new PDO($dsn, $config['username'], $config['password'], $config['options'] ?? []);

        // Vérifier que le rendez-vous existe, appartient au patient, est terminé, et que le reviewee correspond
        $stmtApt = $db->prepare('
            SELECT id, patient_id, status, type, assigned_nurse_id, assigned_lab_id, assigned_to,
                   created_by, created_by_role, category_id, passage_series_id, passage_source
            FROM appointments WHERE id = ?
        ');
        $stmtApt->execute([$input['appointment_id']]);
        $apt = $stmtApt->fetch(PDO::FETCH_ASSOC);
        if (!$apt) {
            throw new DomainException('Rendez-vous introuvable');
        }
        if ($apt['patient_id'] !== $user['user_id']) {
            throw new DomainException('Ce rendez-vous ne vous appartient pas');
        }
        if ($apt['status'] !== 'completed') {
            throw new DomainException('Vous ne pouvez noter qu\'un rendez-vous terminé');
        }
        require_once __DIR__ . '/../../lib/appointments/AppointmentReviewPrompt.php';
        if (AppointmentReviewPrompt::isTourPassage($apt)) {
            throw new DomainException('Les passages de tournée ne se notent pas.');
        }
        $revieweeId = $input['reviewee_id'];
        $revieweeType = $revieweeType;
        $match = false;
        if ($revieweeType === 'nurse') {
            $match = !empty($apt['assigned_nurse_id']) && $apt['assigned_nurse_id'] === $revieweeId;
        } elseif ($revieweeType === 'lab') {
            $match = !empty($apt['assigned_lab_id']) && $apt['assigned_lab_id'] === $revieweeId;
        } else {
            $match = (!empty($apt['assigned_lab_id']) && $apt['assigned_lab_id'] === $revieweeId)
                || (!empty($apt['assigned_to']) && $apt['assigned_to'] === $revieweeId);
        }
        if (!$match) {
            throw new DomainException('Ce professionnel n\'a pas effectué ce rendez-vous');
        }

        // Éviter un doublon d'avis pour le même rendez-vous
        $stmtExists = $db->prepare('SELECT id FROM reviews WHERE appointment_id = ? LIMIT 1');
        $stmtExists->execute([$input['appointment_id']]);
        if ($stmtExists->fetch()) {
            throw new DomainException('Vous avez déjà laissé un avis pour ce rendez-vous');
        }
        // Un seul avis par soignant (ex. passages quotidiens d'une tournée).
        $stmtSamePro = $db->prepare('SELECT id FROM reviews WHERE patient_id = ? AND reviewee_id = ? LIMIT 1');
        $stmtSamePro->execute([$user['user_id'], $revieweeId]);
        if ($stmtSamePro->fetch()) {
            throw new DomainException('Vous avez déjà noté ce professionnel ; votre avis est dans « Mes avis ».');
        }

        $id = $reviewModel->create($input, $user['user_id']);
        
        $revieweeId = $input['reviewee_id'];
        $notificationModel = new Notification();
        $rating = (int) $input['rating'];
        $notificationModel->create(
            $revieweeId,
            'new_review',
            'Nouvel avis reçu',
            'Un patient a laissé un avis ' . $rating . '/5 sur votre profil. Consultez les détails dans votre espace avis.',
            [
                'review_id' => $id,
                'appointment_id' => $input['appointment_id'],
            ]
        );

        $createdBy = $apt['created_by'] ?? null;
        $createdByRole = $apt['created_by_role'] ?? null;
        if (
            $createdByRole === 'pro'
            && $createdBy
            && (string) $createdBy !== (string) $revieweeId
        ) {
            require_once __DIR__ . '/../../models/User.php';
            $userModel = new User();
            $patProf = $userModel->getById($user['user_id'], 'system', 'system');
            $pfn = trim((string) ($patProf['first_name'] ?? ''));
            $pln = trim((string) ($patProf['last_name'] ?? ''));
            $patientDisplay = trim($pfn . ' ' . $pln) ?: 'Un patient';

            $categoryLabel = 'le soin';
            if (!empty($apt['category_id'])) {
                $cStmt = $db->prepare('SELECT name FROM care_categories WHERE id = ?');
                $cStmt->execute([$apt['category_id']]);
                $cRow = $cStmt->fetch(PDO::FETCH_ASSOC);
                if ($cRow && !empty($cRow['name'])) {
                    $categoryLabel = (string) $cRow['name'];
                }
            }

            $notificationModel->create(
                (string) $createdBy,
                'new_review_on_pro_patient',
                'Nouvel avis patient',
                $patientDisplay . ' a laissé un avis sur le soin « ' . $categoryLabel . ' ».',
                [
                    'review_id' => $id,
                    'appointment_id' => $input['appointment_id'],
                ]
            );
        }
        
        echo json_encode([
            'success' => true,
            'data' => ['id' => $id],
        ]);
    } catch (InvalidArgumentException | DomainException $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage(),
            'code' => 'VALIDATION_ERROR',
        ]);
    } catch (Exception $e) {
        ApiServerError::respond('création avis RDV ' . ($input['appointment_id'] ?? '') . ' user=' . $user['user_id'], $e, 'L’enregistrement de l’avis a échoué. Réessayez plus tard.');
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
}

