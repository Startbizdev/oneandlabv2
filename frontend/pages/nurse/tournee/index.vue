<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Ma tournée"
        :description="headerDescription"
      >
        <template #actions>
          <UButton
            color="neutral"
            variant="outline"
            size="sm"
            icon="i-lucide-users"
            @click="() => { collaborationsOpen = true }"
          >
            Confrères
          </UButton>
          <UButton
            color="neutral"
            variant="outline"
            size="sm"
            icon="i-lucide-calendar-arrow-down"
            :disabled="loading || saving"
            label="Export ICS"
            aria-label="Exporter la tournée (ICS)"
            :ui="{ label: 'max-sm:sr-only' }"
            @click="downloadIcs"
          />
          <UButton
            color="neutral"
            variant="ghost"
            size="sm"
            icon="i-lucide-calendar-days"
            to="/nurse/calendar"
            label="Calendrier complet"
            aria-label="Calendrier complet"
            :ui="{ label: 'max-sm:sr-only' }"
          />
        </template>
      </AppPageHeader>
    </template>

    <SegmentedTabs v-model="selectedDate" label="Jour de la tournée" :options="dayTabOptions" />

    <!-- Avancement du jour : chiffres sobres et barre encre (le turquoise reste réservé à la navigation). -->
    <section
      v-if="showTourSummary"
      aria-label="Avancement de la tournée"
      class="flex flex-col gap-3 rounded-[18px] bg-mist p-4 sm:flex-row sm:items-center sm:gap-6 dark:bg-gray-900"
    >
      <div class="min-w-0 flex-1">
        <template v-if="allAbsentOnly">
          <p class="font-display text-[17px] font-bold text-ink dark:text-white">Pas de tournée ce jour</p>
          <p class="text-[13px] text-ink-soft dark:text-gray-400">
            {{ tour!.summary.absent_stops }} patient{{ (tour!.summary.absent_stops ?? 0) > 1 ? 's' : '' }} absent{{ (tour!.summary.absent_stops ?? 0) > 1 ? 's' : '' }}
          </p>
        </template>
        <template v-else>
          <p class="font-display text-[17px] font-bold tabular-nums text-ink dark:text-white">
            {{ tour!.summary.done_stops }} sur {{ tour!.summary.total_stops }} passage{{ tour!.summary.total_stops > 1 ? 's' : '' }}
          </p>
          <p class="text-[13px] tabular-nums text-ink-soft dark:text-gray-400">{{ summaryLine }}</p>
        </template>
      </div>
      <div
        v-if="!allAbsentOnly"
        class="h-2 w-full overflow-hidden rounded-full bg-white sm:w-56 dark:bg-gray-800"
        role="progressbar"
        :aria-valuenow="progressPct"
        aria-valuemin="0"
        aria-valuemax="100"
        :aria-label="`${progressPct} % des passages effectués`"
      >
        <div class="h-full rounded-full bg-ink transition-[width] duration-300 dark:bg-white" :style="{ width: `${progressPct}%` }" />
      </div>
    </section>

    <ListSkeleton v-if="loading" label="Organisation de votre tournée" />

    <UAlert v-else-if="error" color="error" variant="subtle" :title="error">
      <template #actions><UButton color="neutral" variant="outline" @click="refresh">Réessayer</UButton></template>
    </UAlert>

    <div v-else-if="tour && tour.stops.length" class="space-y-8 pb-20">
      <section v-for="(group, gIdx) in tourStopGroups" :key="group.slot" :aria-labelledby="`tour-slot-${group.slot}`" class="space-y-3">
        <div class="flex items-center gap-2">
          <h2 :id="`tour-slot-${group.slot}`" class="flex items-baseline gap-2 font-display text-[15px] font-bold text-ink dark:text-white">
            {{ tourStopGroups.length === 1 ? 'Passages' : group.label }}
            <span class="text-[13px] font-normal tabular-nums text-ink-soft">{{ group.stops.length }} passage{{ group.stops.length > 1 ? 's' : '' }}</span>
          </h2>
          <!-- Ordre des passages : réglage placé une seule fois, sur le premier créneau. -->
          <UChip v-if="gIdx === 0" :show="sortFilterActive" color="neutral" size="sm" inset class="ml-auto">
            <UButton
              color="neutral"
              variant="ghost"
              size="xs"
              icon="i-lucide-sliders-horizontal"
              label="Ordre"
              @click="() => { sortModalOpen = true }"
            />
          </UChip>
        </div>
        <ul class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
          <li v-for="(stop, index) in group.stops" :key="stop.stop_id">
            <PassageSimpleListRow
              :stop="stop"
              :index="stopIndexById[stop.stop_id] ?? index"
              :total="tour.stops.length"
              :is-next="stop.stop_id === tour.next_stop_id"
              :categories="careCategories"
              :saving="saving"
              :show-reorder="showManualReorder"
              @toggle-done="toggleStopDone(stop)"
              @open-detail="openPassageDetail(stop)"
              @manage-absence="openAbsenceModal(stop)"
              @move-up="moveStop(stopIndexById[stop.stop_id] ?? index, -1)"
              @move-down="moveStop(stopIndexById[stop.stop_id] ?? index, 1)"
            />
          </li>
        </ul>
      </section>
    </div>

    <UEmpty
      v-else
      icon="i-lucide-calendar-off"
      title="Aucun soin ce jour"
      description="Consultez un autre jour dans le bandeau ou le calendrier."
      variant="naked"
      class="py-10"
    />

    <PatientAbsenceModal
      :open="Boolean(absenceTarget)"
      :patient-id="absenceTarget?.patient_id ?? null"
      :patient-name="absenceTarget?.patient_name"
      :default-start-date="selectedDate"
      :existing="absenceTarget?.patient_absence ?? null"
      :saving="absenceSaving"
      :error="absenceError"
      @close="absenceTarget = null"
      @save="onAbsenceSave"
      @delete="onAbsenceDelete"
    />

    <NurseTourRescheduleModal
      :open="Boolean(rescheduleTarget)"
      :stop="rescheduleTarget"
      :saving="saving"
      @close="rescheduleTarget = null"
      @confirm="onRescheduleConfirm"
    />

    <PassagePlanningModal
      :open="passageModalOpen"
      :selected-date="selectedDate"
      @close="passageModalOpen = false"
      @select="onPassagePlanningSelect"
    />

    <NurseTourCollaborationsModal
      :open="collaborationsOpen"
      :viewer-id="user?.id"
      :date="selectedDate"
      @close="collaborationsOpen = false"
    />

    <TourSortFilterModal
      v-if="tour"
      v-model:open="sortModalOpen"
      :sort-mode="tour.plan.sort_mode"
      :locked="tour.plan.manual_order_locked"
      @select="applySortMode"
      @reset="resetOrder"
    />

    <UButton
      icon="i-lucide-plus"
      label="Ajouter un passage"
      size="lg"
      color="primary"
      class="fixed bottom-8 right-8 z-30 min-h-[52px] rounded-full px-5 shadow-lg"
      aria-label="Ajouter un passage"
      @click="($event) => { passageModalOpen = true }"
    />
  </AppPageShell>
