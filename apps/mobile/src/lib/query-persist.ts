import AsyncStorage from '@react-native-async-storage/async-storage';
import { createAsyncStoragePersister } from '@tanstack/query-async-storage-persister';
import type { PersistedClient } from '@tanstack/react-query-persist-client';

/**
 * v2 : l'ancienne clé gardait conversations, historiques et toutes les pages des listes ;
 * le gros bloc relu au démarrage retardait le premier affichage. On repart d'un cache léger.
 */
const PERSIST_KEY = 'oneandlab-rq-cache-v2';
const LEGACY_PERSIST_KEYS = ['oneandlab-rq-cache-v1'];
const MAX_AGE_MS = 7 * 24 * 60 * 60_000;

/** Seules les listes (affichage immédiat au démarrage) sont gardées sur le téléphone. */
const PERSISTED_APPOINTMENT_KINDS = new Set(['list', 'infinite', 'calendar', 'pending-offers']);

void AsyncStorage.multiRemove(LEGACY_PERSIST_KEYS).catch(() => undefined);

/**
 * Listes infinies : seule la première page est enregistrée. Au redémarrage, la liste s'affiche
 * tout de suite et le rafraîchissement ne recharge qu'une page au lieu de toutes celles parcourues.
 */
export function trimPersistedClient(client: PersistedClient): PersistedClient {
  return {
    ...client,
    clientState: {
      ...client.clientState,
      queries: client.clientState.queries.map((query) => {
        const data = query.state.data as { pages?: unknown[]; pageParams?: unknown[] } | undefined;
        if (!data || !Array.isArray(data.pages) || data.pages.length <= 1) return query;
        return {
          ...query,
          state: {
            ...query.state,
            data: { ...data, pages: data.pages.slice(0, 1), pageParams: (data.pageParams ?? []).slice(0, 1) },
          },
        };
      }),
    },
  };
}

export const asyncStoragePersister = createAsyncStoragePersister({
  storage: AsyncStorage,
  key: PERSIST_KEY,
  throttleTime: 2_000,
  serialize: (client) => JSON.stringify(trimPersistedClient(client)),
});

export function shouldPersistQuery(query: {
  queryKey: readonly unknown[];
  state: { status: string; fetchStatus: string };
}): boolean {
  const root = query.queryKey[0];
  if (root !== 'appointments' && root !== 'categories') return false;
  if (query.state.status !== 'success') return false;
  if (root === 'appointments' && !PERSISTED_APPOINTMENT_KINDS.has(String(query.queryKey[1] ?? ''))) {
    return false;
  }
  return true;
}

export const persistQueryOptions = {
  persister: asyncStoragePersister,
  maxAge: MAX_AGE_MS,
  dehydrateOptions: {
    shouldDehydrateQuery: shouldPersistQuery,
  },
};
