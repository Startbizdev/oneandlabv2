import { useAppColors } from '@/theme/use-app-colors';
import { useCallback, useMemo, useState } from 'react';
import { ActivityIndicator, FlatList, RefreshControl, View } from 'react-native';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { useInfiniteQuery } from '@tanstack/react-query';
import { CalendarDays, Pill } from 'lucide-react-native';
import type { PharmacyOrder } from '@oneandlab/shared-types';
import { queryKeys } from '@/lib/query-keys';
import { EmptyState } from '@/components/ui/EmptyState';
import { ErrorState } from '@/components/ui/ErrorState';
import { FullWidthSegmentBar } from '@/components/ui/FullWidthSegmentBar';
import { SkeletonList } from '@/components/ui/skeletons';
import { AppointmentListRowCard } from '@/features/appointments/components/AppointmentListRowCard';
import { PharmacyOrderCard } from '@/features/pharmacy-orders/components/PharmacyOrderCard';
import { fetchPatientFilePharmacyOrders } from '@/features/pharmacy-orders/api/pharmacy-orders.service';
import type { AppointmentListRow } from '@/utils/appointment-batch';
import { buildAppointmentDisplayRows } from '@/utils/appointment-list-sort';
import { useAuthStore } from '@/store/auth-store';
import { fetchStaffPatientHistoryAppointments } from '../api/patient-profile.service';
import { useStaffPatientProfile } from '../hooks/use-staff-patient-profile';
import { enrichPatientHistoryAppointments } from '../utils/enrich-patient-history-appointments';
import { spacing, useStyles, type Theme } from '@/theme';
import { StackChromeScreen } from '@/navigation/StackChromeScreen';
import { appointmentDetailHref, pharmacyOrderDetailHref } from '@/navigation/role-hrefs';
import type { StaffRoutePrefix } from '@/navigation/role-route-prefix';

interface Props {
  rolePrefix: StaffRoutePrefix;
}

type HistoryTab = 'appointments' | 'orders';