</template>

<script setup lang="ts">
import type { NurseTourStop } from '~/composables/useNurseTourWeb';
import type { CareCategoryRowMinimal } from '~/utils/care-icons';
import type { PatientAbsenceInput } from '@oneandlab/shared-types';
import { countTourActiveRemainingStops, groupTourStopsByPassageSlot, tourDateFromParam } from '@oneandlab/shared-utils';
import { apiFetch } from '~/utils/api';

definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'nurse',
});

useHead({ title: 'Ma tournée – Cary' });

const {
  selectedDate,
  loading,
  error,
  saving,
  tour,
  dayStrip,
  moveStop,
  applySortMode,
  resetOrder,
  toggleStopDone,
  rescheduleStop,
  downloadIcs,
  refresh,
} = useNurseTourWeb();

const { saving: absenceSaving, error: absenceError, saveAbsence, removeAbsence } =
  usePatientAbsenceWeb();

const route = useRoute();
const { user } = useAuth();
const collaborationsOpen = ref(false);

watch(
  () => tourDateFromParam(route.query.date),
  (date) => {
    if (date) selectedDate.value = date;
  },
  { immediate: true },
);

const rescheduleTarget = ref<NurseTourStop | null>(null);
const absenceTarget = ref<NurseTourStop | null>(null);
const passageModalOpen = ref(false);
const sortModalOpen = ref(false);
const careCategories = ref<CareCategoryRowMinimal[]>([]);

const sortFilterActive = computed(
  () =>
    Boolean(tour.value) &&
    (tour.value!.plan.sort_mode !== 'smart' || tour.value!.plan.manual_order_locked),
);

const showManualReorder = computed(
  () => tour.value?.plan.sort_mode === 'manual' || tour.value?.plan.manual_order_locked,
);

const tourStopGroups = computed(() => groupTourStopsByPassageSlot(tour.value?.stops ?? []));

