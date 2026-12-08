<template>
  <AppPageShell class="space-y-8">
    <template #pageHeader>
    <AppPageHeader :edge-bleed="false" 
      title="Statistiques"
      description="Suivez les prélèvements et l’activité de votre équipe."
    >
      <template #actions>
        <UButton
          color="primary"
          variant="solid"
          icon="i-lucide-list"
          to="/lab/appointments"
        >
          Voir les rendez-vous
        </UButton>
      </template>
    </AppPageHeader>
  </template>

    <ListSkeleton v-if="loading" variant="cards" :count="4" label="Chargement des statistiques" />

    <UAlert v-else-if="loadError" title="Statistiques indisponibles" :description="loadError" color="error" variant="subtle" :actions="[{ label: 'Réessayer', onClick: fetchStats }]" />
    <template v-else>
      <StatTiles :items="kpiItems" />

      <!-- Répartition par équipe (vue laboratoire) : un tableau sobre, une ligne par équipe. -->
      <section v-if="isLabView && byAssignedLab?.length" aria-labelledby="stats-team-title" class="space-y-3">
        <div>
          <h2 id="stats-team-title" class="font-display text-[17px] font-bold text-ink dark:text-white">Activité par équipe</h2>
          <p class="mt-0.5 text-[13px] text-ink-soft">Rendez-vous attribués au laboratoire et à ses équipes.</p>
        </div>
        <ul class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line sm:hidden dark:divide-gray-800 dark:ring-gray-800" role="list">
          <li v-for="row in byAssignedLab" :key="row.id" class="px-4 py-3">
            <p class="truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ row.displayName }}</p>
            <p class="text-[13px] tabular-nums text-ink-soft">
              {{ teamRoleLabel(row.role) }} · {{ row.total }} au total · {{ row.month }} ce mois · {{ row.completionRate }} % terminés
            </p>
          </li>
        </ul>
        <div class="hidden overflow-x-auto rounded-[18px] ring-1 ring-line sm:block dark:ring-gray-800">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-line text-[13px] text-ink-soft dark:border-gray-800">
                <th scope="col" class="px-4 py-3 text-left font-normal">Équipe</th>
                <th scope="col" class="px-4 py-3 text-left font-normal">Type</th>
                <th scope="col" class="px-4 py-3 text-right font-normal">Total</th>
                <th scope="col" class="px-4 py-3 text-right font-normal">Ce mois</th>
                <th scope="col" class="px-4 py-3 text-right font-normal">Aujourd’hui</th>
                <th scope="col" class="px-4 py-3 text-right font-normal">Terminés</th>
                <th scope="col" class="px-4 py-3 text-right font-normal">Taux</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-line dark:divide-gray-800">
              <tr v-for="row in byAssignedLab" :key="row.id">
                <th scope="row" class="px-4 py-3 text-left font-display font-bold text-ink dark:text-white">{{ row.displayName }}</th>
                <td class="px-4 py-3 text-ink-soft">{{ teamRoleLabel(row.role) }}</td>
                <td class="px-4 py-3 text-right tabular-nums text-ink dark:text-white">{{ row.total }}</td>
                <td class="px-4 py-3 text-right tabular-nums text-ink dark:text-white">{{ row.month }}</td>
                <td class="px-4 py-3 text-right tabular-nums text-ink dark:text-white">{{ row.today }}</td>
                <td class="px-4 py-3 text-right tabular-nums text-ink dark:text-white">{{ row.completed }}</td>
                <td class="px-4 py-3 text-right tabular-nums text-ink dark:text-white">{{ row.completionRate }} %</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <div class="grid grid-cols-1 gap-10 lg:grid-cols-2">
        <!-- Répartition par statut : une seule couleur, la longueur porte l'information. -->
        <section aria-labelledby="stats-status-title" class="space-y-3">
          <h2 id="stats-status-title" class="font-display text-[17px] font-bold text-ink dark:text-white">Répartition par statut</h2>
          <p v-if="stats.totalAppointments === 0" class="text-[13px] text-ink-soft">Aucun rendez-vous enregistré.</p>
          <ul v-else class="space-y-3" role="list">
            <li v-for="(count, status) in stats.byStatus" :key="status" class="grid grid-cols-[7rem_minmax(0,1fr)_2.5rem] items-center gap-3">
              <span class="truncate text-[13px] text-ink dark:text-gray-200">{{ getStatusLabel(status) }}</span>
              <div class="h-2 overflow-hidden rounded-full bg-mist dark:bg-gray-800" aria-hidden="true">
                <div class="h-full rounded-full bg-ink transition-[width] duration-500 dark:bg-white" :style="{ width: `${barWidth(count)}%` }" />
              </div>
              <span class="text-right text-[13px] tabular-nums text-ink dark:text-white">{{ count }}</span>
            </li>
          </ul>
        </section>

        <!-- Derniers rendez-vous créés : une ligne chacun, le détail est sur la fiche. -->
        <section aria-labelledby="stats-recent-title" class="space-y-3">
          <h2 id="stats-recent-title" class="font-display text-[17px] font-bold text-ink dark:text-white">Derniers rendez-vous</h2>
          <p v-if="recentAppointments.length === 0" class="text-[13px] text-ink-soft">Les rendez-vous récents apparaîtront ici.</p>
          <ul v-else class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
            <li v-for="appointment in recentAppointments" :key="appointment.id">
              <NuxtLink
                :to="`/lab/appointments/${appointment.id}`"
                class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-mist/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-900"
              >
                <span class="min-w-0 flex-1">
                  <span class="block truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ recentPatientName(appointment) }}</span>
                  <span class="block truncate text-[13px] text-ink-soft">{{ formatDateTime(appointment.scheduled_at) }}<template v-if="appointment.assigned_to_display_name"> · {{ appointment.assigned_to_display_name }}</template></span>
                </span>
                <UBadge v-if="statusNeedsAttention(appointment.status)" :color="appointment.status === 'pending' ? 'warning' : 'neutral'" variant="subtle" :label="getStatusLabel(appointment.status)" class="shrink-0" />
                <UIcon name="i-lucide-chevron-right" class="size-4 shrink-0 text-ink-faint" aria-hidden="true" />
              </NuxtLink>
            </li>
          </ul>
        </section>
      </div>
    </template>
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: ['lab', 'subaccount'],
});

