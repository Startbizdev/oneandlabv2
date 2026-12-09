<?php

declare(strict_types=1);

require_once __DIR__ . '/../InferGenderFromFrenchFirstName.php';

require_once __DIR__ . '/../Crypto.php';
require_once __DIR__ . '/../AddressDisplayFr.php';
require_once __DIR__ . '/../AppointmentBeneficiary.php';

/**
 * Libellés du partage : signature du professionnel, formule d'appel du destinataire,
 * identité minimale de la personne soignée (titulaire ou proche) et secteur (ville + arrondissement).
 */
final class PatientShareProfiles
{
    /** Professions proposées pour un destinataire (clé stockée → libellé). */
    public const PROFESSIONS = [
        'medecin' => 'Médecin généraliste',
        'medecin_specialiste' => 'Médecin spécialiste',
        'infirmier' => 'Infirmier',
        'ipa' => 'Infirmier en pratique avancée (IPA)',
        'kine' => 'Kinésithérapeute',
        'pharmacien' => 'Pharmacien',
        'sage_femme' => 'Sage-femme',
        'autre' => 'Autre professionnel de santé',
    ];

    public function __construct(private PDO $db, private Crypto $crypto)
    {
    }

    public static function isDoctor(string $profession): bool
    {
        return in_array($profession, ['medecin', 'medecin_specialiste'], true);
    }

    /** Profession d'un compte (rôle + emploi déclaré à l'inscription) → clé de PROFESSIONS. */
    public static function professionKeyFor(string $role, string $emploi): string
    {
        if ($role === 'nurse') {
            return str_contains(mb_strtolower($emploi), 'ipa') ? 'ipa' : 'infirmier';
        }
        $e = mb_strtolower(trim($emploi));

        return match (true) {
            str_contains($e, 'spécialiste') || str_contains($e, 'specialiste') => 'medecin_specialiste',
            str_starts_with($e, 'médecin') || str_starts_with($e, 'medecin') => 'medecin',
            str_contains($e, 'ipa') => 'ipa',
            str_contains($e, 'kiné') || str_contains($e, 'kine') => 'kine',
            str_contains($e, 'pharmacien') => 'pharmacien',
            str_contains($e, 'sage-femme') || str_contains($e, 'sage femme') => 'sage_femme',
            default => 'autre',
        };
    }

    /** « Bonjour Docteur Martin » pour un médecin, « Bonjour Julie » pour les autres. */
    public static function salutation(string $profession, string $firstName, string $lastName): string
    {
        if (self::isDoctor($profession) && trim($lastName) !== '') {
            return 'Bonjour Docteur ' . trim($lastName);
        }
        $first = trim($firstName);

        return $first !== '' ? 'Bonjour ' . $first : 'Bonjour';
    }

