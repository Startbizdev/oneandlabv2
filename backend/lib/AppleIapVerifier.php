<?php

require_once __DIR__ . '/IapJwtHelper.php';

class AppleIapVerifier
{
    /** @var array */
    private $config;

    /** @var array */
    private $iapConfig;

    public function __construct(array $iapConfig)
    {
        $this->iapConfig = $iapConfig;
        $this->config = $iapConfig['apple'] ?? [];
    }

    /**
     * Valide un achat Apple et retourne les champs normalisés pour upsert.
     *
     * @return array{
     *   original_transaction_id: string,
     *   product_id: string,
     *   status: string,
     *   trial_ends_at: ?string,
     *   current_period_end: ?string
     * }
     */
    public function verifyPurchase(string $transactionId, ?string $signedTransaction = null): array
    {
        if (!empty($this->iapConfig['allow_unverified'])) {
            return $this->mockVerified($transactionId, $signedTransaction);
        }

        // La transaction signée envoyée par l'app n'est pas vérifiée ici : elle ne sert qu'à connaître l'identifiant.
        // Le statut vient toujours de l'API App Store Server (clé du serveur), jamais du client.
        if ($transactionId === '' && $signedTransaction) {
            $claimed = IapJwtHelper::decodeJwsPayload($signedTransaction);
            $transactionId = (string) ($claimed['transactionId'] ?? ($claimed['originalTransactionId'] ?? ''));
        }
        $payload = $transactionId !== '' ? $this->fetchTransactionFromApple($transactionId) : null;

        if (!$payload) {
            throw new RuntimeException('Transaction Apple introuvable ou invalide');
        }

        return $this->normalizeTransactionPayload($payload);
    }

    /**
     * Traite une notification App Store Server V2 (signedPayload JWS).
     */
    public function parseNotification(string $signedPayload): array
    {
        $payload = IapJwtHelper::decodeJwsPayload($signedPayload);
        if (!$payload) {
            throw new RuntimeException('Notification Apple invalide');
        }

        $notificationType = $payload['notificationType'] ?? '';
        $subtype = $payload['subtype'] ?? '';
        $data = $payload['data'] ?? [];
        $signedTx = $data['signedTransactionInfo'] ?? null;
        $txPayload = $signedTx ? IapJwtHelper::decodeJwsPayload($signedTx) : null;

        $originalTxId = $txPayload['originalTransactionId'] ?? ($txPayload['original_transaction_id'] ?? null);

        $status = 'active';
        if (in_array($notificationType, ['EXPIRED', 'REVOKE', 'REFUND'], true)) {
            $status = 'canceled';
        } elseif ($notificationType === 'DID_FAIL_TO_RENEW') {
            $status = 'past_due';
        } elseif (in_array($notificationType, ['DID_RENEW', 'SUBSCRIBED', 'OFFER_REDEEMED', 'RENEWAL_EXTENDED'], true)) {
            $status = 'active';
        } elseif ($notificationType === 'DID_CHANGE_RENEWAL_STATUS' && $subtype === 'AUTO_RENEW_DISABLED') {
            $status = 'active';
        }

        return [
            'original_transaction_id' => $originalTxId,
            'status' => $status,
            'notification_type' => $notificationType,
            'transaction' => $txPayload ? $this->normalizeTransactionPayload($txPayload) : null,
        ];
    }

    /**
     * Dernière transaction connue pour un originalTransactionId (resync admin/cron).
     */
    public function fetchLatestSubscriptionTransaction(string $originalTransactionId): ?array
    {
        if (empty($this->iapConfig['allow_unverified'])) {
            $json = $this->storeKitGet('/inApps/v1/subscriptions/' . rawurlencode($originalTransactionId));
            $items = $json['data'] ?? [];
            if (!is_array($items) || $items === []) {
                return null;
            }

            $lastSigned = null;
            foreach ($items as $item) {
                $signed = $item['lastTransactions'][0]['signedTransactionInfo'] ?? null;
                if ($signed) {
                    $lastSigned = $signed;
                }
            }

            if (!$lastSigned) {
                return null;
            }

            $payload = IapJwtHelper::decodeJwsPayload($lastSigned);

            return $payload && $this->isOwnBundle($payload) ? $this->normalizeTransactionPayload($payload) : null;
        }

        return null;
    }

    /** Exposé pour tests/simulations (payload décodé App Store). */
    public function normalizeTransactionForTest(array $payload): array
    {
        return $this->normalizeTransactionPayload($payload);
    }

    private function fetchTransactionFromApple(string $transactionId): ?array
    {
        $json = $this->storeKitGet('/inApps/v1/transactions/' . rawurlencode($transactionId));
        $signed = $json['signedTransactionInfo'] ?? null;
        if (!$signed) {
            return null;
        }

        $payload = IapJwtHelper::decodeJwsPayload($signed);

        return $payload && $this->isOwnBundle($payload) ? $payload : null;
    }

