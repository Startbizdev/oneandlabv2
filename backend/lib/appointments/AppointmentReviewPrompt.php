<?php

declare(strict_types=1);

/**
 * Quand demander un avis au patient sur un RDV terminé :
 * - seulement pour une demande de prise en charge ponctuelle, jamais pour un passage de tournée
 *   (série créée par l'infirmier : passage_series_id ou passage_source = nurse_passage) ;
 * - un seul avis par soignant : déjà noté (sur n'importe quel RDV) → on ne redemande plus ;
 * - lot de soins créé en une fois (creation_batch_id) : une seule invitation, au premier soin terminé.
 * Le RDV qui porte déjà l'avis du patient garde « reviewed_here » pour l'afficher.
 */
final class AppointmentReviewPrompt
{
    /** Passage de tournée récurrente (série de l'infirmier) : aucune demande d'avis ni notification de fin. */
    public static function isTourPassage(array $appointment): bool
    {
        return trim((string) ($appointment['passage_series_id'] ?? '')) !== ''
            || (string) ($appointment['passage_source'] ?? '') === 'nurse_passage';
    }

    /**
     * Invitation à noter (cloche, push, e-mail) au moment où le RDV passe à « terminé ».
     * @param array<string, mixed> $appointment ligne appointments (id, patient_id, type, assigned_*, passage_*, creation_batch_id)
     */
    public static function invitationAllowed(PDO $db, array $appointment): bool
    {
        $patientId = trim((string) ($appointment['patient_id'] ?? ''));
        if ($patientId === '' || self::isTourPassage($appointment)) {
            return false;
        }
        $revieweeId = self::revieweeId($appointment);
        if ($revieweeId === null) {
            return false;
        }
        $already = $db->prepare('SELECT 1 FROM reviews WHERE patient_id = ? AND reviewee_id = ? LIMIT 1');
        $already->execute([$patientId, $revieweeId]);
        if ($already->fetchColumn()) {
            return false;
        }
        $batchId = trim((string) ($appointment['creation_batch_id'] ?? ''));
        if ($batchId !== '') {
            $other = $db->prepare("
                SELECT 1 FROM appointments
                WHERE creation_batch_id = ? AND id <> ? AND status = 'completed'
                LIMIT 1
            ");
            $other->execute([$batchId, (string) ($appointment['id'] ?? '')]);
            if ($other->fetchColumn()) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $appointment
     * @return array{eligible: bool, reviewed_here: bool}
     */
    public static function forPatient(PDO $db, array $appointment, string $patientId): array
    {
        $none = ['eligible' => false, 'reviewed_here' => false];
        if (($appointment['status'] ?? '') !== 'completed' || $patientId === '') {
            return $none;
        }
        $revieweeId = self::revieweeId($appointment);
        if ($revieweeId === null) {
            return $none;
        }

        $here = $db->prepare('SELECT 1 FROM reviews WHERE appointment_id = ? AND patient_id = ? LIMIT 1');
        $here->execute([(string) $appointment['id'], $patientId]);
        if ($here->fetchColumn()) {
            return ['eligible' => false, 'reviewed_here' => true];
        }

        if (self::isTourPassage($appointment)) {
            return $none;
        }

        $already = $db->prepare('SELECT 1 FROM reviews WHERE patient_id = ? AND reviewee_id = ? LIMIT 1');
        $already->execute([$patientId, $revieweeId]);
        if ($already->fetchColumn()) {
            return $none;
        }

        return ['eligible' => true, 'reviewed_here' => false];
    }

    /** Même cible que l'app (reviewee-payload) : infirmier, sinon labo, sinon préleveur. */
    private static function revieweeId(array $appointment): ?string
    {
        $type = (string) ($appointment['type'] ?? '');
        $candidates = $type === 'blood_test'
            ? [$appointment['assigned_lab_id'] ?? null, $appointment['assigned_to'] ?? null]
            : [$appointment['assigned_nurse_id'] ?? null];
        foreach ($candidates as $id) {
            if (is_string($id) && trim($id) !== '') {
                return trim($id);
            }
        }

        return null;
    }
}
