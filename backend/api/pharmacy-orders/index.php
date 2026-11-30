<?php

declare(strict_types=1);

require_once __DIR__ . '/../pharmacy/_helpers.php';
require_once __DIR__ . '/../../lib/NotificationService.php';
require_once __DIR__ . '/../../lib/pharmacy/PharmacyNotificationHelper.php';
require_once __DIR__ . '/../../lib/ApiServerError.php';
require_once __DIR__ . '/../../lib/Validation.php';

[$user, $db, $moduleConfig, $orderService] = pharmacyApiBootstrap(['GET', 'POST', 'OPTIONS']);
$notifications = new NotificationService();
$pharmacyNotify = new PharmacyNotificationHelper($db);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $scope = isset($_GET['scope']) ? trim((string) $_GET['scope']) : 'sent';
    $segment = isset($_GET['segment']) ? trim((string) $_GET['segment']) : null;
    if ($segment === '') {
        $segment = null;
    }
    $search = isset($_GET['q']) ? trim((string) $_GET['q']) : null;
    if ($scope === 'patient_file') {
        // Fiche patient côté soignant : commandes du dossier (titulaire ou proche) dont il est partie.
        $patientId = trim((string) ($_GET['patient_id'] ?? ''));
        if (!in_array((string) ($user['role'] ?? ''), ['pro', 'nurse', 'lab', 'subaccount', 'preleveur', 'super_admin'], true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Accès refusé']);
            exit;
        }
        if ($patientId === '' || !Validation::uuid($patientId)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'patient_id invalide']);
            exit;
        }
        // Fiche titulaire ouverte sur un proche (relative_id) : le dossier est celui du proche.
        $relativeId = trim((string) ($_GET['relative_id'] ?? ''));
        if ($relativeId !== '') {
            $owned = $db->prepare('SELECT 1 FROM patient_relatives WHERE id = ? AND patient_id = ? LIMIT 1');
            $owned->execute([$relativeId, $patientId]);
            if (!Validation::uuid($relativeId) || !$owned->fetchColumn()) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'relative_id invalide']);
                exit;
            }
            $patientId = (string) MedicalDocumentAccess::subjectDossierId($db, $patientId, $relativeId);
        }
        $result = $orderService->listForPatientFile(
            $user,
            $patientId,
            (int) ($_GET['page'] ?? 1),
            (int) ($_GET['limit'] ?? 20)
        );
        echo json_encode(['success' => true, 'data' => $result['data'], 'pagination' => $result['pagination']]);
        exit;
    }
    if (($user['role'] ?? '') === 'super_admin' && $scope === 'all') {
        $orders = $orderService->listForUser($user, 'all', $segment, $search);
        $listScope = 'all';
    } elseif ($scope === 'patient') {
        if (($user['role'] ?? '') !== 'patient') {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Accès refusé']);
            exit;
        }
        $orders = $orderService->listForUser($user, 'patient', $segment, $search);
        $listScope = 'patient';
    } elseif ($scope === 'received') {
        $config = $moduleConfig->getConfig();
        if (!PharmacyModuleConfig::canReceive($user, $config) && ($user['role'] ?? '') !== 'super_admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Accès refusé']);
            exit;
        }
        $orders = $orderService->listForUser($user, 'received', $segment, $search);
        $listScope = 'received';
    } else {
        $orders = $orderService->listForUser($user, 'sent', $segment, $search);
        $listScope = 'sent';
    }
    echo json_encode([
        'success' => true,
        'data' => $orders,
        'counts' => $orderService->segmentCounts($user, $listScope),
    ]);
    exit;
}

if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input') ?: '{}', true);
    if (!is_array($body)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'JSON invalide']);
        exit;
    }
    try {
        ['order' => $order, 'notify' => $notify] = $orderService->create($user, $body);
        if ($notify) {
            $notifications->createNotification(
                (string) $order['pharmacy_id'],
                'pharmacy_order_created',
                'Nouvelle commande pharmacie',
                'Une ordonnance vous a été transmise.',
                ['pharmacy_order_id' => $order['id'], 'pharmacy_order_side' => PharmacyOrderNotifier::SIDE_RECEIVED],
            );
            $pharmacyNotify->maybeSendOrderEmail(
                (string) $order['pharmacy_id'],
                'Nouvelle commande pharmacie',
                'Une ordonnance vous a été transmise sur Cary.',
                '/pro/commandes-recues/' . $order['id'],
            );
            $orderService->markCreationResponseCompleted($user, $body);
        }
        echo json_encode(['success' => true, 'data' => $order]);
    } catch (AppointmentCreationConflict $e) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'error' => 'Cette commande a déjà été envoyée avec des informations différentes. Consultez vos commandes avant de recommencer.',
            'code' => 'CREATION_REQUEST_CONFLICT',
        ]);
    } catch (InvalidArgumentException $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    } catch (PDOException $e) {
        ApiServerError::respond('création commande pharmacie user=' . ($user['user_id'] ?? ''), $e, 'La commande n’a pas pu être envoyée. Réessayez plus tard.');
    } catch (RuntimeException $e) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
