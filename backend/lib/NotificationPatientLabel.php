<?php

declare(strict_types=1);

require_once __DIR__ . '/Crypto.php';

/**
 * Nom du patient dans les notifications (fonctionnalité 7) :
 * - dans l'app, le nom de la personne soignée (le proche pour un RDV de proche) est ajouté au titre
 *   « RDV confirmé · Bruno Martin » s'il n'apparaît pas déjà ;
 * - le patient lui-même ne voit un nom que si le soin concerne un de ses proches ;
 * - dans le push (écran verrouillé, transit par Expo), les noms sont remplacés par les initiales « B. M. ».
 * Les notifications de partage et de demande d'avis ne sont pas concernées (règles des fonctionnalités 5 et 6).
 */
final class NotificationPatientLabel
{
    /** Types qui concernent un patient : RDV, labo, discussion, photos, résultats, dossier, commandes. */
    public const TYPES = [
        'appointment_request_sent',
        'appointment_created',
        'appointment_confirmed',
        'appointment_confirmed_for_creator',
        'appointment_accepted',
        'appointment_accepted_lab',
        'appointment_updated',
        'appointment_rescheduled',
        'appointment_reassigned',
        'appointment_redispatched',
        'appointment_refused',
        'appointment_expired',
        'appointment_started',
        'appointment_completed',
        'appointment_completed_by_pro',
        'appointment_canceled',
        'appointment_canceled_by_pro',
        'appointment_canceled_by_patient',
        'appointment_canceled_confirmation',
        'preleveur_assigned',
        'preleveur_en_route',
        'preleveur_arrive',
        'nurse_en_route',
        'conversation_message',
        'care_gallery_photo',
        'care_gallery_comment',
        'results_ready',
        'results_available',
        'patient_transmission',
        'patient_transmission_for_doctor',
        'pharmacy_order_created',
        'pharmacy_order_accepted',
        'pharmacy_order_refused',
        'pharmacy_order_complement_requested',
        'pharmacy_order_completed',
        'pharmacy_order_cancelled',
        'pharmacy_order_message',
        'pharmacy_order_prescriptions_added',
        'new_review_on_pro_patient',
    ];

    private const SEPARATOR = ' · ';

    private ?Crypto $crypto;

    public function __construct(private PDO $db, ?Crypto $crypto = null)
    {
        try {
            $this->crypto = $crypto ?? new Crypto();
        } catch (Throwable) {
            $this->crypto = null;
        }
    }

    /**
     * @param array<string, mixed>|null $data
     * @return array{title: string, message: string, push_title: string, push_message: string}
     */
    public function apply(string $recipientId, string $type, string $title, string $message, ?array $data): array
    {
        $out = ['title' => $title, 'message' => $message, 'push_title' => $title, 'push_message' => $message];
        if (!in_array($type, self::TYPES, true)) {
            return $out;
        }
        $people = $this->resolve($data ?? []);
        if ($people === null) {
            return $out;
        }
        $beneficiary = $people['beneficiary'];
        $isOwner = $recipientId !== '' && $recipientId === $people['owner_id'];
        $showName = $beneficiary['full'] !== '' && (!$isOwner || $people['is_relative']);
        // RDV d'un proche reçu par un soignant : le texte désigne la personne soignée, pas le titulaire du compte.
        if ($people['is_relative'] && !$isOwner && $beneficiary['full'] !== '') {
            $title = self::replaceFullName($title, $people['owner'], $beneficiary['full']);
            $message = self::replaceFullName($message, $people['owner'], $beneficiary['full']);
            $out = ['title' => $title, 'message' => $message, 'push_title' => $title, 'push_message' => $message];
        }
        if ($showName && !self::mentions($title . ' ' . $message, $beneficiary)) {
            $out['title'] = $title . self::SEPARATOR . $beneficiary['full'];
        }
        $names = [$beneficiary, $people['owner']];
        $out['push_title'] = self::mask($out['title'], $names);
        $out['push_message'] = self::mask($message, $names);

        return $out;
    }

    /** « Bruno Martin » → « B. M. » ; « Jean-Pierre » → « J.-P. ». */
    public static function initials(string $firstName, string $lastName): string
    {
        return trim(self::initialOf($firstName) . ' ' . self::initialOf($lastName));
    }

    /**
     * Remplace dans un texte les noms et prénoms donnés par leurs initiales (insensible à la casse, mots entiers).
     *
     * @param list<array{first: string, last: string, full: string}> $names
     */
    public static function mask(string $text, array $names): string
    {
        foreach ($names as $name) {
            $first = $name['first'];
            $last = $name['last'];
            foreach ([trim("$first $last"), trim("$last $first")] as $full) {
                if ($first !== '' && $last !== '') {
                    $text = self::replaceWord($text, $full, self::initials($first, $last));
                }
            }
            // Nom ou prénom seul : casse d'origine ou majuscules, pour ne pas toucher « petit » quand le nom est « Petit ».
            foreach ([$last, $first] as $part) {
                if (mb_strlen($part) >= 2) {
                    foreach (array_unique([$part, mb_strtoupper($part)]) as $variant) {
                        $text = self::replaceWord($text, $variant, self::initialOf($part), false);
                    }
                }
            }
        }

        // « … de R. D.. » quand le nom finissait la phrase.
        return (string) preg_replace('/(\p{Lu}\.)\.(?!\.)/u', '$1', $text);
    }

