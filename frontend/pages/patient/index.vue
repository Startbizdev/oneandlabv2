<template>
  <div class="mx-auto w-full max-w-6xl space-y-6 pt-2 pb-8 md:pt-0">
    <AppPageHeader :title="welcomeTitle" description="Vos rendez-vous et vos prochaines étapes.">
      <template #actions>
        <UButton color="primary" icon="i-lucide-plus" to="/rendez-vous/nouveau">Nouveau rendez-vous</UButton>
      </template>
    </AppPageHeader>

    <div v-if="listReady && !error" class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
      <SegmentedTabs v-model="listTab" label="Période" :options="periodTabs" />
      <ListSearchInput
        v-model="searchQuery"
        placeholder="Soin, date, intervenant"
        label="Rechercher un rendez-vous"
        class="hidden w-full md:block md:max-w-xs"
      />
    </div>

    <ListSkeleton v-if="loading" variant="cards" :count="6" label="Chargement de vos rendez-vous" />

    <UAlert
      v-else-if="error"
      color="error"
      variant="subtle"
      title="Impossible de charger vos rendez-vous"
      :description="error"
      :actions="[{ label: 'Réessayer', color: 'neutral', variant: 'outline', onClick: () => { void refreshPatientAppointments() } }]"
    />

    <p v-else-if="displayRows.length === 0 && searchingAllPages" role="status" class="py-10 text-center text-[13px] text-ink-soft">
      Recherche dans tous vos rendez-vous…
    </p>

    <UEmpty
      v-else-if="displayRows.length === 0"
      :icon="searchQuery.trim() ? 'i-lucide-search-x' : 'i-lucide-calendar'"
      :title="emptyTitle"
      :description="emptyDescription"
      :actions="emptyActions"
    />

    <!-- Tuiles : même grille et même ordre de lecture que les listes des équipes. -->
    <template v-else>
      <ul class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,17.5rem),1fr))] gap-3" role="list">
        <li v-for="row in displayRows" :key="row.kind === 'batch' ? row.key : row.appointment.id" class="min-w-0">
          <NuxtLink
            :to="rowHref(row)"
            class="flex h-full min-w-0 flex-col rounded-[18px] bg-white p-4 ring-1 ring-line transition-shadow hover:ring-[#c9d3d0] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900 dark:bg-gray-950 dark:ring-gray-800"
          >
            <PatientRdvListRow
              v-if="row.kind === 'batch' && isBloodTestOnlyBatchRow(row)"
              :appointment="mergeBloodBatchAppointmentsForListDisplay(sortedPatientBatchRow(row))"
              :categories="careCategoriesList"
            />
            <PatientRdvListRow
              v-else-if="row.kind === 'batch' && isNursingOnlyBatchRow(row)"
              :appointment="mergeNursingBatchAppointmentsForListDisplay(sortedPatientBatchRow(row))"
              :categories="careCategoriesList"
            />
            <div v-else-if="row.kind === 'batch'" class="flex flex-col divide-y divide-line">
              <PatientRdvListRow
                v-for="apt in sortedPatientBatchRow(row)"
                :key="apt.id"
                variant="batch"
                class="py-3 first:pt-0 last:pb-0"
                :appointment="apt"
                :categories="careCategoriesList"
                :blood-test-batch-peer-total="patientBloodBatchPeerTotal(row)"
                :blood-test-batch-peer-index="patientBloodBatchPeerIndex(row, apt)"
                :nursing-batch-peer-total="patientNursingBatchPeerTotal(row)"
                :nursing-batch-peer-index="patientNursingBatchPeerIndex(row, apt)"
              />
            </div>
            <PatientRdvListRow v-else :appointment="row.appointment" :categories="careCategoriesList" />
          </NuxtLink>
        </li>
      </ul>

      <div v-if="hasMore" class="flex justify-center">
        <UButton color="neutral" variant="outline" :loading="loadingMore" :disabled="loadingMore || loading" @click="loadMore">
          Voir plus
        </UButton>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { apiFetch } from '~/utils/api';
