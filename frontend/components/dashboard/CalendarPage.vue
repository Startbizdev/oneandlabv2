<template>
  <div class="space-y-6">
    <!-- Filtres : barre commune (recherche + « Filtres ») ; le type seulement là où il sert. -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
      <ListFilterBar
        v-model="listFilters"
        v-model:search="searchQuery"
        :fields="filterFields"
        :search-label="showSearch ? 'Rechercher dans le calendrier' : undefined"
        search-placeholder="Patient, adresse"
        class="min-w-0 flex-1"
      />
      <UButton
        v-if="!hideHeaderActions && showNewAppointmentButton"
        color="primary"
        icon="i-lucide-plus"
        :to="`${basePath}/appointments/new`"
        class="justify-center"
      >
        Nouveau rendez-vous
      </UButton>
    </div>

    <!-- Chargement : silhouette du calendrier, jusqu'au premier résultat. -->
    <div v-if="!calendarReady" class="animate-pulse space-y-3" role="status" aria-label="Chargement du calendrier">
      <div class="h-9 w-56 rounded-xl bg-mist dark:bg-gray-900" />
      <div class="h-[420px] rounded-[18px] bg-mist md:h-[640px] dark:bg-gray-900" />
    </div>

    <ListLoadError v-else-if="error" title="Calendrier indisponible" description="Les rendez-vous n’ont pas pu être chargés." :loading="loading" @retry="refresh" />

    <!-- Pages suivantes en cours : le calendrier reste utilisable, une ligne discrète le signale. -->
    <p v-if="calendarReady && loading && !error" role="status" class="flex items-center gap-2 text-[13px] text-ink-soft">
      <UIcon name="i-lucide-loader-circle" class="size-4 animate-spin" aria-hidden="true" />
      Chargement du calendrier…
    </p>

    <div v-if="calendarReady && !error" class="flex min-w-0 flex-col gap-6 xl:flex-row" :aria-busy="loading">
      <div class="w-full min-w-0 flex-1">
        <Calendar
          :items="filteredAppointments"
          :start-date="calendarDate"
          item-date-key="scheduled_at"
          item-status-key="status"
          :selected-day="selectedDay"
          :disable-add="!showNewAppointmentButton"
          :can-move-item="canMoveCalendarItem"
          :mobile-list-from-today="basePath === '/nurse'"
          @update:date="onCalendarDateChange"
          @item-click="viewAppointment"
          @day-click="onDayClick"
          @add-event="onAddEvent"
          @item-drop="onItemDrop"
        >
          <template #item="{ item }">{{ getPatientLabel(item) }}</template>
        </Calendar>
      </div>

      <!-- Grand écran : rendez-vous du jour choisi, à côté de la grille. -->
      <aside v-if="selectedDay" class="hidden w-80 shrink-0 xl:block" aria-labelledby="calendar-day-title">
        <div class="sticky top-4 space-y-3">
          <div class="flex items-center justify-between gap-2">
            <h2 id="calendar-day-title" class="font-display text-[17px] font-bold text-ink first-letter:uppercase dark:text-white">{{ selectedDayLabel }}</h2>
            <UButton variant="ghost" color="neutral" size="sm" icon="i-lucide-x" aria-label="Fermer le jour" @click="() => { selectedDay = null }" />
          </div>
          <p v-if="selectedDayAppointments.length === 0" class="text-[13px] text-ink-soft">Aucun rendez-vous ce jour-là.</p>
          <CalendarDayList v-else :groups="[{ key: 'day', items: selectedDayAppointments }]" @item-click="viewAppointment" />
        </div>
      </aside>
    </div>

    <!-- État vide global (grand écran ; sur mobile la liste sous le mini-mois l'indique déjà). -->
    <UEmpty
      v-if="calendarReady && !loading && !error && filteredAppointments.length === 0"
      icon="i-lucide-calendar-x"
      title="Aucun rendez-vous ce mois-ci"
      :description="emptyDescription"
      :actions="emptyActions"
      class="hidden md:flex"
    />
  </div>
</template>

<script setup lang="ts">
import type { ListFilterField } from '~/utils/list-filters'
import {
  appointmentDayFrance,
  appointmentTimeFrance,
  appointmentVisitDayKeys,
  calendarDayKeyFromDate,
  parseAppointmentDateFrance,
} from '@oneandlab/shared-utils';
import { appointmentListAddressLine } from '~/utils/address-display';
import { appointmentPatientDisplayName } from '~/utils/appointment-patient-display';

const props = withDefaults(
  defineProps<{
    basePath: string
    title?: string
    description?: string
    showSearch?: boolean
    showTypeFilter?: boolean
    /** Masquer le bouton « Nouveau RDV » du calendrier (à utiliser quand la page parente expose déjà le CTA dans `AppPageHeader` #actions). */
    hideHeaderActions?: boolean
    /** Afficher le bouton Nouveau RDV (masquer pour préleveur : ne crée pas de RDV) */
    showNewAppointmentButton?: boolean
    /** Infirmier : même filtre API que la liste RDV (`nurse_tab`) */
    nurseTab?: 'soins' | 'demandes'
    /** Limite de RDV chargés pour le calendrier (pagination API) */
    calendarFetchLimit?: number
  }>(),
  {
    title: 'Calendrier',
    showSearch: false,
    showTypeFilter: false,
    hideHeaderActions: false,
    showNewAppointmentButton: true,
    nurseTab: 'soins',
    calendarFetchLimit: 250,
  }
);

const { appointments, loading, error, fetchAppointments } = useAppointments(`calendar.${props.basePath}.${useId()}`);
const { user } = useAuth();
const scheduleSaving = ref(false);
const calendarDate = ref(new Date(appointmentDayFrance(new Date()) + 'T12:00:00'));
const route = useRoute();
const assignedTo = computed(() => ['/lab', '/subaccount'].includes(props.basePath) && typeof route.query.assigned_to === 'string' ? route.query.assigned_to : '');
function canMoveCalendarItem(item: Record<string, any>): boolean {
  if (loading.value || scheduleSaving.value || ['completed', 'canceled', 'expired', 'refused'].includes(item.status)) return false;
  return user.value?.role === 'super_admin' || (user.value?.role === 'nurse' && item.type === 'nursing' && item.assigned_nurse_id === user.value.id);
}
const searchQuery = ref('');
const statusFilter = ref('all');
const typeFilter = ref('all');
const selectedDay = ref<Date | null>(null);
/** N’afficher le calendrier qu’après le premier fetch pour éviter ancien → nouveau au refresh */
const calendarReady = ref(false);

const statusOptions = [
  { label: 'Tous les statuts', value: 'all' },
  { label: 'En attente', value: 'pending' },
  { label: 'Confirmé', value: 'confirmed' },
  { label: 'En cours', value: 'inProgress' },
  { label: 'Terminé', value: 'completed' },
  { label: 'Annulé', value: 'canceled' },
  { label: 'Expiré', value: 'expired' },
  { label: 'Refusé', value: 'refused' },
];

const typeOptions = [
  { label: 'Tous les types', value: 'all' },
  { label: 'Prélèvement', value: 'blood_test' },
  { label: 'Soins infirmiers', value: 'nursing' },
];

const filteredAppointments = computed(() => {
  let filtered = appointments.value;
  if (assignedTo.value) filtered = filtered.filter(a => a.assigned_to === assignedTo.value);
  if (statusFilter.value !== 'all') {
    filtered = filtered.filter((a) => a.status === statusFilter.value);
  }
  if (props.showTypeFilter && typeFilter.value !== 'all') {
    filtered = filtered.filter((a) => a.type === typeFilter.value);
  }
  if (props.showSearch && searchQuery.value) {
    const query = searchQuery.value.toLowerCase();
    filtered = filtered.filter((a) =>
      (appointmentListAddressLine(a) || '').toLowerCase().includes(query) ||
      getPatientLabel(a).toLowerCase().includes(query) ||
      a.id?.toLowerCase().includes(query)
    );
  }
  const grouped = new Map<string, typeof filtered>();
  const singles: typeof filtered = [];
  for (const appointment of filtered) {
    const batchId = appointment.creation_batch_id;
    if (!batchId || (appointment.type !== 'blood_test' && appointment.type !== 'nursing')) {
      singles.push(appointment);
      continue;
    }
    const key = `${appointment.type}:${batchId}`;
    const batch = grouped.get(key) ?? [];
    batch.push(appointment);
    grouped.set(key, batch);
  }
  for (const batch of grouped.values()) {
    if (batch.length === 1) {
      singles.push(batch[0]!);
      continue;
    }
    batch.sort((a, b) =>
      parseAppointmentDateFrance(a.scheduled_at).getTime()
      - parseAppointmentDateFrance(b.scheduled_at).getTime()
    );
    const primary = batch[0]!;
    singles.push({
      ...primary,
      category_name: primary.type === 'blood_test'
        ? `Prélèvement laboratoire · ${batch.length} actes`
        : `Soins infirmiers · ${batch.length} actes`,
      batch_siblings: batch.slice(1),
    });
  }
  return singles;
});


const selectedDayLabel = computed(() => {
  if (!selectedDay.value) return '';
  return selectedDay.value.toLocaleDateString('fr-FR', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
  });
});