const stopIndexById = computed(() => {
  const map: Record<string, number> = {};
  (tour.value?.stops ?? []).forEach((stop, index) => {
    map[stop.stop_id] = index;
  });
  return map;
});

onMounted(async () => {
  try {
    const response = await apiFetch('/categories', { method: 'GET' });
    if (response?.success && Array.isArray(response.data)) {
      careCategories.value = response.data;
    }
  } catch {
    careCategories.value = [];
  }
});

const headerDescription = computed(() => {
  try {
    const d = new Date(selectedDate.value + 'T12:00:00');
    return d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
  } catch {
    return '';
  }
});

const progressPct = computed(() => {
  const total = tour.value?.summary.total_stops ?? 0;
  const done = tour.value?.summary.done_stops ?? 0;
  if (total <= 0) return 0;
  return Math.round((done / total) * 100);
});

const allAbsentOnly = computed(() => {
  const total = tour.value?.summary.total_stops ?? 0;
  const absent = tour.value?.summary.absent_stops ?? 0;
  return total === 0 && absent > 0;
});

const showTourSummary = computed(() => {
  if (!tour.value) return false;
  const total = tour.value.summary.total_stops ?? 0;
  const absent = tour.value.summary.absent_stops ?? 0;
  return total > 0 || absent > 0;
});

/** Jours du bandeau, au format des onglets partagés (le nombre de passages suit le libellé). */
const dayTabOptions = computed(() =>
  dayStrip.value.map((day) => ({ value: day.date, label: day.label.charAt(0).toUpperCase() + day.label.slice(1), count: day.count })),
);

/** Restant, étapes, kilomètres et absents sur une ligne. */
const summaryLine = computed(() => {
  const sum = tour.value?.summary;
  if (!sum) return '';
  const absent = sum.absent_stops ?? 0;
  return [
    remainingLabel.value,
    `${sum.estimated_km} km estimés`,
    absent > 0 ? `${absent} absent${absent > 1 ? 's' : ''}` : '',
  ].filter(Boolean).join(' · ');
});

const remainingLabel = computed(() => {
  const stops = tour.value?.stops ?? [];
  const remaining = countTourActiveRemainingStops(stops);
  if (remaining === 0) return 'Tournée terminée';
  return `${remaining} passage${remaining > 1 ? 's' : ''} restant${remaining > 1 ? 's' : ''}`;
});

async function onRescheduleConfirm(payload: { scheduled_at: string; availability: string }) {
  if (!rescheduleTarget.value) return;
  await rescheduleStop(rescheduleTarget.value.stop_id, payload);
  rescheduleTarget.value = null;
}

function onPassagePlanningSelect(mode: 'single_day' | 'recurring') {
  navigateTo({
    path: '/nurse/passage/patient-pick',
    query: { start_date: selectedDate.value, mode },
  });
}

function openPassageDetail(stop: NurseTourStop) {
  if (!stop.appointment_id?.trim()) {
    useToast().add({
      title: 'Passage indisponible',
      description: 'Ce rendez-vous ne peut pas être ouvert. Actualisez la tournée.',
      color: 'error',
    });
    return;
  }
  if (stop.passage_series_id) {
    navigateTo({
      path: `/nurse/passage/${stop.passage_series_id}`,
      query: { appointment_id: stop.appointment_id, stop_id: stop.stop_id },
    });
    return;
  }
  navigateTo({
    path: '/nurse/passage/rdv',
    query: { appointment_id: stop.appointment_id, stop_id: stop.stop_id },
  });
}

function openAbsenceModal(stop: NurseTourStop) {
  if (!stop.patient_id) {
    useToast().add({ title: 'Patient introuvable pour cette absence', color: 'error' });
    return;
  }
  absenceTarget.value = stop;
}

async function onAbsenceSave(input: PatientAbsenceInput, absenceId?: string | null) {
  if (!absenceTarget.value?.patient_id) return;
  try {
    await saveAbsence(absenceTarget.value.patient_id, input, absenceId);
    absenceTarget.value = null;
    useToast().add({ title: 'Tournée actualisée', color: 'success' });
    await refresh();
  } catch {
    /* error bound in modal */
  }
}

async function onAbsenceDelete(absenceId: string) {
  if (!absenceTarget.value?.patient_id) return;
  try {
    await removeAbsence(absenceTarget.value.patient_id, absenceId);
    absenceTarget.value = null;
    useToast().add({ title: 'Absence levée — patient de retour', color: 'success' });
    await refresh();
  } catch {
    /* error bound in modal */
  }
}
</script>
