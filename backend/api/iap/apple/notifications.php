<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
    exit;
}

$ctx = iapBootstrap();
$body = iapReadJsonBody();
$signedPayload = trim((string) ($body['signedPayload'] ?? ''));

if (!$signedPayload) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'signedPayload requis']);
    exit;
}

try {
    $verifier = new AppleIapVerifier($ctx['iapConfig']);
    $parsed = $verifier->parseNotification($signedPayload);

    /** @var SubscriptionService $service */
    $service = $ctx['subscriptionService'];
    $originalTx = $parsed['original_transaction_id'] ?? null;

    if ($originalTx) {
        $stmt = $ctx['pdo']->prepare(
            'SELECT user_id, store_product_id FROM subscriptions WHERE store_original_transaction_id = ? LIMIT 1'
        );
        $stmt->execute([(string) $originalTx]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            // La notification n'est pas vérifiée : elle sert seulement de signal. Le statut appliqué est celui
            // que renvoie l'API App Store Server (clé du serveur), une notification forgée ne change donc rien.
            $tx = empty($ctx['iapConfig']['allow_unverified'])
                ? $verifier->fetchLatestSubscriptionTransaction((string) $originalTx)
                : ($parsed['transaction'] ?? null);
            if ($tx) {
                $service->upsertStoreSubscription(
                    $row['user_id'],
                    'apple',
                    $tx['product_id'] ?: (string) ($row['store_product_id'] ?? ''),
                    (string) $originalTx,
                    $tx['status'],
                    $tx['trial_ends_at'],
                    $tx['current_period_end']
                );
            }
        }
    }

    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    error_log('iap/apple/notifications: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'notification_failed']);
}