import type { CareCategoryRowMinimal } from '~/utils/care-icons';
import {
  groupAppointmentsByBatch,
  isBloodTestOnlyBatchRow,
  isNursingOnlyBatchRow,
  mergeBloodBatchAppointmentsForListDisplay,
  mergeNursingBatchAppointmentsForListDisplay,
  type AppointmentListRow,
} from '~/utils/appointment-batch';
import {
  MULTI_BLOOD_TEST_ITEMS_CARD_LABEL,
  MULTI_NURSING_ITEMS_CARD_LABEL,
  isBloodTestAppointment,
  isNursingAppointment,
} from '~/utils/appointment-type-rules';
import {
  patientRdvAddressLine,
  patientRdvFormatDateShort as formatDateShort,
  patientRdvGetStatusLabel as getStatusLabel,
  patientRdvPatientHeadline,
  patientRdvTypeDeSoinLabel as typeDeSoinLabel,
} from '~/utils/patient-rdv-list-display';

definePageMeta({
  layout: 'patient',
  middleware: ['auth', 'role'],
  role: 'patient',
});

useHead({ title: 'Accueil – Cary' });

const route = useRoute();
const { user } = useAuth();
const {
  appointments,
  loading,
  loadingMore,
  error,
  hasMore,
  listReady,
  listTab,
  refresh: refreshPatientAppointments,
  loadMore,
} = usePatientAppointmentsList();

/** Évite mismatch SSR/client : le prénom n’est disponible qu’après hydration auth côté client. */
const showPersonalizedPatientWelcome = ref(false);

/** Aligné sur `/rendez-vous/nouveau` : icônes + pastilles HSL par catégorie */
const careCategoriesList = ref<CareCategoryRowMinimal[]>([]);

async function loadPatientCareCategories() {
  try {
    const response = await apiFetch('/categories', { method: 'GET' });
    if (response?.success && Array.isArray(response.data) && response.data.length > 0) {
      careCategoriesList.value = response.data as CareCategoryRowMinimal[];
    }
  } catch {
    /* ignore */
  }
}

const welcomeTitle = computed(() => {
  const raw = showPersonalizedPatientWelcome.value ? user.value?.first_name : null;
  if (raw == null || String(raw).trim() === '') return 'Bonjour';
  return `Bonjour, ${capitalizeWords(String(raw).trim())}`;
});

const periodTabs = [
  { value: 'upcoming' as const, label: 'À venir' },
  { value: 'past' as const, label: 'Passés' },
];

const emptyTitle = computed(() => {
  if (searchQuery.value.trim()) return 'Aucun résultat';
  return listTab.value === 'upcoming' ? 'Aucun rendez-vous à venir' : 'Aucun rendez-vous passé';
});

const emptyDescription = computed(() => {
  const q = searchQuery.value.trim();
  if (q) return `Rien ne correspond à « ${q} ». Essayez d’autres mots.`;
  return listTab.value === 'upcoming'
    ? 'Réservez un prélèvement ou un soin à domicile en quelques minutes.'
    : 'Vos rendez-vous terminés apparaîtront ici.';
});

const emptyActions = computed(() => {
  if (searchQuery.value.trim()) {
    return [{ label: 'Effacer la recherche', color: 'neutral' as const, variant: 'outline' as const, onClick: () => { searchQuery.value = ''; } }];
  }
  if (listTab.value === 'upcoming') {
    return [{ label: 'Nouveau rendez-vous', icon: 'i-lucide-plus', to: '/rendez-vous/nouveau' }];
  }
  return [];
});

const { searchQuery, filtersSectionActive } = usePatientRdvListSearch();

watch(
  [loading, error, listReady],
  () => {
    filtersSectionActive.value = listReady.value && !error.value;
  },
  { immediate: true },
);

