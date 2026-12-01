<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/AppleIapVerifier.php';

/**
 * Achats Apple : la transaction signée envoyée par l'app n'est jamais crue telle quelle.
 * Sans réponse de l'API App Store Server, aucun abonnement n'est activé.
 */
final class AppleIapVerifierTrustTest extends TestCase
{
    private function forgedJws(array $payload): string
    {
        $b64 = static fn (string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');

        return $b64('{"alg":"ES256"}') . '.' . $b64((string) json_encode($payload)) . '.c2lnbmF0dXJl';
    }

    public function testForgedClientTransactionIsRejectedWhenAppleCannotConfirmIt(): void
    {
        // Clé serveur absente : l'API Apple ne peut pas confirmer, la transaction forgée doit être refusée.
        $verifier = new AppleIapVerifier([
            'allow_unverified' => false,
            'apple' => ['issuer_id' => '', 'key_id' => '', 'private_key' => '', 'bundle_id' => 'com.carybioapp.app'],
        ]);
        $forged = $this->forgedJws([
            'transactionId' => '2000000999999999',
            'originalTransactionId' => '2000000999999999',
            'productId' => 'cary.pro.monthly',
            'bundleId' => 'com.carybioapp.app',
            'expiresDate' => (time() + 365 * 86400) * 1000,
        ]);

        $this->expectException(RuntimeException::class);
        $verifier->verifyPurchase('', $forged);
    }

    public function testUnverifiedModeStillUsesTheMockForLocalDevelopment(): void
    {
        $verifier = new AppleIapVerifier(['allow_unverified' => true, 'apple' => []]);
        $result = $verifier->verifyPurchase('tx-local-dev');

        $this->assertArrayHasKey('status', $result);
    }
}
