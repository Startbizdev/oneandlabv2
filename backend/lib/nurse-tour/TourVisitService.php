<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../HttpStatusException.php';
require_once __DIR__ . '/../DbSchemaCache.php';
require_once __DIR__ . '/NurseTourService.php';
require_once __DIR__ . '/../../models/Appointment.php';
require_once __DIR__ . '/../../lib/NotificationService.php';
require_once __DIR__ . '/../AppTimezone.php';
require_once __DIR__ . '/../nurse-collaboration/NurseCollaboration.php';

final class TourVisitService
{
    private PDO $db;
    private Appointment $appointments;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? nurse_tour_db();
        $this->appointments = new Appointment();
    }

    /**
     * @return array<string, mixed>
     */
    public function updateStopStatus(
        string $nurseId,
        string $stopId,
        string $status,
        ?string $skipReason = null,
        bool $finalizeAppointment = false,
    ): array {
        $allowed = ['todo', 'en_route', 'on_site', 'done', 'skipped'];
        if (!in_array($status, $allowed, true)) {
            throw new InvalidArgumentException('Statut invalide');
        }

        $row = $this->loadStopForNurse($nurseId, $stopId);
        $visitedAt = in_array($status, ['done', 'on_site'], true) ? date('Y-m-d H:i:s') : null;

        $upd = $this->db->prepare('
            UPDATE nurse_tour_stops
            SET visit_status = ?, visited_at = ?, skip_reason = ?, updated_at = NOW()
            WHERE id = ?
        ');
        $upd->execute([$status, $visitedAt, $skipReason, $stopId]);
        // Titulaire et confrère ont chacun leur plan : le passage est le même, son suivi aussi.
        $this->db->prepare('
            UPDATE nurse_tour_stops
            SET visit_status = ?, visited_at = ?, skip_reason = ?, updated_at = NOW()
            WHERE appointment_id = ? AND id <> ?
        ')->execute([$status, $visitedAt, $skipReason, (string) ($row['appointment_id'] ?? ''), $stopId]);

        $aptId = (string) ($row['appointment_id'] ?? '');
        if ($status === 'en_route') {
            $this->maybeNotifyPatientNurseEnRoute($row, $stopId, $nurseId, $aptId);
        } elseif ($status === 'on_site') {
            $this->appointments->updateStatus($aptId, 'inProgress', $nurseId, 'nurse', 'Tournée — sur place');
        } elseif ($status === 'done' && $finalizeAppointment) {
            $this->appointments->updateStatus($aptId, 'completed', $nurseId, 'nurse', 'Passage terminé');
        } elseif ($status === 'todo') {
            $this->maybeRevertCompletedAppointmentSilently($aptId, $nurseId);
        }

        $tourDate = (string) ($row['tour_date'] ?? nurse_tour_parse_date(null));
        $service = new NurseTourService($this->db);

        return $service->getTour($nurseId, $tourDate);
    }

    /**
     * Coche / décoche un soin du passage. Tous les soins cochés → passage effectué ;
     * un soin décoché sur un passage effectué → passage à refaire.
     *
     * @return array<string, mixed>
     */
    public function setItemDone(string $nurseId, string $stopId, string $itemId, bool $done): array
    {
        if (!DbSchemaCache::tableHasColumn($this->db, 'appointment_nursing_items', 'done_at')) {
            throw new RuntimeException('Migration 120 requise (appointment_nursing_items.done_at)');
        }
        $row = $this->loadStopForNurse($nurseId, $stopId);
        $aptId = (string) ($row['appointment_id'] ?? '');
        $exists = $this->db->prepare('SELECT 1 FROM appointment_nursing_items WHERE id = ? AND appointment_id = ?');
        $exists->execute([$itemId, $aptId]);
        if (!$exists->fetchColumn()) {
            throw HttpStatusException::notFound('Soin introuvable pour ce passage');
        }
        $this->db->prepare('
            UPDATE appointment_nursing_items
            SET done_at = IF(?, COALESCE(done_at, ?), NULL)
            WHERE id = ? AND appointment_id = ?
        ')->execute([$done ? 1 : 0, date('Y-m-d H:i:s'), $itemId, $aptId]);

        $count = $this->db->prepare('
            SELECT COUNT(*) AS total, SUM(done_at IS NOT NULL) AS done
            FROM appointment_nursing_items WHERE appointment_id = ?
        ');
        $count->execute([$aptId]);
        $totals = $count->fetch(PDO::FETCH_ASSOC) ?: [];
        $allDone = (int) ($totals['total'] ?? 0) > 0 && (int) ($totals['done'] ?? 0) === (int) $totals['total'];
        $visit = (string) ($row['visit_status'] ?? 'todo');

        if ($done && $allDone && !in_array($visit, ['done', 'skipped'], true)) {
            return $this->updateStopStatus($nurseId, $stopId, 'done');
        }
        if (!$done && $visit === 'done') {
            return $this->updateStopStatus($nurseId, $stopId, 'todo');
        }

        return (new NurseTourService($this->db))->getTour($nurseId, (string) ($row['tour_date'] ?? nurse_tour_parse_date(null)));
    }

    /**
     * @param array<string, mixed>|string|null $availabilityPayload
     * @return array<string, mixed>
     */
    public function rescheduleStop(
        string $nurseId,
        string $stopId,
        string $scheduledAt,
        array|string|null $availabilityPayload = null,
    ): array {
        $row = $this->loadStopForNurse($nurseId, $stopId);
        $aptId = (string) ($row['appointment_id'] ?? '');

        [$nurseSql, $nurseParams] = NurseCollaboration::assignedOrSharedSql('a', $nurseId, $this->db);
        $stmt = $this->db->prepare("
            SELECT a.*
            FROM appointments a
            WHERE a.id = ? AND a.type = 'nursing' AND {$nurseSql}
              AND a.status IN ('confirmed','inProgress','planned')
            LIMIT 1
        ");
        $stmt->execute([$aptId, ...$nurseParams]);
        $aptRow = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$aptRow) {
            throw new RuntimeException('RDV introuvable ou non assigné');
        }

        $decoded = $this->appointments->decryptRowForList($aptRow, $nurseId, 'nurse');
        $formData = is_array($decoded['form_data'] ?? null) ? $decoded['form_data'] : [];
        $availability = $this->parseAvailabilityPayload($availabilityPayload ?? ($formData['availability'] ?? null));

        if ($availability !== null) {
            $formData['availability'] = json_encode($availability, JSON_UNESCAPED_UNICODE);
        }

        $scheduled = $this->parseScheduledAtParis($scheduledAt, $availability);

        $this->appointments->update($aptId, [
            'scheduled_at' => AppTimezone::sqlDateTime($scheduled),
            'form_data' => $formData,
        ], $nurseId, 'nurse');

        $tourDate = (string) ($row['tour_date'] ?? '');
        if ($tourDate === '') {
            $tourDate = AppTimezone::format('Y-m-d', $scheduled);
        }

        $service = new NurseTourService($this->db);

        return $service->getTour($nurseId, $tourDate);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseAvailabilityPayload(mixed $raw): ?array
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_array($raw)) {
            return $raw;
        }
        if (!is_string($raw)) {
            return null;
        }
        try {
            $parsed = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        return is_array($parsed) ? $parsed : null;
    }

    /**
     * @param array<string, mixed>|null $availability
     */
    private function parseScheduledAtParis(string $scheduledAt, ?array $availability): DateTimeImmutable
    {
        $raw = trim($scheduledAt);
        if ($raw === '') {
            throw new InvalidArgumentException('Date/heure invalide');
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            $hour = 9;
            $minute = 0;
            $type = (string) ($availability['type'] ?? '');
            if ($type === 'all_day') {
                $hour = 0;
            } elseif ($type === 'custom' && is_array($availability['range'] ?? null) && count($availability['range']) === 2) {
                $hour = (int) floor((float) $availability['range'][0]);
            }
            $raw = sprintf('%s %02d:%02d:00', $raw, max(0, min(23, $hour)), $minute);
        }

        $dt = AppTimezone::parseSqlDateTime($raw);
        if ($dt === null) {
            throw new InvalidArgumentException('Date/heure invalide');
        }

        return $dt;
    }

    /**
     * @return array<string, mixed>
     */
    private function loadStopForNurse(string $nurseId, string $stopId): array
    {
        // L'arrêt reste dans le plan jusqu'à la prochaine synchro : l'accès au RDV est revérifié (binôme retiré, RDV réassigné).
        [$nurseSql, $nurseParams] = NurseCollaboration::assignedOrSharedSql('a', $nurseId, $this->db);
        $stmt = $this->db->prepare("
            SELECT s.*, p.nurse_id, p.tour_date
            FROM nurse_tour_stops s
            INNER JOIN nurse_tour_plans p ON p.id = s.tour_plan_id
            INNER JOIN appointments a ON a.id = s.appointment_id
            WHERE s.id = ? AND p.nurse_id = ? AND {$nurseSql}
            LIMIT 1
        ");
        $stmt->execute([$stopId, $nurseId, ...$nurseParams]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw HttpStatusException::notFound('Stop introuvable');
        }

        return $row;
    }

    private function maybeRevertCompletedAppointmentSilently(string $aptId, string $nurseId): void
    {
        if ($aptId === '') {
            return;
        }

        [$nurseSql, $nurseParams] = NurseCollaboration::assignedOrSharedSql('a', $nurseId, $this->db);
        $this->db->prepare("
            UPDATE appointments a
            SET a.status = ?, a.completed_at = NULL, a.updated_at = NOW()
            WHERE a.id = ? AND a.status = 'completed' AND {$nurseSql}
        ")->execute(['confirmed', $aptId, ...$nurseParams]);
    }

    private function maybeNotifyPatientNurseEnRoute(array $row, string $stopId, string $nurseId, string $aptId): void
    {
        if (!empty($row['notif_nurse_en_route_sent_at'])) {
            return;
        }

        $stmt = $this->db->prepare('SELECT patient_id FROM appointments WHERE id = ? LIMIT 1');
        $stmt->execute([$aptId]);
        $patientId = $stmt->fetchColumn();
        if (!$patientId) {
            return;
        }

        require_once __DIR__ . '/../../models/User.php';
        $userModel = new User();
        $nurse = $userModel->getById($nurseId, 'system', 'system');
        $first = $nurse ? trim((string) ($nurse['first_name'] ?? '')) : '';
        $last = $nurse ? trim((string) ($nurse['last_name'] ?? '')) : '';
        $fullName = trim($first . ' ' . $last);
        if ($fullName === '') {
            $fullName = 'Votre infirmier·ère';
        }

        try {
            (new NotificationService())->notifyPatientNurseEnRoute(
                (string) $patientId,
                $aptId,
                $nurseId,
                $fullName,
            );
            $this->db->prepare('
                UPDATE nurse_tour_stops SET notif_nurse_en_route_sent_at = NOW() WHERE id = ?
            ')->execute([$stopId]);
        } catch (Throwable $e) {
            error_log('[TourVisitService::maybeNotifyPatientNurseEnRoute] ' . $e->getMessage());
        }
    }
}
