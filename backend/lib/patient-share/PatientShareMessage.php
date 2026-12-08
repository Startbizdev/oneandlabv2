<?php

declare(strict_types=1);

require_once __DIR__ . '/PatientShareProfiles.php';

/**
 * Message WhatsApp pré-rempli d'un partage, ouvert sur le téléphone du soignant (lien wa.me, sans API).
 *
 * Règles strictes (cahier des charges, fonctionnalité 6) :
 * - fiche : prénom du patient (jamais le nom), âge, secteur ; rien d'autre ;
 * - demande d'avis : spécialité, motif court, urgence, photo oui/non ; ni nom ni prénom du patient ;
 * - aucune donnée médicale ni photo ; le détail libre du motif « Autre » n'est jamais repris.
 */
final class PatientShareMessage
{
    private const URGENCY_TEXT = ['none' => 'Non urgent', '48h' => 'À traiter sous 48 h', 'urgent' => 'Urgent'];

    /**
     * @param array{first_name: string, age: ?int, sector: string} $patient
     */
    public static function record(string $salutation, string $sharer, array $patient, string $url): string
    {
        $who = trim($patient['first_name']) !== '' ? trim($patient['first_name']) : 'Patient';
        if ($patient['age'] !== null) {
            $who .= ', ' . $patient['age'] . ' ans';
        }
        $lines = [
            $salutation . ',',
            '',
            $sharer . ', souhaite partager avec vous la fiche d’un patient via Cary.',
            '',
            'Patient : ' . $who . '.',
        ];
        if (trim($patient['sector']) !== '') {
            $lines[] = 'Secteur : ' . trim($patient['sector']) . '.';
        }

        return implode("\n", [
            ...$lines,
            '',
            'Pour des raisons de confidentialité, la fiche est accessible uniquement après connexion :',
            $url,
            '',
            'Lien personnel, valable 7 jours.',
        ]);
    }

    /**
     * @param array{reason_label: string, urgency: string, has_photo: bool} $opinion
     */
    public static function opinion(string $salutation, string $sharer, string $speciality, array $opinion, string $url): string
    {
        return implode("\n", [
            $salutation . ',',
            '',
            $sharer . ', sollicite votre avis pour un patient suivi à domicile, via Cary.',
            '',
            'Spécialité : ' . $speciality . '.',
            'Motif : ' . $opinion['reason_label'] . '.',
            'Urgence : ' . (self::URGENCY_TEXT[$opinion['urgency']] ?? self::URGENCY_TEXT['none']) . '.',
            'Photo jointe : ' . ($opinion['has_photo'] ? 'Oui (visible après connexion)' : 'Non') . '.',
            '',
            'Pour des raisons de confidentialité, la demande est accessible uniquement après connexion :',
            $url,
            '',
            'Lien personnel, valable 7 jours.',
        ]);
    }

    /** Lien wa.me vers le numéro saisi (format international sans « + »), message encodé. */
    public static function whatsappUrl(string $phoneDigits10, string $text): string
    {
        $international = '33' . substr($phoneDigits10, 1);

        return 'https://wa.me/' . $international . '?text=' . rawurlencode($text);
    }

    public static function webBase(): string
    {
        return rtrim((string) ($_ENV['FRONTEND_URL'] ?? 'https://cary.bio'), '/');
    }
}
