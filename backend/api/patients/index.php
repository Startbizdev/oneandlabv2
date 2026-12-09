<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../lib/StaffPatientConsent.php';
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

$userModel = new User();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Liste des patients avec filtres
    $createdBy = $_GET['created_by'] ?? null;
    $page = (int) ($_GET['page'] ?? 1);
    $limit = (int) ($_GET['limit'] ?? 50);
    
    // Valider les paramètres
    if ($page < 1) {
        $page = 1;
    }
    if ($limit < 1 || $limit > 100) {
        $limit = 50;
    }
    
    $actorRole = (string) ($user['role'] ?? '');
    if (!User::canListPatients($actorRole)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error' => 'Accès refusé',
            'code' => 'FORBIDDEN',
        ]);
        exit;
    }

    // Filtres de base: rôle patient
    $filters = ['role' => 'patient'];

    // Périmètre imposé par rôle (ignore created_by en query pour éviter l'escalade)
    if ($actorRole === 'pro' || $actorRole === 'nurse' || $actorRole === 'subaccount' || $actorRole === 'preleveur') {
        $filters['created_by'] = $user['user_id'];
    } elseif ($actorRole === 'lab') {
        $filters['for_lab_owner_id'] = $user['user_id'];
    } elseif ($actorRole === 'super_admin' && $createdBy) {
        $filters['created_by'] = $createdBy;
    }

    $scope = isset($_GET['scope']) ? trim((string) $_GET['scope']) : 'full';
    if ($scope === 'picker') {
        $filters['scope'] = 'picker';
    }
    $search = isset($_GET['search']) ? trim((string) $_GET['search']) : '';
    if ($search !== '') {
        $filters['search'] = $search;
    }
    
    // Récupérer les patients
    $result = $userModel->getAll($filters, $page, $limit, $user['user_id'], $user['role']);
    // Patients reçus par un partage de fiche : « partagé par Shany A., infirmière ».
    if (in_array($actorRole, ['pro', 'nurse'], true) && is_array($result['data'] ?? null)) {
        try {
            require_once __DIR__ . '/../../lib/patient-share/PatientShareService.php';
            $config = require __DIR__ . '/../../config/database.php';
            $sharePdo = new PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']),
                $config['username'],
                $config['password'],
                $config['options'] ?? []
            );
            $shareService = new PatientShareService($sharePdo);
            $result['data'] = $shareService->followUp()->decorateList($user, $result['data'], $shareService->profiles());
        } catch (Throwable $e) {
            error_log('[patient-share] liste patients : ' . $e->getMessage());
        }
    }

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
    // Créer un nouveau patient
    // Pros, nurses, lab, sous-comptes, préleveurs et super_admin
    if (!in_array($user['role'], ['pro', 'nurse', 'super_admin', 'lab', 'subaccount', 'preleveur'], true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Accès refusé']);
        exit;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Données invalides']);
        exit;
    }

    $preleveurLabId = null;
    if ($user['role'] === 'preleveur') {
        $preleveurLabId = $userModel->getPreleveurLabId((string) $user['user_id']);
        if ($preleveurLabId === null) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Aucun laboratoire associé à votre compte préleveur.']);
            exit;
        }
    }
    
    $emailOptional = in_array($user['role'], ['pro', 'nurse', 'lab', 'subaccount', 'preleveur', 'super_admin'], true);
    $phoneOptional = User::isPatientPhoneOptionalForCreator((string) $user['role']);
    $required = ['first_name', 'last_name'];
    if (!$phoneOptional) {
        $required[] = 'phone';
    }
    if (!$emailOptional) {
        $required[] = 'email';
    }
    foreach ($required as $field) {
        if (empty($input[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => "Le champ $field est requis"]);
            exit;
        }
    }
    if (!$emailOptional && empty(trim((string) ($input['email'] ?? '')))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Le champ email est requis']);
        exit;
    }

    StaffPatientConsent::validateOrFail($input, $user);
    if ($user['role'] === 'preleveur') {
        StaffPatientConsent::requireGiven($input);
    }

    $emailTrim = isset($input['email']) ? trim((string) $input['email']) : '';
    if ($emailTrim !== '') {
        $dupHash = hash('sha256', strtolower($emailTrim));
        $existingId = $userModel->findPatientIdByEmailHash($dupHash);
        if ($existingId !== null) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'error' => 'Un patient existe déjà avec cet email',
                'code' => EmailAlreadyUsed::CODE,
                'existing_patient_id' => $existingId,
            ]);
            exit;
        }
    }
    
    // Créer le patient
    try {
        $patientOwnerId = (string) $user['user_id'];
        $patientOwnerRole = (string) $user['role'];
        if ($user['role'] === 'super_admin' && !empty($input['on_behalf_of_user_id'])) {
            try {
                $onBehalf = $userModel->resolveAdminOnBehalfStaffProfile((string) $input['on_behalf_of_user_id']);
                $patientOwnerId = $onBehalf['id'];
                $patientOwnerRole = $onBehalf['role'];
            } catch (InvalidArgumentException | DomainException $e) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
                exit;
            }
        }

        $birthDate = $input['birth_date'] ?? $input['date_of_birth'] ?? null;
        $patientData = [
            'email' => $emailTrim,
            'first_name' => $input['first_name'],
            'last_name' => $input['last_name'],
            'phone' => isset($input['phone']) ? trim((string) $input['phone']) : '',
            'birth_date' => $birthDate ? trim((string) $birthDate) : null,
            'gender' => isset($input['gender']) && trim((string) $input['gender']) !== '' ? trim((string) $input['gender']) : null,
            'address' => $input['address'] ?? null,
            'role' => 'patient',
            'created_by' => $patientOwnerId,
        ];
        
        $patientId = $preleveurLabId !== null
            ? $userModel->createPatientForPreleveur($patientData, (string) $user['user_id'], $preleveurLabId)
            : $userModel->create($patientData, $user['user_id'], $user['role']);

        if (
            $user['role'] === 'super_admin'
            && in_array($patientOwnerRole, User::patientListStaffRoles(), true)
            && $patientOwnerId !== (string) $user['user_id']
        ) {
            $userModel->linkPatientProfessional($patientId, $patientOwnerId, null, 'created');
        }

        StaffPatientConsent::logRecorded($user, $patientId, 'patient_create');
        
        // Récupérer le patient créé
        $newPatient = $userModel->getById($patientId, $user['user_id'], $user['role']);
        
        echo json_encode([
            'success' => true,
            'data' => $newPatient,
        ]);
        
    } catch (EmailAlreadyUsed $e) {
        http_response_code(409);
        echo json_encode(['success' => false, 'error' => $e->getMessage(), 'code' => EmailAlreadyUsed::CODE]);
    } catch (DomainException $e) {
        http_response_code(409);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    } catch (Exception $e) {
        ApiServerError::respond('création patient user=' . $user['user_id'], $e, 'La création du patient a échoué. Réessayez plus tard.');
    }
    
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
}
