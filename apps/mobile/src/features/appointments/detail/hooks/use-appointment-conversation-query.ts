import { useCallback, useEffect, useRef } from 'react';
import { useFocusEffect, useIsFocused } from '@react-navigation/native';
import { useQuery } from '@tanstack/react-query';
import { focusedRefetchInterval } from '@/lib/focused-refetch-interval';
import { useAppActive } from '@/lib/hooks/use-app-active';
import { useManualRefresh } from '@/lib/hooks/use-manual-refresh';
import { queryKeys } from '@/lib/query-keys';
import { fetchConversation, type ConversationThread } from '../api/conversation.service';

const POLL_MS = 15_000;

/** Clé de cache d'un fil : celle d'un RDV reste inchangée (invalidée par les notifications). */
export function conversationQueryKey(thread: ConversationThread) {
  return thread.kind === 'share'
    ? (['patient-shares', thread.id, 'conversation'] as const)
    : queryKeys.appointments.conversation(thread.id);
}

/**
 * Fil toujours relu : à l'ouverture (pas de cache de 2 min), au retour sur l'écran,
 * au retour au premier plan, toutes les 15 s quand l'écran est visible et au tirer-pour-actualiser.
 */
export function useConversationQuery(thread: ConversationThread) {
  const focused = useIsFocused();
  const appActive = useAppActive();
  const threadId = thread.id;
  const query = useQuery({
    queryKey: conversationQueryKey(thread),
    queryFn: async () => {
      const res = await fetchConversation(thread);
      if (!res.success || !res.data) throw new Error(res.error ?? 'Chargement impossible');
      return res.data;
    },
    enabled: !!threadId,
    staleTime: 0,
    refetchOnMount: 'always',
    refetchInterval: focusedRefetchInterval(POLL_MS, focused, appActive),
    refetchIntervalInBackground: false,
  });

  const { refetch } = query;
  const refresh = useCallback(() => refetch({ cancelRefetch: false }), [refetch]);

  useFocusEffect(
    useCallback(() => {
      if (threadId) void refresh();
    }, [threadId, refresh]),
  );

  const wasActive = useRef(appActive);
  useEffect(() => {
    if (appActive && !wasActive.current && focused && threadId) void refresh();
    wasActive.current = appActive;
  }, [appActive, threadId, focused, refresh]);

  const pullRefresh = useManualRefresh(refresh);

  return { ...query, pullRefresh };
}

export function useAppointmentConversationQuery(appointmentId: string) {
  return useConversationQuery({ kind: 'appointment', id: appointmentId });
}
