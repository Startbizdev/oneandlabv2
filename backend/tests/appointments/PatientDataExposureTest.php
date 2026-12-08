<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/ExpoPushService.php';
require_once __DIR__ . '/../../lib/NurseInviteService.php';

/**
 * Ce qui sort de nos serveurs (push Expo, SMS) ne contient ni nom, ni adresse, ni formulaire, ni extrait de message.
 */
final class PatientDataExposureTest extends TestCase
{
    public function testPushDataKeepsOnlyIdentifiersAndNavigationKeys(): void
    {
        $data = ExpoPushService::pushData([
            'appointment_id' => 'a1',
            'appointment_ids' => ['a1', 'a2'],
            'notification_id' => 'n1',
            'pharmacy_order_side' => 'sent',
            'scope' => 'series',
            'patient_name' => 'Jean Dupont',
            'address' => '12 rue Bouès, 13003 Marseille',
            'form_data' => ['first_name' => 'Jean'],
            'care_type' => 'Pansement',
            'scheduled_at' => '2026-12-08 09:00:00',
            'cancellation_comment' => 'texte libre',
        ]);

        $this->assertSame(
            ['appointment_id', 'appointment_ids', 'notification_id', 'pharmacy_order_side', 'scope'],
            array_keys($data)
        );
    }

    public function testMessagePushNeverCarriesTheExcerpt(): void
    {
        $this->assertSame('Ouvrez Cary pour lire le message.', ExpoPushService::pushBody('conversation_message', 'Marie : glycémie à 3 g/L'));
        $this->assertSame('Ouvrez Cary pour lire le message.', ExpoPushService::pushBody('pharmacy_order_message', 'Marie : ordonnance'));
        $this->assertSame('Confirmé · 23 mai', ExpoPushService::pushBody('appointment_confirmed', 'Confirmé · 23 mai'));
    }

    public function testInviteSmsDoesNotNamePatient(): void
    {
        $sms = NurseInviteService::buildInviteSmsBody('Shany A.', 'Robert Martin', 'https://cary.bio/p/rdv/x');

        $this->assertStringNotContainsString('Robert', $sms);
        $this->assertStringNotContainsString('Martin', $sms);
        $this->assertStringContainsString('pour un patient', $sms);
    }
}