/** Historique d'un patient (vue soignant / pharmacie) : rendez-vous et commandes pharmacie, récents d'abord. */
export function StaffPatientHistoryScreen({ rolePrefix }: Props) {
  const c = useAppColors();
  const styles = useStyles(buildStyles);

  const { id } = useLocalSearchParams<{ id: string }>();
  const patientId = id ?? '';
  const router = useRouter();
  const viewerId = useAuthStore((s) => s.user?.id);
  const listRole = rolePrefix === '/(pro)' ? 'pro' : 'nurse';
  const [tab, setTab] = useState<HistoryTab>('appointments');

  const profileQ = useStaffPatientProfile(patientId);

  const historyQ = useInfiniteQuery({
    queryKey: queryKeys.patients.history(patientId),
    queryFn: ({ pageParam }) => fetchStaffPatientHistoryAppointments(patientId, pageParam),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.hasMore ? last.page + 1 : undefined),
    enabled: Boolean(patientId),
  });

  const ordersQ = useInfiniteQuery({
    queryKey: queryKeys.pharmacyOrders.patientFile(patientId),
    queryFn: ({ pageParam }) => fetchPatientFilePharmacyOrders(patientId, pageParam),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.page < last.pages ? last.page + 1 : undefined),
    enabled: Boolean(patientId),
  });

  const displayRows = useMemo(
    () =>
      buildAppointmentDisplayRows(
        enrichPatientHistoryAppointments(historyQ.data?.pages.flatMap((p) => p.appointments) ?? [], profileQ.data),
        { direction: 'past', groupMode: 'batch' },
      ),
    [historyQ.data, profileQ.data],
  );
  const orders = useMemo(() => ordersQ.data?.pages.flatMap((p) => p.orders) ?? [], [ordersQ.data]);
  const appointmentTotal = historyQ.data?.pages[0]?.total ?? 0;
  const orderTotal = ordersQ.data?.pages[0]?.total ?? 0;

  const renderAppointment = useCallback(
    ({ item: row, index }: { item: AppointmentListRow; index: number }) => (
      <AppointmentListRowCard
        row={row}
        index={index}
        role={listRole}
        viewerId={viewerId}
        onPress={(apt) => router.push(appointmentDetailHref(rolePrefix, apt.id))}
      />
    ),
    [listRole, rolePrefix, router, viewerId],
  );

  const renderOrder = useCallback(
    ({ item }: { item: PharmacyOrder }) => (
      <PharmacyOrderCard
        order={item}
        variant={item.pharmacy_id === viewerId ? 'received' : 'sent'}
        onPress={() => router.push(pharmacyOrderDetailHref(rolePrefix, item.id))}
      />
    ),
    [rolePrefix, router, viewerId],
  );

  if (historyQ.isLoading || profileQ.isLoading) {
    return (
      <StackChromeScreen>
        <View style={styles.loading}>
          <SkeletonList count={4} itemHeight={116} gap={spacing[3]} />
        </View>
      </StackChromeScreen>
    );
  }

  if (profileQ.isError) {
    return (
      <StackChromeScreen>
        <ErrorState title="Patient introuvable" error={profileQ.error} onRetry={() => void profileQ.refetch()} />
      </StackChromeScreen>
    );
  }

  const activeQ = tab === 'appointments' ? historyQ : ordersQ;
  const header = (
    <View style={styles.segments}>
      <FullWidthSegmentBar<HistoryTab>
        segments={[
          { id: 'appointments', label: 'Rendez-vous', Icon: CalendarDays, badge: appointmentTotal || undefined },
          { id: 'orders', label: 'Commandes', Icon: Pill, badge: orderTotal || undefined },
        ]}
        value={tab}
        onChange={setTab}
        accessibilityRole="tablist"
        accessibilityLabel="Type d'historique"
      />
    </View>
  );
  const refreshControl = (
    <RefreshControl
      refreshing={activeQ.isRefetching && !activeQ.isFetchingNextPage}
      onRefresh={() => {
        void activeQ.refetch();
        void profileQ.refetch();
      }}
      tintColor={c.primary}
    />
  );
  const footer = activeQ.isFetchingNextPage ? (
    <ActivityIndicator style={styles.footer} color={c.primary} accessibilityLabel="Chargement de la suite" />
  ) : null;
  const loadMore = () => {
    if (activeQ.hasNextPage && !activeQ.isFetchingNextPage) void activeQ.fetchNextPage();
  };

  return (
    <StackChromeScreen>
      {tab === 'appointments' ? (
        <FlatList
          data={displayRows}
          keyExtractor={(item) => (item.kind === 'batch' ? item.key : item.appointment.id)}
          contentContainerStyle={styles.list}
          showsVerticalScrollIndicator={false}
          ListHeaderComponent={header}
          refreshControl={refreshControl}
          renderItem={renderAppointment}
          onEndReached={loadMore}
          onEndReachedThreshold={0.5}
          ListFooterComponent={footer}
          ListEmptyComponent={
            historyQ.isError ? (
              <ErrorState
                title="Historique indisponible"
                error={historyQ.error}
                onRetry={() => void historyQ.refetch()}
              />
            ) : (
              <EmptyState illustration="history" title="Aucun rendez-vous" />
            )
          }
        />
      ) : (
        <FlatList
          data={orders}
          keyExtractor={(item) => item.id}
          contentContainerStyle={styles.list}
          showsVerticalScrollIndicator={false}
          ListHeaderComponent={header}
          refreshControl={refreshControl}
          renderItem={renderOrder}
          ItemSeparatorComponent={() => <View style={styles.separator} />}
          onEndReached={loadMore}
          onEndReachedThreshold={0.5}
          ListFooterComponent={footer}
          ListEmptyComponent={
            ordersQ.isLoading ? (
              <SkeletonList count={3} itemHeight={96} gap={spacing[3]} />
            ) : ordersQ.isError ? (
              <ErrorState
                title="Commandes indisponibles"
                error={ordersQ.error}
                onRetry={() => void ordersQ.refetch()}
              />
            ) : (
              <EmptyState illustration="pharmacy" title="Aucune commande pharmacie" />
            )
          }
        />
      )}
    </StackChromeScreen>
  );
}

function buildStyles({ colors: c }: Theme) {
  return {
    loading: {
      minWidth: 0,
      flex: 1,
      paddingHorizontal: spacing[4],
      paddingTop: spacing[4],
      backgroundColor: c.background,
    },
    list: {
      minWidth: 0,
      paddingHorizontal: spacing[4],
      paddingTop: spacing[4],
      paddingBottom: spacing[10],
      flexGrow: 1,
      backgroundColor: c.background,
    },
    segments: { minWidth: 0, paddingBottom: spacing[3] },
    separator: { height: spacing[3] },
    footer: { paddingVertical: spacing[4] },
  };
}
