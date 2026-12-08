<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
      <AppPageHeader :edge-bleed="false" title="Ma tournée" description="Vos prélèvements du jour, dans l’ordre de passage.">
        <template #actions>
          <UButton
            color="neutral"
            variant="outline"
            icon="i-lucide-locate-fixed"
            :loading="locating"
            aria-label="Partir de ma position"
            :ui="{ label: 'max-sm:sr-only' }"
            @click="refreshWithLocation"
          >
            Ma position
          </UButton>
        </template>
      </AppPageHeader>
    </template>

    <!-- Jour affiché : flèches et date, comme le calendrier. -->
    <div class="flex items-center gap-1">
      <UButton
        color="neutral"
        variant="ghost"
        icon="i-lucide-chevron-left"
        aria-label="Jour précédent"
        :disabled="loading || dayOffset <= TOURNEE_OFFSET_MIN"
        @click="onShiftDay(-1)"
      />
      <UButton
        color="neutral"
        variant="ghost"
        icon="i-lucide-chevron-right"
        aria-label="Jour suivant"
        :disabled="loading || dayOffset >= TOURNEE_OFFSET_MAX"
        @click="onShiftDay(1)"
      />
      <h2 class="ml-1 truncate font-display text-[17px] font-bold text-ink first-letter:uppercase dark:text-white" aria-live="polite">{{ selectedDayLabel }}</h2>
      <UButton v-if="dayOffset !== 0" variant="outline" size="sm" class="ml-2" :disabled="loading" @click="onShiftDay(-dayOffset)">Aujourd’hui</UButton>
    </div>

    <!-- Avancement : mêmes chiffres et barre encre que la tournée infirmière. -->
    <section
      v-if="tour && tour.stops.length > 0 && !loading"
      aria-label="Avancement de la tournée"
      class="flex flex-col gap-3 rounded-[18px] bg-mist p-4 sm:flex-row sm:items-center sm:gap-6 dark:bg-gray-900"
    >
      <div class="min-w-0 flex-1">
        <p class="font-display text-[17px] font-bold tabular-nums text-ink dark:text-white">
          {{ doneCount }} sur {{ tour.stops.length }} prélèvement{{ tour.stops.length > 1 ? 's' : '' }}
        </p>
        <p v-if="tour.summary.estimated_km > 0" class="text-[13px] tabular-nums text-ink-soft">
          Environ {{ formatKm(tour.summary.estimated_km) }} km sur la journée
        </p>
      </div>
      <div
        class="h-2 w-full overflow-hidden rounded-full bg-white sm:w-56 dark:bg-gray-800"
        role="progressbar"
        :aria-valuenow="progressPct"
        aria-valuemin="0"
        aria-valuemax="100"
        :aria-label="`${progressPct} % des prélèvements effectués`"
      >
        <div class="h-full rounded-full bg-ink transition-[width] duration-300 dark:bg-white" :style="{ width: `${progressPct}%` }" />
      </div>
    </section>

    <ListSkeleton v-if="loading" label="Chargement de la tournée" />
    <UEmpty
      v-else-if="!tour || tour.stops.length === 0"
      icon="i-lucide-calendar-off"
      :title="emptyTitle"
      :description="emptyDescription"
    />
    <section v-else aria-labelledby="tournee-stops-title" class="space-y-3">
      <div class="flex items-center justify-between gap-3">
        <h2 id="tournee-stops-title" class="font-display text-[17px] font-bold text-ink dark:text-white">
          Arrêts <span class="ml-1 text-[13px] font-normal text-ink-soft">{{ tour.stops.length }}</span>
        </h2>
        <UButton variant="ghost" color="neutral" size="sm" icon="i-lucide-arrow-down-up" @click="() => { sortModalOpen = true }">
          {{ sortModeLabel }}
        </UButton>
      </div>
      <ul class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
        <li v-for="(stop, index) in tour.stops" :key="stop.appointment_id" class="flex items-center gap-3 px-4 py-3">
          <span
            class="flex size-10 shrink-0 items-center justify-center rounded-full font-display text-[15px] font-bold tabular-nums"
            :class="isDone(stop) ? 'bg-ink text-white' : 'bg-white text-ink ring-1 ring-line dark:bg-gray-900 dark:text-white'"
            :aria-label="isDone(stop) ? `Étape ${stop.position}, effectuée` : `Étape ${stop.position}`"
          >
            <UIcon v-if="isDone(stop)" name="i-lucide-check" class="size-5" aria-hidden="true" />
            <template v-else>{{ stop.position }}</template>
          </span>
          <NuxtLink
            :to="`/preleveur/appointments/${stop.appointment_id}`"
            class="min-w-0 flex-1 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900"
          >
            <span class="block truncate font-display text-[15px] font-bold" :class="isDone(stop) ? 'text-ink-soft' : 'text-ink dark:text-white'">{{ stop.patient_name }}</span>
            <span class="block truncate text-[13px] tabular-nums text-ink-soft">{{ stopTime(stop) }}<template v-if="stop.address_line"> · {{ stop.address_line }}</template></span>
            <TourStopRouteChip v-if="stop.position > 1" :stop="stop" class="mt-1" />
          </NuxtLink>
          <UBadge v-if="attention(stop.status)" :color="attention(stop.status)!.color" variant="subtle" :label="attention(stop.status)!.label" class="shrink-0" />
          <div v-if="showManualReorder" class="flex shrink-0 flex-col">
            <UButton color="neutral" variant="ghost" size="xs" icon="i-lucide-chevron-up" :disabled="saving || index === 0" aria-label="Monter" @click="moveStop(index, -1)" />
            <UButton color="neutral" variant="ghost" size="xs" icon="i-lucide-chevron-down" :disabled="saving || index >= tour.stops.length - 1" aria-label="Descendre" @click="moveStop(index, 1)" />
          </div>
        </li>
      </ul>
    </section>

    <TourSortFilterModal
      v-model:open="sortModalOpen"
      :sort-mode="tour?.plan.sort_mode ?? 'smart'"
      :locked="!!tour?.plan.manual_order_locked"
      @select="applySortMode"
      @reset="() => applySortMode('smart')"
    />
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'preleveur',
});