const selectedDayAppointments = computed(() => {
  if (!selectedDay.value) return [];
  const dayKey = calendarDayKeyFromDate(selectedDay.value);
  return filteredAppointments.value
    .filter((a) => appointmentVisitDayKeys(a).includes(dayKey))
    .sort((a, b) => parseAppointmentDateFrance(a.scheduled_at).getTime() - parseAppointmentDateFrance(b.scheduled_at).getTime());
});

const emptyDescription = computed(() => {
  const hasFilters = statusFilter.value !== 'all' || (props.showTypeFilter && typeFilter.value !== 'all') || (props.showSearch && searchQuery.value);
  return hasFilters
    ? 'Aucun rendez-vous pour ces filtres.'
    : 'Aucun rendez-vous pour le moment. Ils apparaîtront ici une fois créés.';
});

const emptyActions = computed(() => {
  const hasFilters = statusFilter.value !== 'all' || (props.showTypeFilter && typeFilter.value !== 'all') || (props.showSearch && searchQuery.value);
  if (!hasFilters) return [];
  return [
    {
      label: 'Réinitialiser les filtres',
      variant: 'outline',
      onClick: () => {
        statusFilter.value = 'all';
        typeFilter.value = 'all';
        searchQuery.value = '';
      },
    },
  ];
});

