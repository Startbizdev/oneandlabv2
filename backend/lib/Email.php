<?php

/**
 * Classe d'envoi d'emails via SMTP (IONOS / Cary)
 * Template de base minimal (Stripe/Linear/Notion) avec logo.
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/ProfessionalAppointmentLinks.php';
require_once __DIR__ . '/AvailabilityTimeLabel.php';

class Email
{
    private string $smtpHost;
    private int $smtpPort;
    private string $smtpUser;
    private string $smtpPass;
    private bool $smtpSecure;
    private string $fromEmail;
    private string $fromName;

    public function __construct()
    {
        $this->smtpHost = trim((string) ($_ENV['SMTP_HOST'] ?? ''));
        $this->smtpPort = (int) ($_ENV['SMTP_PORT'] ?? 465);
        $this->smtpUser = $_ENV['SMTP_USER'] ?? '';
        $this->smtpPass = $_ENV['SMTP_PASS'] ?? '';
        $this->smtpSecure = filter_var($_ENV['SMTP_SECURE'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
        $this->fromEmail = $_ENV['EMAIL_FROM'] ?? $_ENV['SMTP_FROM_EMAIL'] ?? 'noreply@oneandlab.fr';
        $this->fromName = $_ENV['SMTP_FROM_NAME'] ?? 'Cary';
    }

    /**
     * Envoie un email via SMTP
     * @param string|null $replyToEmail Si fourni, définit Reply-To (ex. formulaire contact)
     * @param string|null $replyToName Nom pour Reply-To
     */
    public function send(
        string $to,
        string $subject,
        string $body,
        bool $isHTML = true,
        ?string $replyToEmail = null,
        ?string $replyToName = null
    ): bool {
        if ($this->smtpHost === '') {
            error_log('Email::send refused to=' . $to . ' subject=' . $subject . ' error=SMTP_HOST not configured');
            return false;
        }
        try {
            $mail = new PHPMailer(true);
            
            // Configuration SMTP
            $mail->isSMTP();
            $mail->Host = $this->smtpHost;
            $mail->SMTPAuth = true;
            $mail->Username = $this->smtpUser;
            $mail->Password = $this->smtpPass;
            $mail->Port = $this->smtpPort;
            
            // Configuration de la sécurité
            if ($this->smtpSecure) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // SSL
            } else {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // TLS
            }

            // Options de débogage (désactivé en production)
            $mail->SMTPDebug = 0;
            $mail->Timeout = (int) ($_ENV['SMTP_TIMEOUT_SECONDS'] ?? 15);
            $mail->SMTPKeepAlive = false;
            // Connexion SMTP plus réactive (IONOS peut être lent sans limite explicite).
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
                'socket' => [
                    'bindto' => '0:0',
                ],
            ];
            
            // Expéditeur
            $mail->setFrom($this->fromEmail, $this->fromName);
            if ($replyToEmail !== null && $replyToEmail !== '') {
                $mail->addReplyTo($replyToEmail, $replyToName ?? $replyToEmail);
            } else {
                $mail->addReplyTo($this->fromEmail, $this->fromName);
            }
            
            // Destinataire
            $mail->addAddress($to);
            
            // Contenu
            $mail->isHTML($isHTML);
            $mail->Subject = $subject;
            $mail->Body = $body;
            if ($isHTML) $mail->AltBody = self::plainTextFromHtml($body);
            $mail->CharSet = 'UTF-8';
            
            // Envoi
            return $mail->send();
        } catch (Exception $e) {
            error_log('Email::send failed to=' . $to . ' subject=' . $subject . ' error=' . $e->getMessage());
            return false;
        }
    }

    /**
     * Formate date + créneau pour les emails (format français, créneau au lieu de l'heure)
     * @param string|null $scheduledAt ISO datetime
     * @param array|null $formData form_data avec availability (JSON string ou array)
     * @return string ex: "05/03/2025 – Toute la journée" ou "05/03/2025 – 9h - 11h"
     */
    private function formatDateAndCreneau(?string $scheduledAt, ?array $formData): string
    {
        $datePart = '';
        if ($scheduledAt) {
            try {
                $dt = new DateTime($scheduledAt);
                $datePart = $dt->format('d/m/Y');
            } catch (Exception $e) {
                $datePart = $scheduledAt;
            }
        }
        $creneauPart = 'Toute la journée';
        $availability = $formData['availability'] ?? null;
        if ($availability) {
            $av = is_string($availability) ? json_decode($availability, true) : $availability;
            if (is_array($av)) {
                if (($av['type'] ?? '') === 'all_day') {
                    $creneauPart = 'Toute la journée';
                } elseif (($av['type'] ?? '') === 'custom' && !empty($av['range']) && is_array($av['range']) && count($av['range']) >= 2) {
                    $creneauPart = AvailabilityTimeLabel::range($av['range']);
                }
            }
        }
        if ($datePart && $creneauPart) {
            return $datePart . ' – ' . $creneauPart;
        }
        return $datePart ?: $creneauPart;
    }

    /** Cary primary; the former default blue is migrated to the current identity. */
    private function emailBrandPrimary(): string
    {
        $c = $_ENV['EMAIL_BRAND_PRIMARY'] ?? '';
        return preg_match('/^#[0-9a-f]{6}$/i', $c) && strtolower($c) !== '#2563eb' ? $c : '#1CC7B5';
    }

    private function emailText(): string
    {
        return '#123C36';
    }

    private function emailMuted(): string
    {
        return '#526863';
    }

    private function emailPageBg(): string
    {
        return '#F3F7F5';
    }

    private function emailCardBorder(): string
    {
        return '#DFEAE5';
    }

    /** Logo Cary servi depuis le frontend public (aligné site / app). */
    private const DEFAULT_EMAIL_LOGO_PATH = '/images/logo-cary.png';

    private function logoSrc(): string
    {
        $custom = trim((string) ($_ENV['EMAIL_LOGO_URL'] ?? ''));
        if ($custom !== '') {
            $legacyNeedles = ['onelogo.png', 'logo-email.png', 'oneandlab.png', '/images/one'];
            foreach ($legacyNeedles as $needle) {
                if (stripos($custom, $needle) !== false) {
                    $custom = '';
                    break;
                }
            }
            if ($custom !== '') {
                return $custom;
            }
        }
        $base = rtrim((string) ($_ENV['FRONTEND_URL'] ?? 'https://cary.bio'), '/');

        return $base . self::DEFAULT_EMAIL_LOGO_PATH;
    }

    private function escapeHtml(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** Largeur logo (px) — évite l’étirement : width fixe + height:auto */
    private function emailLogoMaxWidth(): int
    {
        $w = (int) ($_ENV['EMAIL_LOGO_MAX_WIDTH'] ?? 112);
        return $w >= 80 && $w <= 280 ? $w : 112;
    }

    /**
     * Bloc logo : table + img compatible Outlook / Gmail (pas de height fixe qui déforme).
     */
    private function emailLogoBlock(): string
    {
        $src = $this->escapeHtml($this->logoSrc());
        $w = $this->emailLogoMaxWidth();
        return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 24px 0;"><tr><td>'
            . '<img src="' . $src . '" alt="Cary" width="' . $w . '" style="display:block;max-width:' . $w . 'px;width:' . $w . 'px;height:auto;border:0;outline:none;text-decoration:none;" />'
            . '</td></tr></table>';
    }

    /**
     * CTA principal (fond plein, tables pour clients mail).
     */
    private function emailPrimaryCta(string $url, string $label): string
    {
        $primary = $this->emailBrandPrimary();
        $u = $this->escapeHtml($url);
        $l = $this->escapeHtml($label);
        return '<table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:28px 0 0 0;"><tr><td align="left">'
            . '<table role="presentation" cellspacing="0" cellpadding="0" border="0"><tr>'
            . '<td align="center" bgcolor="' . $this->escapeHtml($primary) . '" style="border-radius:12px;mso-padding-alt:17px 26px;">'
            . '<a href="' . $u . '" target="_blank" rel="noopener noreferrer" style="display:inline-block;padding:17px 26px;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,\'Helvetica Neue\',Arial,sans-serif;font-size:16px;font-weight:700;line-height:1.25;color:#123C36;text-decoration:none;border-radius:12px;mso-padding-alt:0;text-align:center;">' . $l . '</a>'
            . '</td></tr></table></td></tr></table>';
    }

    /**
     * Lien d’action secondaire (sous le bouton).
     */
    private function emailSecondaryCta(string $url, string $label): string
    {
        $muted = $this->emailMuted();
        return '<p style="margin:18px 0 0 0;font-size:14px;line-height:1.5;color:' . $this->escapeHtml($muted) . ';font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;">'
            . '<a href="' . $this->escapeHtml($url) . '" target="_blank" rel="noopener noreferrer" style="color:#126B5E;text-decoration:underline;font-weight:500;">' . $this->escapeHtml($label) . '</a>'
            . '</p>';
    }

    /**
     * Enveloppe document : tables, preheader, carte bordure + accent (style Linear / Stripe).
     */
    private function emailWrap(string $preheader, string $cardInnerHtml): string
    {
        $bg = $this->emailPageBg();
        $primary = $this->emailBrandPrimary();
        $logo = $this->emailLogoBlock();
        $pre = $this->escapeHtml($preheader);
        $base = $this->escapeHtml(rtrim((string) ($_ENV['FRONTEND_URL'] ?? 'https://cary.bio'), '/'));
        return '<!DOCTYPE html>
<html lang="fr" xmlns="http://www.w3.org/1999/xhtml"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="x-apple-disable-message-reformatting"><meta name="color-scheme" content="light">
<title>Cary — Vos soins, simplement</title>
<style>body,table,td,a{-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%}table{border-spacing:0}img{border:0;max-width:100%}a{word-break:break-word}p{overflow-wrap:anywhere}@media(max-width:600px){.email-outer{padding:20px 12px!important}.email-content{padding:28px 22px!important}h1{font-size:28px!important}.email-footer{padding:24px 12px!important}}</style>
<!--[if mso]><style>table{border-collapse:collapse}body,table,td,a{font-family:Arial,sans-serif!important}</style><![endif]-->
</head><body style="margin:0;padding:0;background:' . $bg . ';word-spacing:normal;">
<div aria-hidden="true" style="display:none;max-height:0;max-width:0;overflow:hidden;opacity:0;font-size:1px;line-height:1px;mso-hide:all;">' . $pre . '</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . $bg . '"><tr><td class="email-outer" align="center" style="padding:40px 16px;">
<!--[if mso]><table role="presentation" width="600" align="center"><tr><td><![endif]-->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;">
<tr><td style="padding:0 8px 4px;">' . $logo . '</td></tr>
<tr><td bgcolor="#FFFFFF" style="background:#FFFFFF;border:1px solid #DFEAE5;border-radius:24px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="email-content" style="padding:40px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.65;color:#123C36;overflow-wrap:anywhere;word-break:break-word;">
<p style="margin:0 0 20px;font-size:11px;line-height:1.4;font-weight:700;letter-spacing:2px;color:#126B5E;">VOTRE ESPACE CARY</p>
' . $cardInnerHtml . '
</td></tr><tr><td style="padding:0 40px 32px;"><table role="presentation" width="48" cellpadding="0" cellspacing="0" border="0"><tr><td height="4" bgcolor="' . $primary . '" style="height:4px;line-height:4px;border-radius:2px;">&nbsp;</td></tr></table></td></tr></table>
</td></tr>
<tr><td class="email-footer" style="padding:26px 24px 8px;font-family:Arial,Helvetica,sans-serif;text-align:center;font-size:12px;line-height:1.7;color:#526863;">
<p style="margin:0 0 8px;font-size:14px;font-weight:700;color:#123C36;">Vos soins, simplement.</p>
<p style="margin:0 0 12px;">Prélèvements et soins infirmiers à domicile.</p>
<p style="margin:0;"><a href="' . $base . '/contact" style="display:inline-block;padding:8px;color:#126B5E;text-decoration:underline;">Besoin d’aide ?</a> &nbsp;·&nbsp; <a href="' . $base . '" style="display:inline-block;padding:8px;color:#126B5E;text-decoration:underline;">cary.bio</a></p>
</td></tr></table>
<!--[if mso]></td></tr></table><![endif]-->
</td></tr></table></body></html>';
    }

    public static function plainTextFromHtml(string $html): string
    {
        $html = preg_replace('~<(head|style|script)\b[^>]*>.*?</\1>~is', '', $html);
        $html = preg_replace('~<div\b[^>]*aria-hidden="true"[^>]*>.*?</div>~is', '', $html);
        $html = preg_replace_callback('~<a\b[^>]*href="([^"]+)"[^>]*>(.*?)</a>~is', static function ($match) {
            return strip_tags($match[2]) . ' : ' . $match[1];
        }, $html);
        $html = preg_replace('~<br\s*/?>|</(?:p|h[1-6]|tr|div|table)>~i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[^\S\r\n]+/u', ' ', $text);
        return trim(preg_replace('/\n[ \t]*\n(?:[ \t]*\n)+/', "\n\n", $text));
    }

    /**
     * Corps message interne (formulaire contact → équipe).
     */
    public function buildStaffInquiryBody(string $title, string $innerHtml): string
    {
        return $this->buildStaffAlertBody($title, $innerHtml);
    }

    /**
     * Alertes internes admin (même base visuelle que le formulaire contact, CTA optionnel).
     *
     * @param array{preheader?:string,ctaUrl?:string,ctaLabel?:string} $options
     */
    public function buildStaffAlertBody(string $title, string $innerHtml, array $options = []): string
    {
        $preheader = (string) ($options['preheader'] ?? $title);
        $h1 = '<h1 style="margin:0 0 18px 0;font-size:30px;font-weight:700;line-height:1.15;letter-spacing:-0.035em;color:' . $this->emailText() . ';">' . $this->escapeHtml($title) . '</h1>';
        $block = '<div style="font-size:16px;line-height:1.65;color:' . $this->emailMuted() . ';">' . $innerHtml . '</div>';
        $ctaUrl = (string) ($options['ctaUrl'] ?? '');
        $ctaLabel = (string) ($options['ctaLabel'] ?? '');
        $ctaBlock = ($ctaUrl !== '' && $ctaLabel !== '') ? $this->emailPrimaryCta($ctaUrl, $ctaLabel) : '';

        return $this->emailWrap($preheader, $h1 . $block . $ctaBlock);
    }

    /**
     * Encadré détails pour alertes équipe (RDV, inscription, etc.).
     *
     * @param array<string, string|null> $lines
     */
    public function staffDetailBox(array $lines): string
    {
        $inner = '';
        foreach ($lines as $label => $value) {
            $v = trim((string) $value);
            if ($v === '') {
                continue;
            }
            $inner .= '<p style="margin:0 0 8px 0;"><strong>' . $this->escapeHtml((string) $label) . ' :</strong> '
                . $this->escapeHtml($v) . '</p>';
        }
        if ($inner === '') {
            return '';
        }

        return $this->emailInfoBox($inner);
    }

    /**
     * @param array{preheader?:string,ctaUrl?:string,ctaLabel?:string} $options
     */
    public function sendStaffAlert(string $to, string $subject, string $title, string $innerHtml, array $options = []): bool
    {
        $body = $this->buildStaffAlertBody($title, $innerHtml, $options);

        return $this->send($to, $subject, $body, true);
    }

    /**
     * Encadré infos (détails RDV, etc.).
     */
    private function emailInfoBox(string $innerHtml): string
    {
        $primary = $this->emailBrandPrimary();
        return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:18px 0;"><tr><td style="background:#F0F8F5;border:1px solid #D8EBE3;border-top:3px solid ' . $primary . ';border-radius:14px;padding:20px;font-size:15px;line-height:1.55;color:#234D45;">' . $innerHtml . '</td></tr></table>';
    }

    private function emailOtpCodeBlock(string $otp): string
    {
        return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:18px 0;"><tr><td align="center" style="background:#E5F8F1;border:1px solid #C4EADF;border-radius:16px;padding:26px 12px;">'
            . '<span style="font-family:ui-monospace,\'SF Mono\',Menlo,Consolas,monospace;font-size:34px;font-weight:700;letter-spacing:0.18em;color:' . $this->emailText() . ';">' . $this->escapeHtml($otp) . '</span>'
            . '</td></tr></table>';
    }

    private function emailWarningBox(string $innerHtml): string
    {
        return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:18px 0;"><tr><td style="background:#fffbeb;border:1px solid #fde68a;border-left:4px solid #ca8a04;border-radius:14px;padding:20px;font-size:15px;line-height:1.55;color:#422006;">' . $innerHtml . '</td></tr></table>';
    }

    private function emailAlertBox(string $innerHtml): string
    {
        return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:18px 0;"><tr><td style="background:#fef2f2;border:1px solid #fecaca;border-left:4px solid #dc2626;border-radius:14px;padding:20px;font-size:15px;line-height:1.55;color:#450a0a;">' . $innerHtml . '</td></tr></table>';
    }

    /**
     * Template de base transactionnel : logo, titre, corps, CTA(s).
     * Options : title, preheader, ctaUrl, ctaLabel, ctaSecondaryUrl, ctaSecondaryLabel
     */
    private function baseLayout(string $content, array $options = []): string
    {
        $title = $options['title'] ?? 'Cary';
        $preheader = $options['preheader'] ?? '';
        $ctaUrl = $options['ctaUrl'] ?? '';
        $ctaLabel = $options['ctaLabel'] ?? '';
        $cta2Url = $options['ctaSecondaryUrl'] ?? '';
        $cta2Label = $options['ctaSecondaryLabel'] ?? '';

        $h1 = '<h1 style="margin:0 0 18px 0;font-size:30px;font-weight:700;line-height:1.15;letter-spacing:-0.035em;color:' . $this->emailText() . ';">' . $this->escapeHtml($title) . '</h1>';
        $bodyWrap = '<div style="font-size:16px;line-height:1.65;color:' . $this->emailMuted() . ';">' . $content . '</div>';

        $ctaBlock = '';
        if ($ctaUrl !== '' && $ctaLabel !== '') {
            $ctaBlock .= $this->emailPrimaryCta($ctaUrl, $ctaLabel);
        }
        if ($cta2Url !== '' && $cta2Label !== '' && $cta2Url !== $ctaUrl) {
            $ctaBlock .= $this->emailSecondaryCta($cta2Url, $cta2Label);
        }

        return $this->emailWrap($preheader, $h1 . $bodyWrap . $ctaBlock);
    }

    public function sendWelcome(string $to, array $p): bool
    {
        $content = '<p style="margin:0 0 14px 0;">Vos soins, plus simplement.</p><p style="margin:0 0 14px 0;">Prenez rendez-vous à domicile et retrouvez vos soins et vos documents au même endroit.</p>';
        $baseUrl = $_ENV['FRONTEND_URL'] ?? 'https://cary.bio';
        $body = $this->baseLayout($content, [
            'title' => 'Bienvenue chez Cary.',
            'preheader' => 'Votre compte Cary est prêt. Accédez à votre espace.',
            'ctaUrl' => $baseUrl . '/patient',
            'ctaLabel' => 'Ouvrir mon espace',
            'ctaSecondaryUrl' => $baseUrl . '/rendez-vous/nouveau',
            'ctaSecondaryLabel' => 'Prendre un rendez-vous',
        ]);
        return $this->send($to, 'Bienvenue sur Cary', $body, true);
    }

    public function sendAppointmentCreated(string $to, array $p): bool
    {
        $baseUrl = $_ENV['FRONTEND_URL'] ?? 'https://cary.bio';
        if (!empty($p['batch_summaries']) && is_array($p['batch_summaries'])) {
            $n = count($p['batch_summaries']);
            $content = '<p style="margin:0 0 14px 0;">Vos ' . $n . ' rendez-vous ont bien été enregistrés.</p>';
            foreach ($p['batch_summaries'] as $line) {
                $content .= '<p style="margin:6px 0 0 0;">• ' . htmlspecialchars((string) $line) . '</p>';
            }
            $content .= '<p style="margin:0;">Vous recevrez un email dès leur prise en charge par un professionnel.</p>';
            $body = $this->baseLayout($content, [
                'title' => 'Rendez-vous enregistrés',
                'preheader' => $n . ' rendez-vous enregistrés sur Cary. Suivez-les depuis votre espace.',
                'ctaUrl' => $baseUrl . '/patient',
                'ctaLabel' => 'Voir mes rendez-vous',
                'ctaSecondaryUrl' => $baseUrl . '/rendez-vous/nouveau',
                'ctaSecondaryLabel' => 'Prendre un autre rendez-vous',
            ]);

            return $this->send($to, 'Vos rendez-vous Cary ont été enregistrés', $body, true);
        }

        $type = ($p['type'] ?? '') === 'blood_test' ? 'Prélèvement' : 'Soins infirmiers';
        $dateCreneau = $this->formatDateAndCreneau($p['scheduled_at'] ?? null, $p['form_data'] ?? null);
        $content = '<p style="margin:0 0 14px 0;">Votre rendez-vous a bien été enregistré.</p>';
        $content .= '<p style="margin:0 0 10px 0;"><strong>Type :</strong> ' . htmlspecialchars($type) . '</p>';
        if ($dateCreneau) {
            $content .= '<p style="margin:0 0 14px 0;"><strong>Date et créneau :</strong> ' . htmlspecialchars($dateCreneau) . '</p>';
        }
        $content .= '<p style="margin:0;">Vous recevrez un email dès sa prise en charge par un professionnel.</p>';
        $body = $this->baseLayout($content, [
            'title' => 'Rendez-vous enregistré',
            'preheader' => 'Votre demande est bien enregistrée. Consultez le suivi dans votre espace.',
            'ctaUrl' => $baseUrl . '/patient',
            'ctaLabel' => 'Voir mon rendez-vous',
            'ctaSecondaryUrl' => $baseUrl . '/rendez-vous/nouveau',
            'ctaSecondaryLabel' => 'Prendre un autre rendez-vous',
        ]);
        return $this->send($to, 'Votre rendez-vous Cary a été enregistré', $body, true);
    }

    public function sendAppointmentCanceledToPatient(string $to, array $p): bool
    {
        $actor = $p['actor_display_label'] ?? 'Le professionnel de santé';
        $content = '<p style="margin:0 0 14px 0;">' . htmlspecialchars($actor) . ' a annulé votre rendez-vous.</p>';
        $dateCreneau = $this->formatDateAndCreneau($p['scheduled_at'] ?? null, $p['form_data'] ?? null);
        if ($dateCreneau) {
            $content .= '<p style="margin:0 0 14px 0;"><strong>Date prévue :</strong> ' . htmlspecialchars($dateCreneau) . '</p>';
        }
        $content .= '<p style="margin:0;">Vous pouvez prendre un nouveau rendez-vous à tout moment.</p>';
        $baseUrl = $_ENV['FRONTEND_URL'] ?? 'https://cary.bio';
        $body = $this->baseLayout($content, [
            'title' => 'Rendez-vous annulé',
            'preheader' => 'Votre rendez-vous a été annulé. Réservez un nouveau créneau quand vous voulez.',
            'ctaUrl' => $baseUrl . '/rendez-vous/nouveau',
            'ctaLabel' => 'Reprendre rendez-vous',
            'ctaSecondaryUrl' => $baseUrl . '/patient',
            'ctaSecondaryLabel' => 'Mon espace patient',
        ]);
        return $this->send($to, 'Rendez-vous annulé — Cary', $body, true);
    }

    public function sendNewAppointmentToPro(string $to, array $p): bool
    {
        $directed = !empty($p['directed']);
        $content = $directed
            ? '<p style="margin:0 0 14px 0;">Un patient a réservé un rendez-vous en scannant votre QR code Cary. Un infirmier ou un laboratoire de son secteur va le prendre en charge ; vous retrouvez ce patient et le suivi du rendez-vous dans votre espace.</p>'
            : '<p style="margin:0 0 14px 0;">Un nouveau rendez-vous est disponible dans votre zone.</p>';
        $dateCreneau = $this->formatDateAndCreneau($p['scheduled_at'] ?? null, $p['form_data'] ?? null);
        if ($dateCreneau) {
            $content .= '<p style="margin:0 0 14px 0;"><strong>Date et créneau :</strong> ' . htmlspecialchars($dateCreneau) . '</p>';
        }
        $content .= '<p style="margin:0;">Ouvrez la demande dans votre espace pour consulter les détails et les actions disponibles.</p>';
        $baseUrl = $_ENV['FRONTEND_URL'] ?? 'https://cary.bio';
        $appointmentId = $p['appointment_id'] ?? '';
        $role = (string) ($p['role'] ?? 'lab');
        $listPath = ProfessionalAppointmentLinks::listPath($role);
        $detailPath = ProfessionalAppointmentLinks::detailPath($role, (string) $appointmentId);
        $body = $this->baseLayout($content, [
            'title' => $directed ? 'Patient adressé via votre QR code' : 'Nouveau rendez-vous disponible',
            'preheader' => $directed
                ? 'Un patient a réservé via votre QR code Cary. Suivez le rendez-vous dans votre espace.'
                : 'Un rendez-vous est disponible dans votre zone. Ouvrez-le pour agir.',
            'ctaUrl' => $baseUrl . $detailPath,
            'ctaLabel' => $appointmentId ? 'Ouvrir le rendez-vous' : 'Voir mes rendez-vous',
            'ctaSecondaryUrl' => $baseUrl . $listPath,
            'ctaSecondaryLabel' => 'Tous mes rendez-vous',
        ]);
        return $this->send($to, $directed ? 'Patient adressé via votre QR code — Cary' : 'Nouveau rendez-vous disponible — Cary', $body, true);
    }

    public function sendAppointmentAssignedToPreleveur(string $to, array $p): bool
    {
        $content = '<p style="margin:0 0 14px 0;">Un nouveau rendez-vous vous a été confié.</p>';
        $dateCreneau = $this->formatDateAndCreneau($p['scheduled_at'] ?? null, $p['form_data'] ?? null);
        if ($dateCreneau) {
            $content .= '<p style="margin:0 0 14px 0;"><strong>Date et créneau :</strong> ' . htmlspecialchars($dateCreneau) . '</p>';
        }
        $content .= '<p style="margin:0;">Consultez votre calendrier pour les détails.</p>';
        $baseUrl = $_ENV['FRONTEND_URL'] ?? 'https://cary.bio';
        $appointmentId = $p['appointment_id'] ?? '';
        $detailUrl = $baseUrl . '/preleveur/calendar';
        if ($appointmentId) {
            $detailUrl = $baseUrl . '/preleveur/appointments/' . $appointmentId;
        }
        $calUrl = $baseUrl . '/preleveur/calendar';
        $body = $this->baseLayout($content, [
            'title' => 'Un rendez-vous pour vous',
            'preheader' => 'Un rendez-vous vous a été assigné sur Cary.',
            'ctaUrl' => $detailUrl,
            'ctaLabel' => $appointmentId ? 'Voir le rendez-vous' : 'Voir mon calendrier',
            'ctaSecondaryUrl' => $calUrl,
            'ctaSecondaryLabel' => 'Ouvrir le calendrier',
        ]);
        return $this->send($to, 'Rendez-vous assigné — Cary', $body, true);
    }

    /**
     * Envoie un code OTP par email
     */
    public function sendOTP(string $to, string $otp): bool
    {
        $isDev = in_array(
            strtolower(trim((string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production'))),
            ['development', 'dev', 'local'],
            true
        );
        if ($isDev) {
            error_log("🔐 OTP pour $to: $otp");
        }

        // Si pas de config SMTP, skip l'envoi (dev local uniquement)
        if (empty($this->smtpUser) || empty($this->smtpPass)) {
            if ($isDev) {
                error_log("⚠️ SMTP non configuré - OTP non envoyé (mode DEV)");
            }
            return true;
        }
        
        $subject = 'Votre code de connexion Cary';
        $body = $this->getOTPTemplate($otp);
        
        return $this->send($to, $subject, $body, true);
    }

    /**
     * Template HTML pour l'email OTP — style institutionnel (Stripe/Notion/Linear), logo header sans fond
     */
    private function getOTPTemplate(string $otp): string
    {
        $baseUrl = rtrim($_ENV['FRONTEND_URL'] ?? 'https://cary.bio', '/');
        $h1 = '<h1 style="margin:0 0 18px 0;font-size:30px;font-weight:700;line-height:1.15;letter-spacing:-0.035em;color:' . $this->emailText() . ';">' . $this->escapeHtml('Ravi de vous retrouver.') . '</h1>';
        $inner = '<div style="font-size:16px;line-height:1.65;color:' . $this->emailMuted() . ';">'
            . '<p style="margin:0 0 14px 0;">Bonjour,</p>'
            . '<p style="margin:0 0 14px 0;">Saisissez ce code dans Cary pour vous connecter. Il est à usage unique.</p>'
            . $this->emailOtpCodeBlock($otp)
            . '<p style="margin:0 0 14px 0;">Il expire dans <strong style="color:' . $this->emailText() . ';">5 minutes</strong>.</p>'
            . '<p style="margin:0;">Si vous n\'êtes pas à l\'origine de cette demande, ignorez simplement cet email.</p>'
            . '</div>';
        $cta = $this->emailPrimaryCta($baseUrl . '/login', 'Se connecter');
        return $this->emailWrap('Code de connexion Cary — valable 5 minutes', $h1 . $inner . $cta);
    }

    /**
     * Email de confirmation d'acceptation de compte (pro / nurse).
     *
     * @param array{first_name?: string, role?: string, shared?: ?array{id: string, kind: string, path: string}} $p
     */
    public function sendRegistrationAccepted(string $to, array $p): bool
    {
        if (empty($this->smtpUser) || empty($this->smtpPass)) {
            error_log('⚠️ SMTP non configuré - sendRegistrationAccepted skipped');
            return true;
        }
        $firstName = trim((string)($p['first_name'] ?? ''));
        $role = (string)($p['role'] ?? '');
        $baseUrl = rtrim((string)($_ENV['FRONTEND_URL'] ?? 'https://cary.bio'), '/');

        $greeting = $firstName !== '' ? 'Bonjour ' . $this->escapeHtml($firstName) . ',' : 'Bonjour,';

        if ($role === 'nurse') {
            $roleLabel = 'infirmier(e)';
            $dashboardUrl = $baseUrl . '/nurse/demandes';
            $dashboardLabel = 'Accéder à mon espace infirmier';
        } else {
            $roleLabel = 'professionnel de santé';
            $dashboardUrl = $baseUrl . '/pro';
            $dashboardLabel = 'Accéder à mon espace';
        }
        // Invité via un partage : l'e-mail mène directement à la fiche ou à la demande, après connexion.
        $shared = is_array($p['shared'] ?? null) ? $p['shared'] : null;
        $sharedLine = '';
        if ($shared !== null && !empty($shared['path'])) {
            $dashboardUrl = $baseUrl . '/login?returnTo=' . rawurlencode((string) $shared['path']);
            $isOpinion = ($shared['kind'] ?? '') === 'opinion';
            $dashboardLabel = $isOpinion ? 'Ouvrir la demande d’avis' : 'Ouvrir la fiche partagée';
            $sharedLine = '<p style="margin:14px 0 0 0;">' . ($isOpinion
                ? 'La demande d’avis qui vous a été adressée vous attend : elle s’ouvre directement après connexion.'
                : 'La fiche patient qui vous a été partagée vous attend : elle s’ouvre directement après connexion.') . '</p>';
        }

        $inner = '<div style="font-size:16px;line-height:1.65;color:' . $this->emailMuted() . ';">'
            . '<p style="margin:0 0 14px 0;">' . $greeting . '</p>'
            . '<p style="margin:0 0 14px 0;">Votre demande d\'inscription en tant que <strong style="color:' . $this->emailText() . ';">' . $this->escapeHtml($roleLabel) . '</strong> sur Cary a été <strong style="color:' . $this->emailText() . ';">approuvée</strong>.</p>'
            . '<p style="margin:0;">Vous pouvez dès à présent vous connecter et accéder à votre espace.</p>'
            . $sharedLine
            . '</div>';

        $body = $this->baseLayout($inner, [
            'title'        => 'Compte approuvé',
            'preheader'    => 'Votre compte Cary a été approuvé. Connectez-vous dès maintenant.',
            'ctaUrl'       => $dashboardUrl,
            'ctaLabel'     => $dashboardLabel,
            'ctaSecondaryUrl'   => $baseUrl . '/login',
            'ctaSecondaryLabel' => 'Se connecter',
        ]);

        return $this->send($to, 'Votre compte Cary a été approuvé', $body, true);
    }

    /**
     * Email réinitialisation mot de passe — lien + code 6 chiffres (charte Cary).
     */
    public function sendPasswordReset(string $to, string $plainToken, string $code, int $expiresMinutes = 60): bool
    {
        if (empty($this->smtpUser) || empty($this->smtpPass)) {
            error_log("⚠️ SMTP non configuré - reset password (DEV) token=$plainToken code=$code");
            return true;
        }

        $baseUrl = rtrim($_ENV['FRONTEND_URL'] ?? 'https://cary.bio', '/');
        $resetUrl = $baseUrl . '/reset-password?token=' . urlencode($plainToken);
        $subject = 'Réinitialisez votre mot de passe Cary';
        $body = $this->getPasswordResetTemplate($resetUrl, $code, $expiresMinutes);
        return $this->send($to, $subject, $body, true);
    }

    public function sendAdminPasswordResetNotice(string $to): bool
    {
        if (empty($this->smtpUser) || empty($this->smtpPass)) {
            return true;
        }
        $baseUrl = rtrim($_ENV['FRONTEND_URL'] ?? 'https://cary.bio', '/');
        $subject = 'Réinitialisation de votre mot de passe Cary';
        $h1 = '<h1 style="margin:0 0 18px 0;font-size:30px;font-weight:700;line-height:1.15;letter-spacing:-0.035em;color:' . $this->emailText() . ';">' . $this->escapeHtml('Réinitialisation demandée') . '</h1>';
        $inner = '<div style="font-size:16px;line-height:1.65;color:' . $this->emailMuted() . ';">'
            . '<p style="margin:0 0 14px 0;">Bonjour,</p>'
            . '<p style="margin:0 0 14px 0;">Un administrateur Cary a déclenché une réinitialisation de votre mot de passe. Consultez l’email avec le lien ou le code, ou contactez le support si vous n’êtes pas à l’origine de cette demande.</p>'
            . '</div>';
        $cta = $this->emailPrimaryCta($baseUrl . '/login', 'Se connecter');
        $body = $this->emailWrap('Réinitialisation mot de passe Cary', $h1 . $inner . $cta);
        return $this->send($to, $subject, $body, true);
    }

    public function sendTemporaryPasswordNotice(string $to): bool
    {
        if (empty($this->smtpUser) || empty($this->smtpPass)) {
            return true;
        }
        $baseUrl = rtrim($_ENV['FRONTEND_URL'] ?? 'https://cary.bio', '/');
        $subject = 'Votre mot de passe Cary a été réinitialisé';
        $h1 = '<h1 style="margin:0 0 18px 0;font-size:30px;font-weight:700;line-height:1.15;letter-spacing:-0.035em;color:' . $this->emailText() . ';">' . $this->escapeHtml('Mot de passe réinitialisé') . '</h1>';
        $inner = '<div style="font-size:16px;line-height:1.65;color:' . $this->emailMuted() . ';">'
            . '<p style="margin:0 0 14px 0;">Bonjour,</p>'
            . '<p style="margin:0 0 14px 0;">Votre mot de passe Cary a été réinitialisé par un administrateur. Vous devrez choisir un nouveau mot de passe lors de votre prochaine connexion.</p>'
            . '<p style="margin:0;">Si vous n’êtes pas à l’origine de cette action, contactez immédiatement le support Cary.</p>'
            . '</div>';
        $cta = $this->emailPrimaryCta($baseUrl . '/login', 'Se connecter');
        $body = $this->emailWrap('Mot de passe Cary réinitialisé', $h1 . $inner . $cta);
        return $this->send($to, $subject, $body, true);
    }

    private function getPasswordResetTemplate(string $resetUrl, string $code, int $expiresMinutes): string
    {
        $h1 = '<h1 style="margin:0 0 18px 0;font-size:30px;font-weight:700;line-height:1.15;letter-spacing:-0.035em;color:' . $this->emailText() . ';">' . $this->escapeHtml('Réinitialisez votre mot de passe') . '</h1>';
        $inner = '<div style="font-size:16px;line-height:1.65;color:' . $this->emailMuted() . ';">'
            . '<p style="margin:0 0 14px 0;">Bonjour,</p>'
            . '<p style="margin:0 0 14px 0;">Choisissez un nouveau mot de passe pour votre compte Cary :</p>'
            . $this->emailOtpCodeBlock($code)
            . '<p style="margin:0 0 14px 0;">Ou utilisez le bouton ci-dessous (valable <strong style="color:' . $this->emailText() . ';">' . (int) $expiresMinutes . ' minutes</strong>) :</p>'
            . '<p style="margin:0;">Si vous n’êtes pas à l’origine de cette demande, ignorez cet email.</p>'
            . '</div>';
        $cta = $this->emailPrimaryCta($resetUrl, 'Choisir un nouveau mot de passe');
        $secondary = $this->emailSecondaryCta($resetUrl, 'Ouvrir le lien de réinitialisation');
        return $this->emailWrap('Réinitialisation mot de passe Cary', $h1 . $inner . $cta . $secondary);
    }

    /**
     * Envoie une notification de confirmation de rendez-vous
     */
    public function sendAppointmentConfirmation(string $to, array $appointmentData): bool
    {
        $subject = 'Confirmation de votre rendez-vous Cary';
        $body = $this->getAppointmentConfirmationTemplate($appointmentData);
        
        return $this->send($to, $subject, $body, true);
    }

    /**
     * @return array{full: ?array, optionMeta: array<string, array{label: string, valueLabels: array<string,string>}>}
     */
    private function loadConfirmationContext(?string $appointmentId): array
    {
        if ($appointmentId === null || $appointmentId === '') {
            return ['full' => null, 'optionMeta' => []];
        }
        try {
            require_once __DIR__ . '/../models/Appointment.php';
            $am = new Appointment();
            $full = $am->getById($appointmentId, 'system', 'system');
            $meta = [];
            if ($full !== null && !empty($full['category_id'])) {
                $meta = $am->fetchCareCategoryOptionMeta((string) $full['category_id']);
            }
            return ['full' => $full, 'optionMeta' => $meta];
        } catch (Throwable $e) {
            return ['full' => null, 'optionMeta' => []];
        }
    }

    private function emailPublicImageUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }
        $u = trim($url);
        if ($u === '' || strlen($u) > 2048) {
            return null;
        }
        if (stripos($u, 'data:') === 0 || stripos($u, 'javascript:') === 0) {
            return null;
        }
        if (preg_match('#^https?://#i', $u) !== 1) {
            return null;
        }
        return $u;
    }

    private function formatScheduledAtParis(?string $iso): string
    {
        if ($iso === null || trim($iso) === '') {
            return '';
        }
        try {
            $dt = new DateTimeImmutable($iso);
            $dt = $dt->setTimezone(new DateTimeZone('Europe/Paris'));
            return $dt->format('d/m/Y \à H\hi');
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Créneau choisi (form_data.availability) — aligné frontend (patient / liste RDV).
     */
    private function formatAvailabilitySlotFrFromFormData(?array $formData): string
    {
        if ($formData === null) {
            return '';
        }
        $availability = $formData['availability'] ?? null;
        if ($availability === null || $availability === '') {
            return '';
        }
        $av = is_string($availability) ? json_decode($availability, true) : $availability;
        if (!is_array($av)) {
            return '';
        }
        if (($av['type'] ?? '') === 'all_day') {
            return 'Toute la journée';
        }
        if (($av['type'] ?? '') === 'custom' && !empty($av['range']) && is_array($av['range']) && count($av['range']) >= 2) {
            return AvailabilityTimeLabel::range($av['range'], ' – ');
        }
        return '';
    }

    private function normalizeAppointmentAddressForEmail($address): string
    {
        if ($address === null) {
            return '';
        }
        if (is_array($address)) {
            return trim((string) ($address['label'] ?? ''));
        }
        return trim((string) $address);
    }

    private function resolveConfirmationTypeRaw(?array $full, array $queued): string
    {
        if ($full !== null) {
            return (($full['type'] ?? '') === 'nursing') ? 'nursing' : 'blood_test';
        }
        $t = $queued['appointment_type'] ?? $queued['type'] ?? 'blood_test';
        if ($t === 'nursing') {
            return 'nursing';
        }
        if (is_string($t) && (stripos($t, 'infirmier') !== false || stripos($t, 'soins') !== false)) {
            return 'nursing';
        }
        return 'blood_test';
    }

    private function mapFrequencyLabelFr(?string $v): string
    {
        if ($v === null || $v === '') {
            return '';
        }
        $map = [
            'once_daily' => '1 fois par jour',
            'twice_daily' => '2 fois par jour',
            'thrice_daily' => '3 fois par jour',
            'twice_weekly' => '2 fois par semaine',
            'thrice_weekly' => '3 fois par semaine',
            'to_define' => 'À voir avec le professionnel',
            'daily' => '1 fois par jour',
            'every_other_day' => '1 jour sur 2',
        ];
        return $map[$v] ?? $v;
    }

    private function mapNursingDurationLabelFr($durationDays, $customDays): string
    {
        if ($durationDays === null || $durationDays === '') {
            return '';
        }
        $dd = (string) $durationDays;
        if ($dd === 'to_define') {
            return 'À préciser avec le professionnel';
        }
        if ($dd === 'custom') {
            $n = (int) $customDays;
            return $n > 0 ? $n . ' jours' : 'Durée personnalisée';
        }
        $map = ['1' => 'Une seule fois', '7' => 'Environ 1 semaine', '10' => 'Environ 10 jours', '15' => 'Environ 2 semaines', '30' => 'Environ 1 mois', '60+' => 'Longue durée'];
        return $map[$dd] ?? $dd;
    }

    private function mapBloodDurationFr(array $fd): string
    {
        $dd = isset($fd['duration_days']) ? (string) $fd['duration_days'] : '';
        if ($dd === 'custom') {
            $n = isset($fd['custom_days']) ? (int) $fd['custom_days'] : 0;
            return $n > 0 ? $n . ' jours' : '';
        }
        $map = ['7' => 'environ 1 semaine', '10' => 'environ 10 jours', '15' => 'environ 2 semaines', '30' => 'environ 1 mois', '60+' => 'plusieurs semaines ou mois', 'to_define' => 'à préciser avec le professionnel'];
        return $map[$dd] ?? '';
    }

    private function mapBloodTestTypeLineFr(array $fd): string
    {
        $t = $fd['blood_test_type'] ?? '';
        if ($t === 'single') {
            return 'Une seule prise de sang';
        }
        if ($t === 'multiple') {
            $d = $this->mapBloodDurationFr($fd);
            return $d !== '' ? 'Plusieurs prélèvements sur ' . $d : 'Plusieurs prélèvements sur plusieurs jours';
        }
        return '';
    }

    private function mapPreferredNurseGenderFr(?string $g): string
    {
        if ($g === null || $g === '') {
            return '';
        }
        $m = ['any' => 'Aucune préférence', 'female' => 'Une infirmière', 'male' => 'Un infirmier'];
        return $m[$g] ?? '';
    }

    private function confirmationDetailRow(string $label, string $value): string
    {
        if ($value === '') {
            return '';
        }
        return '<tr><td style="padding:8px 0;border-bottom:1px solid #f1f5f9;vertical-align:top;font-size:13px;color:#64748b;width:44%;">'
            . $this->escapeHtml($label) . '</td><td style="padding:8px 0;border-bottom:1px solid #f1f5f9;vertical-align:top;font-size:14px;color:#0f172a;font-weight:500;">'
            . $this->escapeHtml($value) . '</td></tr>';
    }

    private function buildConfirmationProviderHtml(array $full, string $typeRaw): string
    {
        $rows = '';
        if ($typeRaw === 'nursing') {
            $name = trim((string) ($full['assigned_nurse_display_name'] ?? ''));
            $img = $this->emailPublicImageUrl($full['assigned_nurse_profile_image_url'] ?? null);
            $phone = trim((string) ($full['assigned_nurse_phone'] ?? ''));
            if ($name !== '' || $img !== null) {
                $imgHtml = $img !== null
                    ? '<img src="' . $this->escapeHtml($img) . '" alt="" width="56" height="56" style="display:block;width:56px;height:56px;border-radius:10px;object-fit:cover;border:1px solid #e2e8f0;" />'
                    : '<div style="width:56px;height:56px;border-radius:10px;background:#f1f5f9;border:1px solid #e2e8f0;"></div>';
                $sub = $name !== '' ? $this->escapeHtml($name) : 'Votre professionnel';
                $tel = $phone !== '' ? '<p style="margin:6px 0 0 0;font-size:13px;color:#64748b;">' . $this->escapeHtml($phone) . '</p>' : '';
                $rows .= '<tr><td style="width:64px;vertical-align:top;padding:0 14px 0 0;">' . $imgHtml . '</td><td style="vertical-align:top;"><p style="margin:0;font-size:12px;color:#64748b;text-transform:uppercase;letter-spacing:0.04em;">Infirmier(ère) assigné(e)</p><p style="margin:4px 0 0 0;font-size:16px;font-weight:600;color:#0f172a;">' . $sub . '</p>' . $tel . '</td></tr>';
            }
        } else {
            $labName = trim((string) ($full['assigned_lab_display_name'] ?? ''));
            $labImg = $this->emailPublicImageUrl($full['assigned_lab_profile_image_url'] ?? null);
            if ($labName !== '' || $labImg !== null) {
                $imgHtml = $labImg !== null
                    ? '<img src="' . $this->escapeHtml($labImg) . '" alt="" width="64" style="display:block;max-width:72px;height:auto;border-radius:8px;border:1px solid #e2e8f0;" />'
                    : '<div style="width:56px;height:56px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;"></div>';
                $sub = $labName !== '' ? $this->escapeHtml($labName) : 'Laboratoire';
                $rows .= '<tr><td style="width:72px;vertical-align:middle;padding:0 14px 0 0;">' . $imgHtml . '</td><td style="vertical-align:middle;"><p style="margin:0;font-size:12px;color:#64748b;text-transform:uppercase;letter-spacing:0.04em;">Laboratoire</p><p style="margin:4px 0 0 0;font-size:16px;font-weight:600;color:#0f172a;">' . $sub . '</p></td></tr>';
            }
            $prevName = trim((string) ($full['assigned_to_display_name'] ?? ''));
            $prevImg = $this->emailPublicImageUrl($full['assigned_to_profile_image_url'] ?? null);
            if ($prevName !== '' || $prevImg !== null) {
                $imgHtml = $prevImg !== null
                    ? '<img src="' . $this->escapeHtml($prevImg) . '" alt="" width="56" height="56" style="display:block;width:56px;height:56px;border-radius:10px;object-fit:cover;border:1px solid #e2e8f0;" />'
                    : '<div style="width:56px;height:56px;border-radius:10px;background:#f1f5f9;border:1px solid #e2e8f0;"></div>';
                $sub = $prevName !== '' ? $this->escapeHtml($prevName) : 'Professionnel';
                $rows .= '<tr><td colspan="2" style="height:16px;line-height:16px;font-size:0;">&nbsp;</td></tr><tr><td style="width:64px;vertical-align:top;padding:0 14px 0 0;">' . $imgHtml . '</td><td style="vertical-align:top;"><p style="margin:0;font-size:12px;color:#64748b;text-transform:uppercase;letter-spacing:0.04em;">Prélèvement</p><p style="margin:4px 0 0 0;font-size:16px;font-weight:600;color:#0f172a;">' . $sub . '</p></td></tr>';
            }
        }
        if ($rows === '') {
            return '';
        }
        return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 22px 0;">' . $rows . '</table>';
    }

    /**
     * @param array<string, array{label: string, valueLabels: array<string,string>}> $optionMeta
     */
    private function buildConfirmationFormSummaryHtml(array $full, array $optionMeta): string
    {
        $fd = is_array($full['form_data'] ?? null) ? $full['form_data'] : [];
        $typeRaw = (($full['type'] ?? '') === 'nursing') ? 'nursing' : 'blood_test';
        $tbody = '';

        $cat = trim((string) ($full['category_name'] ?? ''));
        if ($cat !== '') {
            $tbody .= $this->confirmationDetailRow('Type de soin', $cat);
        }

        $dbWhen = $this->formatScheduledAtParis($full['scheduled_at'] ?? null);
        if ($dbWhen !== '') {
            $tbody .= $this->confirmationDetailRow('Date & heure (planning)', $dbWhen);
        }

        $slot = $this->formatAvailabilitySlotFrFromFormData($fd);
        if ($slot !== '') {
            $tbody .= $this->confirmationDetailRow('Créneau souhaité', $slot);
        }

        $addr = $this->normalizeAppointmentAddressForEmail($full['address'] ?? null);
        if ($addr !== '') {
            $tbody .= $this->confirmationDetailRow('Adresse d\'intervention', $addr);
        }

        foreach (['first_name' => 'Prénom', 'last_name' => 'Nom', 'phone' => 'Téléphone', 'email' => 'Email'] as $k => $lab) {
            $v = isset($fd[$k]) ? trim((string) $fd[$k]) : '';
            if ($v !== '') {
                $tbody .= $this->confirmationDetailRow($lab, $v);
            }
        }

        if ($typeRaw === 'nursing') {
            $dur = $this->mapNursingDurationLabelFr($fd['duration_days'] ?? null, $fd['custom_days'] ?? null);
            if ($dur !== '') {
                $tbody .= $this->confirmationDetailRow('Prise en charge', $dur);
            }
        } else {
            $bloodDur = $this->mapBloodDurationFr($fd);
            if ($bloodDur !== '') {
                $tbody .= $this->confirmationDetailRow('Durée / série', $bloodDur);
            }
        }

        $bt = $this->mapBloodTestTypeLineFr($fd);
        if ($bt !== '') {
            $tbody .= $this->confirmationDetailRow('Prélèvements', $bt);
        }

        $dd = (string) ($fd['duration_days'] ?? '');
        $freq = $this->mapFrequencyLabelFr(isset($fd['frequency']) ? (string) $fd['frequency'] : '');
        if ($freq !== '' && $typeRaw === 'nursing' && $dd !== '1' && $dd !== '' && $dd !== 'to_define') {
            $tbody .= $this->confirmationDetailRow('Fréquence des passages', $freq);
        }

        $gender = $this->mapPreferredNurseGenderFr(isset($fd['preferred_nurse_gender']) ? (string) $fd['preferred_nurse_gender'] : '');
        if ($gender !== '' && $typeRaw === 'nursing') {
            $tbody .= $this->confirmationDetailRow('Préférence', $gender);
        }

        $careOpts = $fd['care_options'] ?? [];
        if (is_array($careOpts)) {
            foreach ($careOpts as $key => $val) {
                if ($val === null || $val === '') {
                    continue;
                }
                $meta = $optionMeta[(string) $key] ?? null;
                $lab = is_array($meta) ? ($meta['label'] ?? (string) $key) : (string) $key;
                if (is_array($val)) {
                    $parts = [];
                    foreach ($val as $vi) {
                        if ($vi === null || $vi === '') {
                            continue;
                        }
                        $sv = is_scalar($vi) ? (string) $vi : '';
                        if ($sv === '') {
                            continue;
                        }
                        $parts[] = (is_array($meta) && isset($meta['valueLabels'][$sv]))
                            ? $meta['valueLabels'][$sv]
                            : $sv;
                    }
                    $displayVal = implode(', ', $parts);
                } else {
                    $displayVal = is_scalar($val) ? (string) $val : '';
                    if ($displayVal === '') {
                        continue;
                    }
                    if (is_array($meta) && isset($meta['valueLabels'][$displayVal])) {
                        $displayVal = $meta['valueLabels'][$displayVal];
                    }
                }
                $tbody .= $this->confirmationDetailRow($lab, $displayVal);
            }
        }

        $notes = isset($fd['notes']) ? trim((string) $fd['notes']) : '';
        if ($notes !== '') {
            $tbody .= '<tr><td colspan="2" style="padding:10px 0 4px 0;font-size:13px;color:#64748b;">Notes</td></tr><tr><td colspan="2" style="padding:0 0 8px 0;font-size:14px;color:#0f172a;line-height:1.5;">' . nl2br($this->escapeHtml($notes)) . '</td></tr>';
        }

        if ($tbody === '') {
            return '';
        }
        return '<p style="margin:4px 0 12px 0;font-size:14px;font-weight:600;color:#0f172a;">Détails du rendez-vous</p>'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">' . $tbody . '</table>';
    }

    /**
     * Template HTML pour confirmation de rendez-vous (détail aligné fiche patient + pros assignés).
     */
    private function getAppointmentConfirmationTemplate(array $data): string
    {
        $baseUrl = rtrim($_ENV['FRONTEND_URL'] ?? 'https://cary.bio', '/');
        $aid = isset($data['id']) ? (string) $data['id'] : '';
        $ctx = $this->loadConfirmationContext($aid !== '' ? $aid : null);
        $full = $ctx['full'];
        $optionMeta = $ctx['optionMeta'];
        $typeRaw = $this->resolveConfirmationTypeRaw($full, $data);

        $providerBlock = $full !== null ? $this->buildConfirmationProviderHtml($full, $typeRaw) : '';
        $summaryBlock = $full !== null ? $this->buildConfirmationFormSummaryHtml($full, $optionMeta) : '';

        if ($summaryBlock === '' && $full === null) {
            $fd = is_array($data['form_data'] ?? null) ? $data['form_data'] : [];
            $infoInner = '<p style="margin:0;"><strong>Date et créneau :</strong> ' . $this->escapeHtml($this->formatDateAndCreneau($data['scheduled_at'] ?? null, $fd) ?: '-') . '</p>'
                . '<p style="margin:8px 0 0 0;"><strong>Type :</strong> ' . $this->escapeHtml($typeRaw === 'blood_test' ? 'Prélèvement' : 'Soins infirmiers') . '</p>';
            $summaryBlock = $this->emailInfoBox($infoInner);
        }

        $detailUrl = $aid !== '' ? ($baseUrl . '/patient/appointments/' . rawurlencode($aid)) : ($baseUrl . '/patient');

        if (!empty($data['batch_summaries']) && is_array($data['batch_summaries']) && count($data['batch_summaries']) > 1) {
            $n = count($data['batch_summaries']);
            $lines = '';
            foreach ($data['batch_summaries'] as $line) {
                $lines .= '<p style="margin:6px 0 0 0;">• ' . $this->escapeHtml((string) $line) . '</p>';
            }
            $lines = '<p style="margin:0;">Récapitulatif :</p>' . $lines;
            $content = '<p style="margin:0 0 14px 0;">Bonjour,</p>'
                . '<p style="margin:0 0 14px 0;">Vos ' . (int) $n . ' rendez-vous sont confirmés.</p>'
                . $this->emailInfoBox($lines)
                . $providerBlock
                . $summaryBlock
                . '<p style="margin:16px 0 0 0;">Rappel : nous vous préviendrons environ 30 minutes avant chaque passage.</p>';

            return $this->baseLayout($content, [
                'title' => 'Vos rendez-vous sont confirmés',
                'preheader' => $n . ' rendez-vous confirmés — professionnel, adresse et créneaux dans cet email.',
                'ctaUrl' => $detailUrl,
                'ctaLabel' => 'Voir mes rendez-vous',
                'ctaSecondaryUrl' => $baseUrl . '/patient',
                'ctaSecondaryLabel' => 'Mon espace patient',
            ]);
        }

        $content = '<p style="margin:0 0 14px 0;">Bonjour,</p>'
            . '<p style="margin:0 0 14px 0;">Votre rendez-vous est confirmé.</p>'
            . $providerBlock
            . $summaryBlock
            . '<p style="margin:16px 0 0 0;">Rappel : nous vous préviendrons environ 30 minutes avant le passage.</p>';

        return $this->baseLayout($content, [
            'title' => 'Votre rendez-vous est confirmé',
            'preheader' => 'Confirmation Cary — professionnel assigné, horaires et lieu.',
            'ctaUrl' => $detailUrl,
            'ctaLabel' => 'Voir mon rendez-vous',
            'ctaSecondaryUrl' => $baseUrl . '/rendez-vous/nouveau',
            'ctaSecondaryLabel' => 'Prendre un autre rendez-vous',
        ]);
    }

    /**
     * Envoie une invitation à noter après un rendez-vous terminé
     */
    public function sendReviewInvitation(string $to, string $appointmentId, array $appointmentData): bool
    {
        $subject = 'Donnez votre avis sur votre rendez-vous Cary';
        $body = $this->getReviewInvitationTemplate($appointmentId, $appointmentData);
        
        return $this->send($to, $subject, $body, true);
    }

    /**
     * Template HTML pour invitation à noter
     */
    private function getReviewInvitationTemplate(string $appointmentId, array $data): string
    {
        $baseUrl = rtrim($_ENV['FRONTEND_URL'] ?? 'https://cary.bio', '/');
        $reviewUrl = $baseUrl . '/patient/appointments/' . $appointmentId;
        $when = $this->formatDateAndCreneau($data['scheduled_at'] ?? null, $data['form_data'] ?? null) ?: '-';
        $content = '<p style="margin:0 0 14px 0;">Bonjour,</p>'
            . '<p style="margin:0 0 14px 0;">Votre rendez-vous du <strong style="color:' . $this->emailText() . ';">' . $this->escapeHtml($when) . '</strong> est terminé.</p>'
            . '<p style="margin:0;">Votre retour nous aide à améliorer le service. Quelques secondes suffisent.</p>';

        return $this->baseLayout($content, [
            'title' => 'Donnez votre avis',
            'preheader' => 'Comment s’est passé votre rendez-vous Cary ? Cliquez pour noter.',
            'ctaUrl' => $reviewUrl,
            'ctaLabel' => 'Donner mon avis',
            'ctaSecondaryUrl' => $baseUrl . '/patient',
            'ctaSecondaryLabel' => 'Mon espace patient',
        ]);
    }

    /**
     * Envoie un email d'avertissement pour incident
     */
    public function sendIncidentWarning(string $to, int $incidentCount, string $reason): bool
    {
        $subject = 'Un point sur votre compte — Cary';
        $body = $this->getIncidentWarningTemplate($incidentCount, $reason);
        
        return $this->send($to, $subject, $body, true);
    }

    /**
     * Envoie un email de suspension
     */
    public function sendSuspensionEmail(string $to, int $days, string $reason): bool
    {
        $subject = 'Suspension de votre compte Cary';
        $body = $this->getSuspensionTemplate($days, $reason);
        
        return $this->send($to, $subject, $body, true);
    }

    /**
     * Envoie un email de bannissement
     */
    /**
     * Envoie une notification au patient : vos résultats sont prêts
     */
    public function sendResultsReadyToPatient(string $to, string $appointmentId): bool
    {
        $subject = 'Vos résultats sont disponibles — Cary';
        $baseUrl = rtrim($_ENV['FRONTEND_URL'] ?? 'https://cary.bio', '/');
        $detailUrl = $baseUrl . '/patient/appointments/' . $appointmentId;
        $content = '<p style="margin:0 0 14px 0;">Bonjour,</p>'
            . '<p style="margin:0 0 14px 0;">Les résultats liés à votre rendez-vous sont disponibles. Vous pouvez les consulter et les télécharger en toute sécurité depuis votre espace.</p>'
            . '<p style="margin:0;">Merci pour votre confiance.</p>';
        $body = $this->baseLayout($content, [
            'title' => 'Vos résultats sont prêts',
            'preheader' => 'Consultez et téléchargez vos résultats depuis votre espace patient Cary.',
            'ctaUrl' => $detailUrl,
            'ctaLabel' => 'Voir mes résultats',
            'ctaSecondaryUrl' => $baseUrl . '/patient',
            'ctaSecondaryLabel' => 'Ouvrir mon espace patient',
        ]);
        return $this->send($to, $subject, $body, true);
    }

    /** Prévient un patient inactif que son compte sera supprimé s'il ne se reconnecte pas (RGPD). */
    public function sendInactivityDeletionWarning(string $to, string $deletionDate): bool
    {
        $baseUrl = rtrim($_ENV['FRONTEND_URL'] ?? 'https://cary.bio', '/');
        $content = '<p style="margin:0 0 14px 0;">Bonjour,</p>'
            . '<p style="margin:0 0 14px 0;">Vous ne vous êtes pas connecté à votre compte Cary depuis près de 3 ans. Pour protéger vos données, votre compte et vos documents seront supprimés le <strong>' . $this->escapeHtml($deletionDate) . '</strong>.</p>'
            . '<p style="margin:0;">Pour conserver votre compte, il suffit de vous connecter avant cette date.</p>';
        $body = $this->baseLayout($content, [
            'title' => 'Votre compte Cary va être supprimé',
            'preheader' => 'Connectez-vous avant le ' . $deletionDate . ' pour conserver votre compte.',
            'ctaUrl' => $baseUrl . '/login',
            'ctaLabel' => 'Me connecter',
        ]);

        return $this->send($to, 'Votre compte Cary sera supprimé le ' . $deletionDate, $body, true);
    }

    public function sendBanEmail(string $to, string $reason): bool
    {
        $subject = 'Bannissement de votre compte Cary';
        $body = $this->getBanTemplate($reason);
        
        return $this->send($to, $subject, $body, true);
    }

    /**
     * Template HTML pour avertissement incident — style institutionnel, logo sans fond
     */
    private function getIncidentWarningTemplate(int $incidentCount, string $reason): string
    {
        $baseUrl = rtrim($_ENV['FRONTEND_URL'] ?? 'https://cary.bio', '/');
        $warnInner = '<p style="margin:0;"><strong>Un incident a été enregistré sur votre compte.</strong></p>'
            . '<p style="margin:8px 0 0 0;"><strong>Raison :</strong> ' . $this->escapeHtml($reason) . '</p>'
            . '<p style="margin:8px 0 0 0;"><strong>Nombre d\'incidents :</strong> ' . (int) $incidentCount . '</p>';
        $content = '<p style="margin:0 0 14px 0;">Bonjour,</p>'
            . $this->emailWarningBox($warnInner)
            . '<p style="margin:0 0 14px 0;">Nous vous rappelons l\'importance de respecter les règles de la plateforme. En cas de récidive, des sanctions pourront être appliquées.</p>'
            . '<p style="margin:0;">Une question ? Notre équipe peut vous aider.</p>';

        return $this->baseLayout($content, [
            'title' => 'Avertissement — incident enregistré',
            'preheader' => 'Un incident a été signalé sur votre compte Cary. Consultez les détails.',
            'ctaUrl' => $baseUrl . '/contact',
            'ctaLabel' => 'Contacter le support',
            'ctaSecondaryUrl' => 'mailto:contact@cary.bio',
            'ctaSecondaryLabel' => 'Écrire à notre équipe',
        ]);
    }

    /**
     * Template HTML pour suspension — style institutionnel, logo sans fond
     */
    private function getSuspensionTemplate(int $days, string $reason): string
    {
        $baseUrl = rtrim($_ENV['FRONTEND_URL'] ?? 'https://cary.bio', '/');
        $alertInner = '<p style="margin:0;"><strong>Votre compte est suspendu pour ' . (int) $days . ' jour(s).</strong></p>'
            . '<p style="margin:8px 0 0 0;"><strong>Raison :</strong> ' . $this->escapeHtml($reason) . '</p>';
        $content = '<p style="margin:0 0 14px 0;">Bonjour,</p>'
            . $this->emailAlertBox($alertInner)
            . '<p style="margin:0 0 14px 0;">Pendant cette période, vous ne pouvez pas accéder à la plateforme. Votre compte sera réactivé automatiquement à l\'issue du délai.</p>'
            . '<p style="margin:0;">Pour toute question ou réclamation, contactez-nous via le formulaire ci-dessous ou par email.</p>';

        return $this->baseLayout($content, [
            'title' => 'Suspension de compte',
            'preheader' => 'Votre compte Cary est suspendu. Durée, motif et contact support.',
            'ctaUrl' => $baseUrl . '/contact',
            'ctaLabel' => 'Nous contacter',
            'ctaSecondaryUrl' => 'mailto:contact@cary.bio',
            'ctaSecondaryLabel' => 'Écrire à notre équipe',
        ]);
    }

    /**
     * Template HTML pour bannissement — style institutionnel, logo sans fond
     */
    private function getBanTemplate(string $reason): string
    {
        $baseUrl = rtrim($_ENV['FRONTEND_URL'] ?? 'https://cary.bio', '/');
        $alertInner = '<p style="margin:0;"><strong>Votre compte a été définitivement exclu de la plateforme Cary.</strong></p>'
            . '<p style="margin:8px 0 0 0;"><strong>Raison indiquée :</strong> ' . $this->escapeHtml($reason) . '</p>';
        $content = '<p style="margin:0 0 14px 0;">Bonjour,</p>'
            . $this->emailAlertBox($alertInner)
            . '<p style="margin:0 0 14px 0;">Vous ne pouvez plus vous connecter. Cette mesure fait suite à des incidents graves répétés.</p>'
            . '<p style="margin:0;">Pour toute demande relative à cette décision, utilisez les canaux ci-dessous.</p>';

        return $this->baseLayout($content, [
            'title' => 'Compte définitivement fermé',
            'preheader' => 'Information importante concernant votre compte Cary.',
            'ctaUrl' => 'mailto:contact@cary.bio',
            'ctaLabel' => 'Écrire au support',
            'ctaSecondaryUrl' => $baseUrl . '/contact',
            'ctaSecondaryLabel' => 'Formulaire de contact',
        ]);
    }

    /** Email commande pharmacie — création, acceptation ou refus. */
    public function sendPharmacyOrderEmail(string $to, string $subject, string $bodyLine, string $detailPath): bool
    {
        $baseUrl = rtrim($_ENV['FRONTEND_URL'] ?? 'https://cary.bio', '/');
        $content = '<p style="margin:0 0 14px 0;">Bonjour,</p>'
            . '<p style="margin:0 0 14px 0;">' . $this->escapeHtml($bodyLine) . '</p>'
            . '<p style="margin:0;">Consultez le détail sur Cary.</p>';

        return $this->send(
            $to,
            $subject,
            $this->baseLayout($content, [
                'title' => $subject,
                'preheader' => $bodyLine,
                'ctaUrl' => $baseUrl . $detailPath,
                'ctaLabel' => 'Voir la commande',
            ]),
        );
    }
}
