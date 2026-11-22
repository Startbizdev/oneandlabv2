import type { AppNotification } from '../api/notifications.service';

/** Notification push → forme commune utilisée par la cloche (même routage partout). */
export function pushDataToAppNotification(data: Record<string, unknown>): AppNotification {
  const appointmentId = data.appointment_id ?? data.appointmentId;
  return {
    id: String(data.notification_id ?? data.id ?? ''),
    type: typeof data.type === 'string' ? data.type : undefined,
    appointment_id: appointmentId != null && String(appointmentId) !== '' ? String(appointmentId) : undefined,
    data,
  };
}