useHead({
  title: 'Statistiques – Cary',
});

import { apiFetch } from '~/utils/api';
import { parseAppointmentDateFrance } from '@oneandlab/shared-utils';

const loading = ref(true);
const loadError = ref('');
const appointments = ref<any[]>([]);
const stats = ref({
  totalAppointments: 0,
  monthAppointments: 0,
  completionRate: 0,
  averageDuration: 0,
  byStatus: {} as Record<string, number>,
  byType: { blood_test: 0, nursing: 0 } as Record<string, number>,
});
const isLabView = ref(false);
const teamSummary = ref<{ total: number; lab: number; subaccounts: number; preleveurs: number } | null>(null);
const byAssignedLab = ref<Array<{
  id: string;
  displayName: string;
  role: string;
  total: number;
  month: number;
  today: number;
  completed: number;
  completionRate: number;
  byStatus: Record<string, number>;
}>>([]);

const fetchStats = async () => {
  loading.value = true;
  loadError.value = '';
  try {
    const res = await apiFetch('/lab/stats', { method: 'GET' });
    if (res.success && res.data?.stats && Array.isArray(res.data.appointments)) {
      appointments.value = res.data.appointments ?? [];
      stats.value = res.data.stats ?? stats.value;
      isLabView.value = !!res.data.isLabView;
      teamSummary.value = res.data.teamSummary ?? null;
      byAssignedLab.value = res.data.byAssignedLab ?? [];
    } else throw new Error('Statistiques indisponibles');
  } catch {
    loadError.value = 'Impossible de charger les statistiques de votre équipe. Réessayez.';
  } finally {
    loading.value = false;
  }
};

const recentAppointments = computed(() =>
  [...appointments.value]
    .sort((a, b) => new Date(b.created_at ?? 0).getTime() - new Date(a.created_at ?? 0).getTime())
    .slice(0, 6),
);

/** Chiffres clés : total, mois, réalisation, durée et part des prises de sang. */
const kpiItems = computed(() => [
  { key: 'total', label: 'Rendez-vous au total', value: stats.value.totalAppointments },
  { key: 'month', label: 'Ce mois', value: stats.value.monthAppointments },
  { key: 'done', label: 'Terminés', value: `${stats.value.completionRate} %` },
  { key: 'duration', label: 'Durée moyenne', value: stats.value.averageDuration > 0 ? `${stats.value.averageDuration} min` : '—' },
  { key: 'blood', label: 'Prises de sang', value: stats.value.byType?.blood_test ?? 0 },
]);

const teamRoleLabel = (role: string) => (role === 'subaccount' ? 'Sous-compte' : role === 'preleveur' ? 'Préleveur' : 'Laboratoire');

/** Pastille seulement pour ce qui demande l'attention (en attente, annulé, refusé, expiré). */
const statusNeedsAttention = (status: string) => ['pending', 'canceled', 'cancelled', 'refused', 'expired'].includes(status);

function recentPatientName(apt: any): string {
  const first = apt.relative?.first_name ?? apt.form_data?.first_name ?? '';
  const last = apt.relative?.last_name ?? apt.form_data?.last_name ?? '';
  return [first, last].filter(Boolean).join(' ') || 'Patient';
}

const barWidth = (count: number) =>
  stats.value.totalAppointments > 0
    ? Math.max(2, (count / stats.value.totalAppointments) * 100)
    : 0;

const getStatusLabel = (status: string) => {
  const labels: Record<string, string> = {
    pending: 'En attente',
    confirmed: 'Confirmé',
    planned: 'Planifié',
    inProgress: 'En cours',
    completed: 'Terminé',
    canceled: 'Annulé',
    expired: 'Expiré',
    refused: 'Refusé',
  };
  return labels[status] ?? status;
};


function formatDateTime(date: string) {
  if (!date) return '-';
  try {
    const d = parseAppointmentDateFrance(date);
    if (Number.isNaN(d.getTime())) return 'Date non renseignée';
    return d.toLocaleDateString('fr-FR', {
      timeZone: 'Europe/Paris',
      weekday: 'long',
      year: 'numeric',
      month: 'long',
      day: 'numeric',
    });
  } catch {
    return date;
  }
}



onMounted(() => {
  fetchStats();
});
</script>
