<template>
  <!-- Ligne de tournée (dans une liste à filets) : patient, soin, horaire et trajet sur une ligne ; coche à droite. -->
  <div class="px-4 py-3 transition-colors hover:bg-mist/60 dark:hover:bg-gray-800/40" :class="absent ? 'opacity-70' : ''">
    <div class="flex items-center gap-3">
      <button type="button" class="min-w-0 flex-1 text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900 rounded-lg" @click="$emit('open-detail')">
        <div class="flex min-w-0 flex-wrap items-center gap-1.5">
          <p
            class="truncate font-display text-[15px] font-bold leading-tight"
            :class="mutedText ? 'text-ink-soft dark:text-gray-400' : 'text-ink dark:text-white'"
          >
            {{ stop.patient_name }}
          </p>
          <UBadge v-if="isNext && !done && !absent" color="neutral" variant="solid" size="sm">Suivant</UBadge>
          <UBadge v-if="absent && absenceLabel" color="neutral" variant="subtle" size="sm">{{ absenceLabel }}</UBadge>
        </div>
        <NurseTourStopCare
          :stop="stop"
          :categories="categories"
          embedded
          list-compact
          :class="mutedText ? 'opacity-70' : ''"
        />
        <p v-if="metaLine" class="mt-1 truncate text-[13px] tabular-nums text-ink-soft dark:text-gray-400">{{ metaLine }}</p>
        <p v-if="sharedMention" class="mt-0.5 truncate text-[13px] text-ink-soft dark:text-gray-400">
          <UIcon name="i-lucide-users" class="mr-1 inline size-3.5 align-[-2px]" aria-hidden="true" />{{ sharedMention }}
        </p>
      </button>

      <button
        type="button"
        class="flex size-10 shrink-0 items-center justify-center rounded-full transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900 focus-visible:ring-offset-2"
        :class="checkClass"
        :aria-label="absent ? 'Gérer l’absence du patient' : done ? 'Passage effectué, appuyer pour annuler' : 'Marquer comme effectué'"
        :aria-pressed="absent ? undefined : done"
        @click="absent ? $emit('manage-absence') : $emit('toggle-done')"
      >
        <UIcon :name="absent ? 'i-lucide-user-x' : 'i-lucide-check'" class="size-[18px]" aria-hidden="true" />
      </button>

      <UButton
        color="neutral"
        variant="ghost"
        size="xs"
        icon="i-lucide-calendar-off"
        aria-label="Gérer l’absence"
        class="shrink-0"
        @click="$emit('manage-absence')"
      />
    </div>

    <div v-if="showReorder" class="mt-2 flex justify-end gap-1">
      <UButton
        size="xs"
        color="neutral"
        variant="ghost"
        icon="i-lucide-chevron-up"
        :disabled="index === 0 || saving"
        aria-label="Monter"
        @click="$emit('move-up')"
      />
      <UButton
        size="xs"
        color="neutral"
        variant="ghost"
        icon="i-lucide-chevron-down"
        :disabled="index >= total - 1 || saving"
        aria-label="Descendre"
        @click="$emit('move-down')"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import type { NurseTourStop } from '~/composables/useNurseTourWeb';
import type { CareCategoryRowMinimal } from '~/utils/care-icons';
import { isTourStopAbsent, sharedAppointmentMention } from '@oneandlab/shared-utils';
import { normalizeSlotLabelFr } from '~/utils/appointment-datetime-fr';
import {
  formatPassageTourStopTimeLabel,
  resolvePassageTourStopRouteLabels,
} from '~/utils/passage-tour-display';

const props = withDefaults(
  defineProps<{
    stop: NurseTourStop;
    index: number;
    total: number;
    isNext?: boolean;
    saving?: boolean;
    showReorder?: boolean;
    categories?: CareCategoryRowMinimal[];
  }>(),
  { categories: () => [], isNext: false },
);

defineEmits<{
  'toggle-done': [];
  'open-detail': [];
  'move-up': [];
  'move-down': [];
  'manage-absence': [];
}>();

const absent = computed(() => isTourStopAbsent(props.stop));
const done = computed(
  () =>
    !absent.value &&
    (props.stop.visit_status === 'done' || props.stop.status === 'completed'),
);
const mutedText = computed(() => done.value || absent.value);
const sharedMention = computed(() => sharedAppointmentMention(props.stop));
const absenceLabel = computed(() => props.stop.patient_absence?.card_label_fr ?? '');

const checkClass = computed(() => {
  if (absent.value) return 'bg-mist text-ink-soft dark:bg-gray-800 dark:text-gray-400';
  if (done.value) return 'bg-ink text-white dark:bg-white dark:text-ink';
  return 'bg-white text-ink-faint ring-1 ring-line hover:text-ink hover:ring-ink-faint dark:bg-gray-900 dark:ring-gray-700';
});

const scheduleMeta = computed(() => {
  const parts: string[] = [normalizeSlotLabelFr(formatPassageTourStopTimeLabel(props.stop))];
  if (props.stop.passage_duration_minutes) {
    parts.push(`${props.stop.passage_duration_minutes} min`);
  }
  return parts.filter(Boolean).join(' · ');
});

const routeLabels = computed(() => resolvePassageTourStopRouteLabels(props.stop, props.index));
const routeKmLabel = computed(() => routeLabels.value.kmLabel);
const routeDriveMinLabel = computed(() => routeLabels.value.driveMinLabel);
/** Horaire, durée et trajet sur une seule ligne. */
const metaLine = computed(() =>
  [scheduleMeta.value, routeKmLabel.value?.replace(/(\d)\.(\d)/, '$1,$2'), routeDriveMinLabel.value].filter(Boolean).join(' · '),
);
</script>