function appointmentSearchHaystack(apt: any): string {
  const parts: string[] = [];
  parts.push(patientLabel(apt));
  parts.push(displayAddress(apt));
  const batchBloodPeers = bloodTestBatchPeerCountInCurrentTab(apt);
  const batchNursingPeers = nursingBatchPeerCountInCurrentTab(apt);
  parts.push(
    typeDeSoinLabel(apt, {
      bloodTestBatchPeerTotal: batchBloodPeers > 1 ? batchBloodPeers : undefined,
      bloodTestBatchPeerIndex: 0,
      nursingBatchPeerTotal: batchNursingPeers > 1 ? batchNursingPeers : undefined,
      nursingBatchPeerIndex: 0,
    }),
  );
  if (batchBloodPeers > 1) {
    parts.push(MULTI_BLOOD_TEST_ITEMS_CARD_LABEL);
  }
  if (batchNursingPeers > 1) {
    parts.push(MULTI_NURSING_ITEMS_CARD_LABEL);
  }
  parts.push(apt?.type === 'blood_test' ? 'prélèvement' : 'soins infirmiers');
  parts.push(getStatusLabel(apt?.status));
  parts.push(formatDateShort(apt?.scheduled_at || ''));
  careTeamLines(apt).forEach((l) => {
    parts.push(l.label, l.name);
  });
  return stripDiacritics(parts.filter(Boolean).join(' ').toLowerCase());
}

function bloodTestBatchPeerCountInCurrentTab(apt: any): number {
  if (!apt?.creation_batch_id || !isBloodTestAppointment(apt.type)) return 0;
  const bid = String(apt.creation_batch_id);
  return (appointments.value || []).filter(
    (x) => String(x.creation_batch_id) === bid && isBloodTestAppointment(x.type),
  ).length;
}

function nursingBatchPeerCountInCurrentTab(apt: any): number {
  if (!apt?.creation_batch_id || !isNursingAppointment(apt.type)) return 0;
  const bid = String(apt.creation_batch_id);
  return (appointments.value || []).filter(
    (x) => String(x.creation_batch_id) === bid && isNursingAppointment(x.type),
  ).length;
}

function stripDiacritics(s: string): string {
  return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
}

const filteredAppointments = computed(() => {
  const list = appointments.value || [];
  const q = searchQuery.value.trim().toLowerCase();
  if (!q) return list;
  const qn = stripDiacritics(q);
  return list.filter((apt: any) => appointmentSearchHaystack(apt).includes(qn));
});

/**
 * Recherche : elle porte sur la liste chargée (soins, équipe, statut, date…). Les pages suivantes sont
 * donc chargées automatiquement tant qu'une recherche est saisie, pour couvrir tous les rendez-vous.
 */
const searchingAllPages = computed(() => searchQuery.value.trim() !== '' && (hasMore.value || loadingMore.value));
watch(
  [() => searchQuery.value.trim(), hasMore, loadingMore, loading],
  ([q, more, busyMore, busy]) => {
    if (q && more && !busyMore && !busy) void loadMore();
  },
);

/** Lots multi-soins : une carte par lot (comme liste infirmier) */
const displayRows = computed(() => groupAppointmentsByBatch(filteredAppointments.value));

/** Même ordre que `AppointmentListCard` (date croissante). */
function sortedPatientBatchRow(row: { kind: string; appointments: any[] }) {
  return [...row.appointments].sort(
    (a, b) =>
      new Date(a.scheduled_at || a.created_at || 0).getTime() -
      new Date(b.scheduled_at || b.created_at || 0).getTime(),
  );
}

/** Lot patient : plusieurs RDV « prise de sang » même réservation (`creation_batch_id`). */
function patientBloodBatchPeerTotal(row: AppointmentListRow): number {
  if (row.kind !== 'batch') return 0;
  if (!row.appointments?.length) return 0;
  const allBlood = row.appointments.every((a) => isBloodTestAppointment(a?.type));
  return allBlood ? row.appointments.length : 0;
}

