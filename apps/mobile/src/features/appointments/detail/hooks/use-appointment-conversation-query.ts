import { useCallback, useEffect, useRef } from 'react';
import { useFocusEffect, useIsFocused } from '@react-navigation/native';
import { useQuery } from '@tanstack/react-query';
import { focusedRefetchInterval } from '@/lib/focused-refetch-interval';
import { useAppActive } from '@/lib/hooks/use-app-active';
import { useManualRefresh } from '@/lib/hooks/use-manual-refresh';
import { queryKeys } from '@/lib/query-keys';
import { fetchAppointmentConversation } from '../api/conversation.service';

const POLL_MS = 15_000;

/**
 * Fil d'un rendez-vous toujours relu : à l'ouverture (pas de cache de 2 min), au retour sur l'écran,
 * au retour au premier plan, toutes les 15 s quand l'écran est visible et au tirer-pour-actualiser.
 */
export function useAppointmentConversationQuery(appointmentId: string) {
  const focused = useIsFocused();
  const appActive = useAppActive();
  const query = useQuery({
    queryKey: queryKeys.appointments.conversation(appointmentId),
    queryFn: async () => {
      const res = await fetchAppointmentConversation(appointmentId);
      if (!res.success || !res.data) throw new Error(res.error ?? 'Chargement impossible');
      return res.data;
    },
    enabled: !!appointmentId,
    staleTime: 0,
    refetchOnMount: 'always',
    refetchInterval: focusedRefetchInterval(POLL_MS, focused, appActive),
    refetchIntervalInBackground: false,
  });

  const { refetch } = query;
  const refresh = useCallback(() => refetch({ cancelRefetch: false }), [refetch]);

  useFocusEffect(
    useCallback(() => {
      if (appointmentId) void refresh();
    }, [appointmentId, refresh]),
  );

  const wasActive = useRef(appActive);
  useEffect(() => {
    if (appActive && !wasActive.current && focused && appointmentId) void refresh();
    wasActive.current = appActive;
  }, [appActive, appointmentId, focused, refresh]);

  const pullRefresh = useManualRefresh(refresh);

  return { ...query, pullRefresh };
}
