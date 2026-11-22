import type { QueryClient } from '@tanstack/react-query';
import {
  getNotificationAppointmentId,
  notificationShouldRefreshAppointmentsList,
  parseNotificationData,
} from '@oneandlab/shared-utils';
import { invalidatePharmacyOrders } from '@/features/pharmacy-orders/hooks/pharmacy-order-cache';
import { queryKeys } from '@/lib/query-keys';

/**
 * Rafraîchit les données visées par une notification (reçue ou touchée) : sans cela, l'écran ouvert
 * affiche le cache (valable 2 min) et le nouveau message / changement n'apparaît pas.
 */
export function refreshNotificationTarget(
  qc: QueryClient,
  type: string | null | undefined,
  rawData: unknown,
): void {
  const data = parseNotificationData(rawData);
  const appointmentId = getNotificationAppointmentId({ type: type ?? undefined, data }, data);

  if (appointmentId && type === 'conversation_message') {
    void qc.invalidateQueries({ queryKey: queryKeys.appointments.conversation(appointmentId) });
  }
  if (notificationShouldRefreshAppointmentsList(type ?? undefined, data)) {
    void qc.invalidateQueries({ queryKey: queryKeys.appointments.all });
  }
  const orderId = data.pharmacy_order_id != null ? String(data.pharmacy_order_id).trim() : '';
  if (orderId) void invalidatePharmacyOrders(qc, orderId);

  void qc.invalidateQueries({ queryKey: queryKeys.notifications.unread });
}
