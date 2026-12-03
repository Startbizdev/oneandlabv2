import { keepPreviousData, useInfiniteQuery } from '@tanstack/react-query';
import { useIsFocused } from '@react-navigation/native';
import { useAppActive } from '@/lib/hooks/use-app-active';
import { focusedRefetchInterval } from '@/lib/focused-refetch-interval';
import type { Appointment } from '@oneandlab/shared-types';
import type { AppointmentListFilters } from '@oneandlab/shared-types';
import { CACHE_STALE_APPOINTMENTS_LIST_MS } from '@oneandlab/shared-constants';
import { APPOINTMENTS_LIST_PAGE_SIZE } from '@/constants/appointments-pagination';
import { queryKeys } from '@/lib/query-keys';
import { useAuthStore } from '@/store/auth-store';
import { fetchAppointmentsPaginated } from '../api/appointments.service';

/**
 * Liste paginée. Avec `q`, le serveur parcourt la liste (champs chiffrés) : la page suivante
 * reprend à `pagination.next_cursor` au lieu de `page + 1`.
 */
/** Liste affichée : relue régulièrement pour voir les changements des autres (patient, confrère, labo). */
export const APPOINTMENTS_LIST_POLL_MS = 30_000;

export function useInfiniteAppointmentsList(filters: AppointmentListFilters) {
  const focused = useIsFocused();
  const appActive = useAppActive();
  const token = useAuthStore((s) => s.token);
  const isHydrated = useAuthStore((s) => s.isHydrated);
  const pageSize = filters.limit ?? APPOINTMENTS_LIST_PAGE_SIZE;
  const searching = Boolean(filters.q?.trim());

  return useInfiniteQuery({
    queryKey: queryKeys.appointments.infinite(filters),
    queryFn: async ({ pageParam }) => {
      const result = await fetchAppointmentsPaginated({
        ...filters,
        ...(searching ? { cursor: pageParam } : { page: pageParam }),
        limit: pageSize,
      });
      return result;
    },
    initialPageParam: searching ? 0 : 1,
    getNextPageParam: (lastPage) => {
      if (!lastPage.pagination.has_more) return undefined;
      return searching ? lastPage.pagination.next_cursor : lastPage.pagination.page + 1;
    },
    enabled: isHydrated && Boolean(token),
    staleTime: CACHE_STALE_APPOINTMENTS_LIST_MS,
    // Pas pendant une recherche : chaque relecture reparcourt la liste côté serveur.
    refetchInterval: searching ? false : focusedRefetchInterval(APPOINTMENTS_LIST_POLL_MS, focused, appActive),
    refetchIntervalInBackground: false,
    placeholderData: keepPreviousData,
  });
}

export function flattenInfiniteAppointments(
  pages: { appointments: Appointment[] }[] | undefined,
): Appointment[] {
  if (!pages?.length) return [];
  return pages.flatMap((p) => p.appointments);
}