function patientBloodBatchPeerIndex(row: AppointmentListRow, apt: any): number {
  if (row.kind !== 'batch') return 0;
  const i = sortedPatientBatchRow(row).findIndex((x) => String(x.id) === String(apt?.id));
  return Math.max(0, i);
}

function patientNursingBatchPeerTotal(row: AppointmentListRow): number {
  if (row.kind !== 'batch') return 0;
  if (!row.appointments?.length) return 0;
  const allNursing = row.appointments.every((a) => isNursingAppointment(a?.type));
  return allNursing ? row.appointments.length : 0;
}

function patientNursingBatchPeerIndex(row: AppointmentListRow, apt: any): number {
  if (row.kind !== 'batch') return 0;
  const i = sortedPatientBatchRow(row).findIndex((x) => String(x.id) === String(apt?.id));
  return Math.max(0, i);
}

function rowPrimaryAppointment(row: any): any {
  return row?.kind === 'batch' ? row.appointments?.[0] : row?.appointment;
}

function rowHref(row: any): string {
  const apt = rowPrimaryAppointment(row);
  return `/patient/appointments/${apt?.id}`;
}

/** Majuscule en début de chaque mot (ex: "jean-paul" → "Jean-Paul") */
function capitalizeWords(str: string): string {
  if (!str) return '';
  return str
    .split(/\s+/)
    .map((word) => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
    .join(' ');
}

/** Libellé patient / proche (recherche + cartes) */
function patientLabel(apt: any): string {
  return patientRdvPatientHeadline(apt);
}

function displayAddress(apt: any) {
  const line = patientRdvAddressLine(apt);
  return line ? line : '—';
}

/** Retourne les lignes "Qui s'occupe" : labo + préleveur (les deux si présents), ou infirmier */
function careTeamLines(apt: any): { icon: string; label: string; name: string }[] {
  const lines: { icon: string; label: string; name: string }[] = [];
  if (apt?.type === 'blood_test') {
    if (apt?.assigned_lab_display_name) {
      lines.push({
        icon: 'i-lucide-building-2',
        label: 'Laboratoire :',
        name: capitalizeWords(String(apt.assigned_lab_display_name).trim()),
      });
    }
    if (apt?.assigned_to_display_name) {
      lines.push({
        icon: 'i-lucide-user',
        label: 'Préleveur :',
        name: capitalizeWords(String(apt.assigned_to_display_name).trim()),
      });
    }
  }
  if (apt?.type === 'nursing' && (apt?.assigned_nurse_display_name || apt?.assigned_nurse?.first_name || apt?.assigned_nurse?.last_name)) {
    const n = apt.assigned_nurse || {};
    const name = apt.assigned_nurse_display_name || [n.first_name, n.last_name].filter(Boolean).map((s: string) => String(s).trim()).join(' ');
    lines.push({
      icon: 'i-lucide-stethoscope',
      label: 'Infirmier :',
      name: capitalizeWords(name) || '—',
    });
  }
  return lines;
}

const patientListRefreshTrigger = useState<number>('patientAppointmentsRefreshTrigger', () => 0);
watch(patientListRefreshTrigger, () => {
  void refreshPatientAppointments({ silent: true });
});

const { start: startPatientListPolling } = usePolling(
  () => refreshPatientAppointments({ silent: true }),
  45000,
  { shouldSkip: () => route.path !== '/patient' },
);

onMounted(() => {
  showPersonalizedPatientWelcome.value = true;
  void refreshPatientAppointments();
  loadPatientCareCategories();
  startPatientListPolling();
});

onActivated(() => {
  void refreshPatientAppointments({ silent: true });
});

watch(() => route.path, (newPath) => {
  if (newPath === '/patient') void refreshPatientAppointments({ silent: true });
});
</script>
