import { useEffect, useRef } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import {
  getNotificationAppointmentId,
  notificationShouldRefreshAppointmentsList,
  parseNotificationData,
} from '@oneandlab/shared-utils';
import { queryKeys } from '@/lib/query-keys';
import { useNotificationPolling } from '@/features/notifications/hooks/use-notification-polling';
import { useAuthStore } from '@/store/auth-store';
import {
  NURSE_TOUR_QUERY_ROOT,
  NURSE_TOUR_SUMMARY_QUERY_ROOT,
} from '@/features/tournee-nurse/hooks/nurse-tour-query';

export type NotificationRefreshTracker = { initialized: boolean; seenIds: Set<string> };

type PolledNotification = { id: string | number; type?: string | null; appointment_id?: string | null; data?: unknown };

/**
 * Premier relevé = déjà vu (même vide) ; ensuite, toute nouvelle notification liée à un RDV
 * (« RDV confirmé », etc.) demande un rafraîchissement des listes.
 */
export function shouldRefreshAppointmentsFromNotifications(
  tracker: NotificationRefreshTracker,
  data: readonly PolledNotification[],
): boolean {
  if (!tracker.initialized) {
    tracker.seenIds = new Set(data.map((n) => String(n.id)));
    tracker.initialized = true;
    return false;
  }

  let shouldRefresh = false;
  for (const n of data) {
    const id = String(n.id);
    if (tracker.seenIds.has(id)) continue;
    tracker.seenIds.add(id);
    if (notificationShouldRefreshAppointmentsList(n.type, n.data)) {
      shouldRefresh = true;
    }
  }
  return shouldRefresh;
}

/**
 * Invalide le cache RDV quand une notification pertinente arrive (polling).
 */
export function useAppointmentsRefreshOnNotifications(enabled = true) {
  const qc = useQueryClient();
  const token = useAuthStore((s) => s.token);
  const { data } = useNotificationPolling(enabled && Boolean(token));
  const trackerRef = useRef<NotificationRefreshTracker>({ initialized: false, seenIds: new Set() });

  useEffect(() => {
    if (!enabled || !data) return;
    // Nouveau message d'un rendez-vous : le fil concerné est relu (sinon il reste en cache 2 min).
    const known = trackerRef.current.initialized ? new Set(trackerRef.current.seenIds) : null;
    if (shouldRefreshAppointmentsFromNotifications(trackerRef.current, data)) {
      void qc.invalidateQueries({ queryKey: queryKeys.appointments.all });
      // La tournée affiche les mêmes RDV : elle suit (RDV accepté, déplacé, binôme ajouté…).
      void qc.invalidateQueries({ queryKey: NURSE_TOUR_QUERY_ROOT });
      void qc.invalidateQueries({ queryKey: NURSE_TOUR_SUMMARY_QUERY_ROOT });
    }
    if (!known) return;
    for (const n of data) {
      if (known.has(String(n.id)) || n.type !== 'conversation_message') continue;
      const appointmentId = getNotificationAppointmentId(n, parseNotificationData(n.data));
      if (appointmentId) void qc.invalidateQueries({ queryKey: queryKeys.appointments.conversation(appointmentId) });
    }
  }, [data, enabled, qc]);
}
