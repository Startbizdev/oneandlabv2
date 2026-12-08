<template>
  <DashboardLayout
    :title="title"
    :description="description"
    :loading="loading"
    :error="error"
    :stats-cards="statsCards"
  >
    <template #actions>
      <UButton v-if="error" color="neutral" variant="outline" :loading="loading" :on-click="refresh">Réessayer</UButton>
      <UButton
        :to="`${basePath}/appointments`"
        color="primary"
        size="sm"
        icon="i-lucide-calendar"
      >
        Mes rendez-vous
      </UButton>
    </template>

    <template #main>
    <!-- RDV du jour (date = Aujourd'hui, créneau = Toute la journée ou 9h-11h) -->
    <DashboardTodayAppointments v-if="!todayError"
      :appointments="todayAppointments"
      :loading="loading"
      :base-path="basePath"
      :categories="careCategoriesForCards"
      :format-date-label="() => ''"
    />

    <!-- RDV en attente (date sans heure, créneau = Toute la journée ou 9h-11h) — modal unique dans layout -->
    <DashboardPendingAppointments v-if="!pendingError"
      :appointments="pendingAppointments"
      :base-path="basePath"
      :categories="careCategoriesForCards"
      :format-date-label="(apt) => formatDateOnly(apt.scheduled_at)"
      @open="openAppointmentById"
    />
    </template>

  </DashboardLayout>
</template>

<script setup lang="ts">
import { apiFetch } from '~/utils/api';
import type { CareCategoryRowMinimal } from '~/utils/care-icons';
import {
  parisTodayYmd,
  filterAppointmentsOnParisDay,
  filterPendingUnassignedLabAppointments,
  buildLabDashboardTodayFetchParams,
  buildLabDashboardPendingFetchParams,
} from '~/composables/useAppointmentsList';

type DashboardMode = 'lab' | 'subaccount';

interface Props {
  mode: DashboardMode;
}

const props = defineProps<Props>();

const isLab = computed(() => props.mode === 'lab');
const basePath = computed(() => (props.mode === 'lab' ? '/lab' : '/subaccount'));
const role = computed(() => props.mode);

const title = computed(() =>
  props.mode === 'lab' ? 'Activité du laboratoire' : 'Activité de votre équipe'
);
const description = computed(() =>
  props.mode === 'lab'
    ? 'Vue d\'ensemble de votre activité et de vos rendez-vous.'
    : 'Rendez-vous et activité de ce laboratoire.'
);

const { appointments, loading: loadingToday, error: todayError, fetchAppointments } = useAppointments(`${props.mode}.dashboard.today`);
const { appointments: pendingRows, loading: loadingPending, error: pendingError, fetchAppointments: fetchPending } = useAppointments(`${props.mode}.dashboard.pending`);
const loading = computed(() => loadingToday.value || loadingPending.value);
const statsError = ref<string | null>(null);
const error = computed(() => todayError.value || pendingError.value || statsError.value);

const careCategoriesForCards = ref<CareCategoryRowMinimal[]>([]);

async function loadCareCategoriesForDashboardCards() {
  try {
    const response = await apiFetch('/categories', { method: 'GET' });
    if (response?.success && Array.isArray(response.data) && response.data.length > 0) {
      careCategoriesForCards.value = response.data as CareCategoryRowMinimal[];
    }
  } catch {
    /* ignore */
  }
}

const { openAppointmentModalById } = useAppointmentModal();

function openAppointmentById(appointment: any) {
  if (appointment?.id) openAppointmentModalById(appointment.id);
}

/** Stats dashboard (lab + subaccount) — chargées via /lab/stats?stats_only=1 */
const loadingStats = ref(true);
const labStats = ref<{
  totalAppointments: number;
  todayCount: number;
  monthAppointments: number;
  completionRate: number;
  averageDuration: number;
  byStatus: Record<string, number>;
}>({
  totalAppointments: 0,
  todayCount: 0,
  monthAppointments: 0,
  completionRate: 0,
  averageDuration: 0,
  byStatus: {},
});

/** Valeurs pour les 4 cartes : priorité aux stats API, sinon fallback sur la liste des RDV */
const statsForCards = computed(() => ({
  total: labStats.value.totalAppointments,
  pending: labStats.value.byStatus?.pending ?? 0,
  today: labStats.value.todayCount,
  completed: labStats.value.byStatus?.completed ?? 0,
}));

/** 4 cartes stats (même format que admin) pour DashboardLayout */
const statsCards = computed(() => [
  {
    value: loadingStats.value || statsError.value ? '—' : statsForCards.value.total,
    title: 'Rendez-vous au total',
    to: `${basePath.value}/appointments`,
  },
  {
    value: loadingStats.value || statsError.value ? '—' : statsForCards.value.pending,
    title: 'En attente',
    to: `${basePath.value}/appointments`,
  },
  {
    value: loadingStats.value || statsError.value ? '—' : statsForCards.value.today,
    title: "Aujourd'hui",
    to: `${basePath.value}/appointments`,
  },
  {
    value: loadingStats.value || statsError.value ? '—' : statsForCards.value.completed,
    title: 'Terminés',
    to: null,
  },
]);

const todayAppointments = computed(() =>
  filterAppointmentsOnParisDay(appointments.value, parisTodayYmd()),
);

const pendingAppointments = computed(() =>
  filterPendingUnassignedLabAppointments(pendingRows.value),
);

async function fetchLabStats() {
  loadingStats.value = true;
  statsError.value = null;
  try {
    const res = await apiFetch<{ success: boolean; data?: {
        stats: {
          totalAppointments: number;
          todayCount: number;
          monthAppointments: number;
          completionRate: number;
          averageDuration: number;
          byStatus: Record<string, number>;
        };
    }; error?: string }>('/lab/stats?stats_only=1', { method: 'GET' });
    if (res.success && res.data?.stats) {
      const s = res.data.stats;
      labStats.value = {
        totalAppointments: s.totalAppointments ?? 0,
        todayCount: s.todayCount ?? 0,
        monthAppointments: s.monthAppointments ?? 0,
        completionRate: s.completionRate ?? 0,
        averageDuration: s.averageDuration ?? 0,
        byStatus: s.byStatus ?? {},
      };
    } else { throw new Error('Statistiques indisponibles'); }
  } catch {
    statsError.value = 'Les statistiques sont indisponibles. Réessayez.';
  } finally {
    loadingStats.value = false;
  }
}

onMounted(() => {
  void refresh();
  void loadCareCategoriesForDashboardCards();
});

const refresh = async () => {
  const today = parisTodayYmd();
  await Promise.all([
    fetchAppointments(buildLabDashboardTodayFetchParams(today), { allPages: true }),
    fetchPending(buildLabDashboardPendingFetchParams(), { allPages: true }),
    fetchLabStats(),
  ]);
};

/** Date sans heure (créneau affiché à part : Toute la journée ou 9h-11h) */
function formatDateOnly(date?: string) {
  if (!date) return '';
  return new Date(date).toLocaleDateString('fr-FR', {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  });
}

</script>
