<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../middleware/CSRFMiddleware.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../lib/users/ProfileLabAssignmentPolicy.php';
require_once __DIR__ . '/../../lib/ApiServerError.php';
require_once __DIR__ . '/../../config/cors.php';

// CORS
$corsConfig = require __DIR__ . '/../../config/cors.php';
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $corsConfig['allowed_origins'], true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: GET, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Authentification
$authMiddleware = new AuthMiddleware();
$user = $authMiddleware->handle();

$userModel = new User();

// Extraire l'ID depuis l'URL
$id = $_GET['id'] ?? null;

if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'ID requis']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Détails d'un utilisateur
    try {
        $scope = isset($_GET['scope']) ? trim((string) $_GET['scope']) : 'full';
        if (!in_array($scope, ['full', 'mobile'], true)) {
            $scope = 'full';
        }
        $userData = $userModel->getById($id, $user['user_id'], $user['role'], $scope);

        if (!$userData) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'error' => 'Utilisateur introuvable',
                'code' => 'NOT_FOUND',
            ]);
            exit;
        }

        $allowed = ($id === $user['user_id'] || $user['role'] === 'super_admin');
        if (!$allowed && $user['role'] === 'lab') {
            // Lab peut consulter le profil de ses préleveurs et sous-comptes (lab principal ou sous-comptes)
            $targetLabId = $userData['lab_id'] ?? '';
            if (in_array($userData['role'] ?? '', ['preleveur', 'subaccount'], true)) {
                if ($targetLabId === $user['user_id']) {
                    $allowed = true;
                } else {
                    $config = require __DIR__ . '/../../config/database.php';
                    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']);
                    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options'] ?? []);
                    $stmtSub = $pdo->prepare("SELECT id FROM profiles WHERE lab_id = ? AND role = 'subaccount'");
                    $stmtSub->execute([$user['user_id']]);
                    while ($row = $stmtSub->fetch(PDO::FETCH_ASSOC)) {
                        if (!empty($row['id']) && $row['id'] === $targetLabId) {
                            $allowed = true;
                            break;
                        }
                    }
                }
            }
        }
        // Consultation : en plus des droits de modification, labo assigné et pro destinataire d'un RDV du patient.
        if (!$allowed && in_array($user['role'], ['pro', 'nurse', 'subaccount', 'preleveur', 'lab'], true)) {
            $allowed = (($userData['role'] ?? '') === 'patient')
                && $userModel->canStaffViewPatientProfile($user['user_id'], $user['role'], $id);
        }
        if (!$allowed && in_array($user['role'], ['pro', 'nurse', 'super_admin'], true)) {
            $allowed = $userModel->pharmacyHasOrderWithUser((string) $user['user_id'], (string) $id);
        }
        if (!$allowed) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'Vous ne pouvez consulter que votre propre profil ou celui des membres de votre laboratoire',
                'code' => 'FORBIDDEN',
            ]);
            exit;
        }

        // Fiche patient vue par un professionnel : partages reçus (« partagé par … ») ou envoyés, accès limité,
        // et consultation tracée dans le journal du partage.
        if (($userData['role'] ?? '') === 'patient' && in_array($user['role'], ['pro', 'nurse'], true)) {
            require_once __DIR__ . '/../../lib/patient-share/PatientShareService.php';
            $shareDb = (static function (): PDO {
                $config = require __DIR__ . '/../../config/database.php';

                return new PDO(
                    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']),
                    $config['username'],
                    $config['password'],
                    $config['options'] ?? []
                );
            })();
            if (PatientShareFollowUp::available($shareDb)) {
                $shareService = new PatientShareService($shareDb);
                $userData['patient_share'] = $shareService->followUp()->forPatientFile($user, (string) $id, $shareService->profiles());
                // Demandes d'avis sur cette fiche (envoyées ou reçues) : retrouvables une fois l'avis donné.
                require_once __DIR__ . '/../../lib/patient-share/OpinionRequestHistory.php';
                $userData['patient_share']['opinions'] = (new OpinionRequestHistory($shareDb, $shareService))->forDossier($user, (string) $id);
                $shareService->followUp()->recordView($user, (string) $id);
            }
        }

        // Logger la consultation de données sensibles (HDS)
        require_once __DIR__ . '/../../lib/Logger.php';
        $logger = new Logger();
        $logger->log(
            $user['user_id'],
            $user['role'],
            'view',
            'profile',
            $id,
            [
                'viewed_role' => $userData['role'] ?? null,
                'has_sensitive_data' => !empty($userData['email']) || !empty($userData['phone']) || !empty($userData['address'])
            ]
        );

        echo json_encode([
            'success' => true,
            'data' => $userData,
        ]);
    } catch (Exception $e) {
        ApiServerError::respond('détail utilisateur ' . $id . ' user=' . $user['user_id'], $e, 'Impossible de charger ce profil. Réessayez plus tard.');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    CSRFMiddleware::handle();
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = [];
    }
    
    // Vérifier les permissions: propre profil, super_admin, lab modifiant son subaccount/preleveur, ou pro modifiant son patient
    $canEdit = ($id === $user['user_id']) || $user['role'] === 'super_admin';
    if (!$canEdit && $user['role'] === 'lab') {
        $targetLabId = $userModel->getLabId($id);
        $targetData = $userModel->getById($id, $user['user_id'], $user['role']);
        $targetRole = $targetData['role'] ?? '';
        if (in_array($targetRole, ['preleveur', 'subaccount'], true)) {
            if ($targetLabId === $user['user_id']) {
                $canEdit = true;
            } else {
                $config = require __DIR__ . '/../../config/database.php';
                $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']);
                $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options'] ?? []);
                $stmtSub = $pdo->prepare("SELECT id FROM profiles WHERE lab_id = ? AND role = 'subaccount'");
                $stmtSub->execute([$user['user_id']]);
                while ($row = $stmtSub->fetch(PDO::FETCH_ASSOC)) {
                    if (!empty($row['id']) && $row['id'] === $targetLabId) {
                        $canEdit = true;
                        break;
                    }
                }
            }
        } elseif ($targetRole === 'patient') {
            $canEdit = $userModel->canStaffEditPatientProfile($user['user_id'], $user['role'], $id);
        }
    }
    if (!$canEdit && in_array($user['role'], ['pro', 'nurse', 'subaccount', 'preleveur'], true)) {
        $canEdit = $userModel->canStaffEditPatientProfile($user['user_id'], $user['role'], $id);
    }
    // Patient reçu par un partage de fiche : la fiche se consulte, seul le soignant qui le suivait la modifie.
    if ($canEdit && $id !== $user['user_id'] && in_array($user['role'], ['pro', 'nurse'], true)) {
        require_once __DIR__ . '/../../lib/patient-share/PatientShareFollowUp.php';
        $config = require __DIR__ . '/../../config/database.php';
        $sharePdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']),
            $config['username'],
            $config['password'],
            $config['options'] ?? []
        );
        if (PatientShareFollowUp::isRestricted($sharePdo, (string) $user['user_id'], (string) $id)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'Fiche partagée : seul le soignant qui suit ce patient peut la modifier.',
                'code' => 'SHARED_PATIENT_READ_ONLY',
            ]);
            exit;
        }
    }
    if (!$canEdit) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error' => 'Vous ne pouvez modifier que votre propre profil ou les membres de votre laboratoire',
            'code' => 'FORBIDDEN',
        ]);
        exit;
    }

    if (($user['role'] ?? '') !== 'super_admin' && array_key_exists('prescription_generation_enabled', $input)) {
        unset($input['prescription_generation_enabled']);
    }
    if (($user['role'] ?? '') === 'super_admin' && array_key_exists('prescription_generation_enabled', $input)) {
        $targetForRx = $userModel->getById($id, $user['user_id'], $user['role']);
        $targetRoleForRx = $targetForRx['role'] ?? '';
        if (!in_array($targetRoleForRx, ['pro', 'nurse'], true)) {
            unset($input['prescription_generation_enabled']);
        }
    }

    if (array_key_exists('lab_id', $input)) {
        $newLabId = trim((string) ($input['lab_id'] ?? ''));
        try {
            ProfileLabAssignmentPolicy::assertCanAssign($userModel, $user['user_id'], $user['role'], $id, $newLabId !== '' ? $newLabId : null);
        } catch (ProfileLabAssignmentDenied $e) {
            http_response_code($e->httpStatus);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage(),
                'code' => $e->errorCode,
            ]);
            exit;
        }
    }
    
    try {
        $success = $userModel->update($id, $input, $user['user_id'], $user['role']);
        
        if ($success) {
            echo json_encode([
                'success' => true,
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Aucune donnée à mettre à jour',
                'code' => 'NO_UPDATE',
            ]);
        }
    } catch (InvalidArgumentException $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage(),
            'code' => 'VALIDATION_ERROR',
        ]);
    } catch (DomainException $e) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage(),
            'code' => 'FORBIDDEN',
        ]);
    } catch (Exception $e) {
        ApiServerError::respond('mise à jour utilisateur ' . $id . ' user=' . $user['user_id'], $e, 'La mise à jour du profil a échoué. Réessayez plus tard.');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // Supprimer: super_admin ou lab (ses subaccounts/preleveurs uniquement)
    
    // CSRF check
    $csrfMiddleware = new CSRFMiddleware();
    $csrfMiddleware->handle();
    
    if ($id === $user['user_id']) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Vous ne pouvez pas supprimer votre propre compte',
        ]);
        exit;
    }
    
    try {
        $success = $userModel->delete($id, $user['user_id'], $user['role']);
        
        if ($success) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'error' => 'Utilisateur non trouvé',
            ]);
        }
    } catch (DomainException $e) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage(),
            'code' => 'FORBIDDEN',
        ]);
    } catch (Exception $e) {
        ApiServerError::respond('suppression utilisateur ' . $id . ' user=' . $user['user_id'], $e, 'La suppression de l’utilisateur a échoué. Réessayez plus tard.');
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
}