    /** Signature du professionnel qui partage : « Shany A., infirmière ». */
    public function sharerLabel(string $profileId): string
    {
        $stmt = $this->db->prepare('
            SELECT role, emploi, first_name_encrypted, first_name_dek, last_name_encrypted, last_name_dek,
                   gender_encrypted, gender_dek
            FROM profiles WHERE id = ? LIMIT 1
        ');
        $stmt->execute([$profileId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $first = $this->decrypt($row['first_name_encrypted'] ?? null, $row['first_name_dek'] ?? null);
        $last = $this->decrypt($row['last_name_encrypted'] ?? null, $row['last_name_dek'] ?? null);
        $gender = strtolower($this->decrypt($row['gender_encrypted'] ?? null, $row['gender_dek'] ?? null));
        if ($gender === '' && $first !== '') {
            // Genre non renseigné : déduit du prénom (« Shany A., infirmière »), sinon forme neutre.
            $gender = (string) InferGenderFromFrenchFirstName::infer($first);
        }
        $name = trim($first . ($last !== '' ? ' ' . mb_strtoupper(mb_substr($last, 0, 1)) . '.' : ''));
        $profession = self::sharerProfession((string) ($row['role'] ?? ''), (string) ($row['emploi'] ?? ''), $gender);

        return trim(($name !== '' ? $name : 'Un professionnel de santé') . ($profession !== '' ? ', ' . $profession : ''));
    }

    private static function sharerProfession(string $role, string $emploi, string $gender): string
    {
        $female = in_array($gender, ['f', 'female', 'femme'], true);
        $male = in_array($gender, ['m', 'male', 'homme', 'h'], true);
        if ($role === 'nurse') {
            return $female ? 'infirmière' : ($male ? 'infirmier' : 'infirmier(ère)');
        }
        if ($role === 'preleveur') {
            return $female ? 'préleveuse' : ($male ? 'préleveur' : 'préleveur(se)');
        }
        $emploi = trim($emploi);
        if ($role === 'pro' && $emploi !== '' && $emploi !== 'Autre') {
            return mb_strtolower(mb_substr($emploi, 0, 1)) . mb_substr($emploi, 1);
        }

        return 'professionnel de santé';
    }

    /**
     * Personne soignée du RDV (proche si relative_id) : prénom, nom, âge, sexe, adresse du soin, secteur.
     *
     * @param array<string, mixed> $appointment patient_id, relative_id, address_encrypted, address_dek
     * @return array{first_name: string, last_name: string, age: ?int, gender: ?string, address: string, sector: string}
     */
    public function beneficiary(array $appointment): array
    {
        $patientId = (string) ($appointment['patient_id'] ?? '');
        $relativeId = (string) ($appointment['relative_id'] ?? '');
        if ($relativeId !== '') {
            $stmt = $this->db->prepare('SELECT first_name_encrypted, first_name_dek, last_name_encrypted, last_name_dek FROM patient_relatives WHERE id = ? AND patient_id = ?');
            $stmt->execute([$relativeId, $patientId]);
        } else {
            $stmt = $this->db->prepare('SELECT first_name_encrypted, first_name_dek, last_name_encrypted, last_name_dek FROM profiles WHERE id = ?');
            $stmt->execute([$patientId]);
        }
        $names = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $birth = AppointmentBeneficiary::birthAndGender($this->db, $this->crypto, $appointment);
        $address = $this->appointmentAddress($appointment);

        return [
            'first_name' => $this->decrypt($names['first_name_encrypted'] ?? null, $names['first_name_dek'] ?? null),
            'last_name' => $this->decrypt($names['last_name_encrypted'] ?? null, $names['last_name_dek'] ?? null),
            'age' => AppointmentBeneficiary::ageFromBirthDate($birth['birth_date']),
            'gender' => self::genderLabel($birth['gender']),
            'address' => $address,
            'sector' => self::sector($address),
        ];
    }

    /** Secteur sans rue : « Marseille 3e » à Paris, Lyon et Marseille, sinon la ville seule. */
    public static function sector(string $address): string
    {
        if (!preg_match('/\b(\d{5})\b\s*([^,]*)/u', $address, $m)) {
            return '';
        }
        $district = AddressDisplayFr::cityDistrictLabel($m[1]);
        if ($district !== null) {
            return $district;
        }
        $city = trim((string) preg_replace('/\bFrance$/iu', '', trim($m[2])));

        return $city;
    }

    public static function genderLabel(?string $gender): ?string
    {
        $g = strtolower(trim((string) $gender));
        if (in_array($g, ['f', 'female', 'femme'], true)) {
            return 'Femme';
        }
        if (in_array($g, ['m', 'male', 'homme', 'h'], true)) {
            return 'Homme';
        }

        return null;
    }

    /** @param array<string, mixed> $appointment */
    private function appointmentAddress(array $appointment): string
    {
        $raw = $this->decrypt($appointment['address_encrypted'] ?? null, $appointment['address_dek'] ?? null);
        $decoded = json_decode($raw, true);
        if (is_array($decoded) && isset($decoded['label'])) {
            return trim((string) $decoded['label']);
        }

        return trim($raw);
    }

    public function decrypt(mixed $encrypted, mixed $dek): string
    {
        if (!is_string($encrypted) || $encrypted === '' || !is_string($dek) || $dek === '') {
            return '';
        }
        try {
            return trim($this->crypto->decryptField($encrypted, $dek));
        } catch (Throwable) {
            return '';
        }
    }
}