const NURSE_CALENDAR_STATUSES = 'pending,confirmed,inProgress,completed,canceled,refused';

function fetchCalendarAppointments() {
  const d = calendarDate.value;
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const end = new Date(y, d.getMonth() + 1, 0).getDate();
  return fetchAppointments({
    date_from: `${y}-${m}-01 00:00:00`, date_to: `${y}-${m}-${end} 23:59:59`,
    ...(props.basePath === '/nurse' ? { nurse_tab: props.nurseTab, status: NURSE_CALENDAR_STATUSES } : {}),
    filter_assigned_to: assignedTo.value || undefined,
  }, { allPages: true, calendar: true, progressive: true });
}
function onCalendarDateChange(date: Date) {
  calendarDate.value = date;
  selectedDay.value = null;
  void fetchCalendarAppointments();
}
watch(assignedTo, () => { void fetchCalendarAppointments(); });

const refresh = () => fetchCalendarAppointments();
const onDayClick = (day: { fullDate: Date | null }) => {
  selectedDay.value = day.fullDate ?? null;
};

const toast = useAppToast();

const onAddEvent = (date?: Date) => {
  const query: Record<string, string> = {};
  if (date) {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    query.date = `${y}-${m}-${d}`;
  }
  navigateTo({ path: `${props.basePath}/appointments/new`, query });
};

const onItemDrop = async (item: any, newDate: Date) => {
  if (!canMoveCalendarItem(item) || !Number.isFinite(newDate.getTime())) return;
  const date = `${newDate.getFullYear()}-${String(newDate.getMonth() + 1).padStart(2, '0')}-${String(newDate.getDate()).padStart(2, '0')}`;
  const time = (appointmentTimeFrance(item.scheduled_at) || '09:00') + ':00';
  scheduleSaving.value = true;
  try {
    const response = await apiFetch(`/appointments/${encodeURIComponent(item.id)}`, { method: 'PUT', body: { scheduled_at: `${date} ${time}` } });
    if (!response?.success) throw new Error(response?.error || 'Modification impossible');
    await refresh();
    toast.add({ title: 'Date du rendez-vous modifiée', color: 'success' });
  } catch {
    toast.add({ title: 'Le rendez-vous n’a pas été déplacé', description: 'Réessayez depuis le détail du rendez-vous.', color: 'error' });
  } finally {
    scheduleSaving.value = false;
  }
};

watch(appointments, () => { calendarReady.value = true; });

watch(loading, (now, prev) => {
  if (prev === true && now === false) calendarReady.value = true;
});

onMounted(() => {
  fetchCalendarAppointments();
});

watch(
  () => props.nurseTab,
  () => {
    if (props.basePath !== '/nurse') return;
    calendarReady.value = false;
    fetchCalendarAppointments();
  },
);

defineExpose({
  fetchAppointments: fetchCalendarAppointments,
  loading,
});

const viewAppointment = (appointment: any) => {
  navigateTo(`${props.basePath}/appointments/${appointment.id}`);
};

// Nom du patient (form_data, relative, racine, patient_name — aligné listes / fiche)
function getPatientLabel(apt: any): string {
  const fromHelper = appointmentPatientDisplayName(apt);
  if (fromHelper) return fromHelper;
  if (apt.patient_name) return apt.patient_name;
  return 'Patient';
}







/** Barre de filtres commune. */
const listFilters = reactive({ status: statusFilter, type: typeFilter })
const filterFields = computed<ListFilterField[]>(() => [
  { key: 'status', label: 'Statut du rendez-vous', options: statusOptions },
  { key: 'type', label: 'Type de soin', options: typeOptions, hidden: !props.showTypeFilter },
])
</script>
