import { AppState } from 'react-native';
import { focusManager, QueryClient } from '@tanstack/react-query';
import { CACHE_STALE_APPOINTMENTS_LIST_MS } from '@oneandlab/shared-constants';

/**
 * Retour dans l'app (premier plan) = « focus » pour React Query : les écrans affichés
 * rechargent leurs données périmées sans devoir quitter et relancer l'app.
 */
focusManager.setEventListener((handleFocus) => {
  const sub = AppState.addEventListener('change', (status) => handleFocus(status === 'active'));
  return () => sub.remove();
});

export const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 2,
      staleTime: CACHE_STALE_APPOINTMENTS_LIST_MS,
      gcTime: 24 * 60 * 60_000,
      networkMode: 'offlineFirst',
      // Ne recharge que les données périmées (staleTime) des écrans affichés.
      refetchOnWindowFocus: true,
      refetchOnReconnect: true,
      refetchIntervalInBackground: false,
    },
    mutations: {
      retry: 1,
      networkMode: 'offlineFirst',
    },
  },
});