import TourSortFilterModal from '~/components/nurse/TourSortFilterModal.vue';
import TourStopRouteChip from '~/components/nurse/TourStopRouteChip.vue';
import { usePreleveurTourWeb } from '~/composables/usePreleveurTourWeb';
import type { PreleveurTourStop } from '~/composables/usePreleveurTourWeb';
import { formatSlotShortFr, isAppointmentSlotEndedForPreleveurTournee } from '~/utils/appointment-datetime-fr';

const TOURNEE_OFFSET_MIN = -90;
const TOURNEE_OFFSET_MAX = 90;
const sortModalOpen = ref(false);
const dayOffset = ref(0);

const {
  selectedDate,
  loading,
  saving,
  locating,
  tour,
  sortModeLabel,
  showManualReorder,
  shiftDay,
  loadTour,
  refreshWithLocation,
  moveStop,
  applySortMode,
} = usePreleveurTourWeb();

function onShiftDay(delta: number) {
  const next = dayOffset.value + delta;
  if (next < TOURNEE_OFFSET_MIN || next > TOURNEE_OFFSET_MAX) return;
  dayOffset.value = next;
  shiftDay(delta);
}

function baseDateForOffset(): Date {
  const d = new Date();
  d.setHours(0, 0, 0, 0);
  d.setDate(d.getDate() + dayOffset.value);
  return d;
}

const selectedDayLabel = computed(() => {
  if (dayOffset.value === 0) return 'Aujourd’hui';
  if (dayOffset.value === 1) return 'Demain';
  if (dayOffset.value === -1) return 'Hier';
  return baseDateForOffset().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
});

const emptyTitle = computed(() =>
  dayOffset.value === 0 ? 'Aucun rendez-vous ce jour-là' : 'Aucune tournée prévue',
);

const emptyDescription = computed(() =>
  dayOffset.value === 0
    ? 'Vous n’avez pas de prélèvement assigné à votre nom pour cette journée.'
    : 'Aucun prélèvement ne vous est attribué pour la date affichée.',
);


onMounted(() => {
  void loadTour();
});

function stopAsRdv(stop: PreleveurTourStop) {
  return { scheduled_at: stop.scheduled_at, status: stop.status };
}

function tourneeCreneauTermine(stop: PreleveurTourStop): boolean {
  return isAppointmentSlotEndedForPreleveurTournee(stopAsRdv(stop));
}

function isDone(stop: PreleveurTourStop): boolean {
  return stop.status === 'completed' || tourneeCreneauTermine(stop);
}

const doneCount = computed(() => (tour.value?.stops ?? []).filter(isDone).length);
const progressPct = computed(() => {
  const total = tour.value?.stops.length ?? 0;
  return total > 0 ? Math.round((doneCount.value / total) * 100) : 0;
});

function formatKm(km: number): string {
  return km.toFixed(1).replace('.', ',');
}

/** Créneau court commun (« 07:00–09:00 ») ; heure France transmise telle quelle par le serveur. */
function stopTime(stop: PreleveurTourStop): string {
  return formatSlotShortFr((stop as { availability?: unknown }).availability, stop.scheduled_at ?? null) || 'Horaire à définir';
}

/** Pastille seulement pour ce qui demande l'attention (règle commune). */
function attention(status: string | undefined): { label: string; color: 'warning' | 'info' | 'neutral' } | null {
  const map: Record<string, { label: string; color: 'warning' | 'info' | 'neutral' }> = {
    pending: { label: 'En attente', color: 'warning' },
    inProgress: { label: 'En cours', color: 'info' },
    canceled: { label: 'Annulé', color: 'neutral' },
    cancelled: { label: 'Annulé', color: 'neutral' },
    refused: { label: 'Refusé', color: 'neutral' },
    expired: { label: 'Expiré', color: 'neutral' },
  };
  return status ? (map[status] ?? null) : null;
}

useHead({
  title: 'Ma tournée – Cary',
});
</script>
