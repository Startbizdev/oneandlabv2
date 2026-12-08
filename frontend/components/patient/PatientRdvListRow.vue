<template>
  <!-- Contenu de la tuile patient : quand, puis les soins ; pastille seulement si l'état demande l'attention. -->
  <div class="flex min-h-0 min-w-0 flex-col gap-3">
    <div class="flex min-w-0 items-center justify-between gap-2">
      <p class="min-w-0 truncate font-display text-[13px] font-bold tabular-nums text-ink dark:text-white">{{ whenLabel }}</p>
      <div class="flex shrink-0 items-center gap-1.5">
        <PatientUrgencyBadge :appointment="appointment" />
        <UBadge v-if="attention" :color="attention.color" variant="subtle" size="sm" :label="attention.label" />
      </div>
    </div>

    <ul class="flex min-w-0 flex-col gap-1.5" role="list">
      <li
        v-for="(line, idx) in catalogLines"
        :key="`${line.category_id ?? 'noid'}-${idx}-${line.label}`"
        class="flex min-w-0 items-center gap-2"
      >
        <span class="grid size-7 shrink-0 place-items-center overflow-hidden rounded-full bg-mist dark:bg-gray-800" aria-hidden="true">
          <CareCategoryVisual
            :emoji="lineBadge(line).emoji"
            :image-src="lineBadge(line).imageSrc"
            :icon-name="lineBadge(line).iconName"
            img-class="size-5 object-contain"
            icon-class="size-3.5 shrink-0 text-ink-soft"
          />
        </span>
        <p class="min-w-0 flex-1 text-[13px] leading-snug text-ink line-clamp-2 dark:text-gray-200">{{ line.label }}</p>
      </li>
    </ul>

    <p v-if="showInProgressBanner" class="text-[13px] text-ink-soft">Démarré à {{ formatStartedAt(appointment.started_at) }}</p>
  </div>
</template>

<script setup lang="ts">
import { normalizeSlotLabelFr } from '~/utils/appointment-datetime-fr';
import { computed } from 'vue';
import {
  buildCategoryAccentMapForList,
  careListBadgeForCatalogItem,
  type CareCategoryRowMinimal,
} from '~/utils/care-icons';
import type { PatientRdvCatalogLine } from '~/utils/patient-rdv-list-display';
import {
  patientRdvCatalogDisplayLines,
  patientRdvFormatDateCompact,
  patientRdvGetCreneauLabel,
} from '~/utils/patient-rdv-list-display';

const props = withDefaults(
  defineProps<{
    appointment: any;
    variant?: 'full' | 'batch';
    categories?: CareCategoryRowMinimal[];
    bloodTestBatchPeerTotal?: number;
    bloodTestBatchPeerIndex?: number;
    nursingBatchPeerTotal?: number;
    nursingBatchPeerIndex?: number;
  }>(),
  {
    variant: 'full',
    categories: () => [],
    bloodTestBatchPeerTotal: 0,
    bloodTestBatchPeerIndex: 0,
    nursingBatchPeerTotal: 0,
    nursingBatchPeerIndex: 0,
  },
);

const config = useRuntimeConfig();

const accentMap = computed(() => buildCategoryAccentMapForList(props.categories ?? []));

const catalogLines = computed(() =>
  patientRdvCatalogDisplayLines(props.appointment, { hideStaffOnlyCares: true }),
);

function lineBadge(line: PatientRdvCatalogLine) {
  return careListBadgeForCatalogItem(
    props.appointment?.type,
    { category_id: line.category_id, category_name: line.label, category_image_url: line.category_image_url },
    props.categories ?? [],
    accentMap.value,
    config.public.apiBase,
  );
}

/** « Mer. 9 déc. · 11:00–13:00 » : même format que les tuiles des équipes. */
const whenLabel = computed(() => {
  const day = patientRdvFormatDateCompact(props.appointment?.scheduled_at);
  const slot = normalizeSlotLabelFr(patientRdvGetCreneauLabel(props.appointment) || '');
  return [day, slot === 'Non précisé' ? '' : slot].filter(Boolean).join(' · ');
});

/** Pastille seulement pour ce qui demande l'attention (règle commune à toutes les listes). */
const ATTENTION: Record<string, { label: string; color: 'warning' | 'info' | 'neutral' }> = {
  pending: { label: 'En attente', color: 'warning' },
  referred: { label: 'Transmis', color: 'info' },
  inProgress: { label: 'En cours', color: 'info' },
  in_progress: { label: 'En cours', color: 'info' },
  canceled: { label: 'Annulé', color: 'neutral' },
  cancelled: { label: 'Annulé', color: 'neutral' },
  refused: { label: 'Refusé', color: 'neutral' },
  expired: { label: 'Expiré', color: 'neutral' },
};
const attention = computed(() => ATTENTION[String(props.appointment?.status ?? '')] ?? null);

const showInProgressBanner = computed(() => {
  const st = props.appointment?.status;
  if (!props.appointment?.started_at) return false;
  return st === 'inProgress' || st === 'in_progress';
});

function formatStartedAt(iso: string) {
  try {
    return new Date(iso).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
  } catch {
    return '';
  }
}
</script>