    /**
     * Personne soignée et titulaire du compte, d'après le RDV, la commande ou le patient de la notification.
     *
     * @param array<string, mixed> $data
     * @return array{owner_id: string, is_relative: bool, beneficiary: array{first: string, last: string, full: string}, owner: array{first: string, last: string, full: string}}|null
     */
    private function resolve(array $data): ?array
    {
        $row = null;
        if (!empty($data['appointment_id']) && is_string($data['appointment_id'])) {
            $stmt = $this->db->prepare('SELECT patient_id, relative_id FROM appointments WHERE id = ?');
            $stmt->execute([$data['appointment_id']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } elseif (!empty($data['pharmacy_order_id']) && is_string($data['pharmacy_order_id'])) {
            $stmt = $this->db->prepare('SELECT patient_id, relative_id FROM pharmacy_orders WHERE id = ?');
            $stmt->execute([$data['pharmacy_order_id']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } elseif (!empty($data['patient_id']) && is_string($data['patient_id'])) {
            $row = ['patient_id' => $data['patient_id'], 'relative_id' => null];
        }
        $ownerId = (string) ($row['patient_id'] ?? '');
        if ($ownerId === '' || $this->crypto === null) {
            return null;
        }
        $owner = $this->names('SELECT first_name_encrypted, first_name_dek, last_name_encrypted, last_name_dek FROM profiles WHERE id = ?', [$ownerId]);
        $relativeId = (string) ($row['relative_id'] ?? '');
        $beneficiary = $relativeId !== ''
            ? $this->names('SELECT first_name_encrypted, first_name_dek, last_name_encrypted, last_name_dek FROM patient_relatives WHERE id = ? AND patient_id = ?', [$relativeId, $ownerId])
            : $owner;

        return ['owner_id' => $ownerId, 'is_relative' => $relativeId !== '', 'beneficiary' => $beneficiary, 'owner' => $owner];
    }

    /**
     * @param list<string> $params
     * @return array{first: string, last: string, full: string}
     */
    private function names(string $sql, array $params): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $first = $this->decrypt($row['first_name_encrypted'] ?? null, $row['first_name_dek'] ?? null);
        $last = $this->decrypt($row['last_name_encrypted'] ?? null, $row['last_name_dek'] ?? null);

        return ['first' => $first, 'last' => $last, 'full' => trim("$first $last")];
    }

    private function decrypt(mixed $encrypted, mixed $dek): string
    {
        if ($this->crypto === null || !is_string($encrypted) || $encrypted === '' || !is_string($dek) || $dek === '') {
            return '';
        }
        try {
            return trim($this->crypto->decryptField($encrypted, $dek));
        } catch (Throwable) {
            return '';
        }
    }

    /** @param array{first: string, last: string, full: string} $name */
    private static function replaceFullName(string $text, array $name, string $replacement): string
    {
        if ($name['first'] === '' || $name['last'] === '') {
            return $text;
        }
        foreach ([$name['first'] . ' ' . $name['last'], $name['last'] . ' ' . $name['first']] as $full) {
            $text = self::replaceWord($text, $full, $replacement);
        }

        return $text;
    }

    /** @param array{first: string, last: string, full: string} $name */
    private static function mentions(string $text, array $name): bool
    {
        if ($name['last'] === '' || $name['first'] === '') {
            return $name['full'] !== '' && mb_stripos($text, $name['full']) !== false;
        }

        return self::containsWord($text, $name['first']) && self::containsWord($text, $name['last']);
    }

    private static function initialOf(string $name): string
    {
        $parts = preg_split('/-/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = array_map(static fn (string $p): string => mb_strtoupper(mb_substr(trim($p), 0, 1)) . '.', $parts);

        return implode('-', $initials);
    }

    private static function pattern(string $word, bool $caseInsensitive = true): string
    {
        return '/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/u' . ($caseInsensitive ? 'i' : '');
    }

    private static function containsWord(string $text, string $word): bool
    {
        return preg_match(self::pattern($word), $text) === 1;
    }

    private static function replaceWord(string $text, string $word, string $replacement, bool $caseInsensitive = true): string
    {
        return (string) preg_replace(self::pattern($word, $caseInsensitive), str_replace(['\\', '$'], ['\\\\', '\\$'], $replacement), $text);
    }
}