    /**
     * Appel à l'API App Store Server (réponse obtenue avec la clé du serveur, donc de confiance).
     * Production d'abord, puis bac à sable : les achats TestFlight / comptes de test n'existent que là.
     *
     * @return array<string, mixed>|null
     */
    private function storeKitGet(string $path): ?array
    {
        $token = $this->createAppStoreJwt();
        $bases = ($this->config['environment'] ?? 'production') === 'sandbox'
            ? ['https://api.storekit-sandbox.itunes.apple.com']
            : ['https://api.storekit.itunes.apple.com', 'https://api.storekit-sandbox.itunes.apple.com'];
        foreach ($bases as $base) {
            $response = $this->httpGet($base . $path, ['Authorization: Bearer ' . $token]);
            if ($response) {
                $json = json_decode($response, true);
                if (is_array($json)) {
                    return $json;
                }
            }
        }

        return null;
    }

    /** Une transaction d'une autre app (autre bundle) n'active jamais un abonnement Cary. */
    private function isOwnBundle(array $payload): bool
    {
        $expected = (string) ($this->config['bundle_id'] ?? '');
        $actual = (string) ($payload['bundleId'] ?? '');

        return $expected === '' || $actual === '' || $actual === $expected;
    }

    private function createAppStoreJwt(): string
    {
        $issuer = $this->config['issuer_id'] ?? '';
        $keyId = $this->config['key_id'] ?? '';
        $privateKey = $this->config['private_key'] ?? '';
        $bundleId = $this->config['bundle_id'] ?? '';

        if (!$issuer || !$keyId || !$privateKey) {
            throw new RuntimeException('Configuration Apple IAP incomplète (issuer, key_id, private_key)');
        }

        $now = time();

        return IapJwtHelper::signEs256([
            'iss' => $issuer,
            'iat' => $now,
            'exp' => $now + 3600,
            'aud' => 'appstoreconnect-v1',
            'bid' => $bundleId,
        ], $privateKey, $keyId);
    }

    private function normalizeTransactionPayload(array $payload): array
    {
        $productId = $payload['productId'] ?? ($payload['product_id'] ?? '');
        $originalTx = $payload['originalTransactionId']
            ?? ($payload['original_transaction_id'] ?? ($payload['transactionId'] ?? ''));

        $expiresMs = $payload['expiresDate'] ?? ($payload['expires_date_ms'] ?? null);
        $periodEnd = null;
        if ($expiresMs) {
            $ts = is_numeric($expiresMs) ? (int) floor(((int) $expiresMs) / 1000) : strtotime((string) $expiresMs);
            if ($ts) {
                $periodEnd = date('Y-m-d H:i:s', $ts);
            }
        }

        $offerType = $payload['offerType'] ?? null;
        $inTrial = ($offerType === 1 || ($payload['isTrialPeriod'] ?? false))
            && $periodEnd
            && strtotime($periodEnd) >= time();
        $trialEnds = $inTrial ? $periodEnd : null;

        $revocationDate = $payload['revocationDate'] ?? null;
        $status = 'active';
        if ($revocationDate) {
            $status = 'canceled';
        } elseif ($periodEnd && strtotime($periodEnd) < time()) {
            $status = 'canceled';
        } elseif ($inTrial) {
            $status = 'trialing';
        }

        return [
            'original_transaction_id' => (string) $originalTx,
            'product_id' => (string) $productId,
            'status' => $status,
            'trial_ends_at' => $trialEnds,
            'current_period_end' => $periodEnd,
        ];
    }

    private function mockVerified(string $transactionId, ?string $signedTransaction = null): array
    {
        $productId = $this->iapConfig['product_id'] ?? 'cary.pro.monthly';
        if ($signedTransaction) {
            $payload = IapJwtHelper::decodeJwsPayload($signedTransaction);
            if (!empty($payload['productId'])) {
                $productId = (string) $payload['productId'];
            } elseif (!empty($payload['product_id'])) {
                $productId = (string) $payload['product_id'];
            }
        }

        return [
            'original_transaction_id' => 'dev-' . $transactionId,
            'product_id' => $productId,
            'status' => 'active',
            'trial_ends_at' => null,
            'current_period_end' => date('Y-m-d H:i:s', strtotime('+30 days')),
        ];
    }

    private function httpGet(string $url, array $headers = []): ?string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code < 200 || $code >= 300 || $body === false) {
            error_log('Apple IAP API error HTTP ' . $code . ' for ' . $url);

            return null;
        }

        return $body;
    }
}
