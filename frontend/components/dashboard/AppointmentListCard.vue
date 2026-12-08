<template>
  <!-- Carte RDV « Tuile » : heure, patient, adresse, soin — toujours dans cet ordre, pour tous les rôles. -->
  <div class="group relative flex h-full min-w-0 flex-col rounded-[18px] bg-white ring-1 ring-line transition-shadow hover:ring-[#c9d3d0] dark:bg-gray-950 dark:ring-gray-800">
    <!-- Lot multi-soins non fusionné : patient en tête, puis un bloc par rendez-vous -->
    <template v-if="row.kind === 'batch' && !isBloodOnlyBatch && !isNursingOnlyBatch">
      <component
        :is="batchPrimaryHref ? RouterLink : 'button'"
        v-bind="batchPrimaryHref ? { to: batchPrimaryHref } : { type: 'button' }"
        :class="bodyClass"
        @click="!batchPrimaryHref && emit('cardClick', batchCardClickAppointment)"
      >
        <div class="min-w-0">
          <p class="font-display text-[15px] font-bold leading-snug text-ink dark:text-white">
            {{ displayPatientName(row.appointments[0]) }}
          </p>
          <p v-if="displayAddress(row.appointments[0])" class="line-clamp-1 text-[13px] text-ink-soft" :title="displayAddress(row.appointments[0])">
            {{ displayAddress(row.appointments[0]) }}
          </p>
        </div>
        <ul class="flex min-w-0 flex-col divide-y divide-line" role="list">
          <li v-for="apt in sortedBatchAppointments" :key="apt.id" class="flex min-w-0 flex-col gap-2 py-2.5 first:pt-0 last:pb-0">
            <div class="flex min-w-0 items-center justify-between gap-2">
              <p class="min-w-0 truncate font-display text-[13px] font-bold tabular-nums text-ink dark:text-white">{{ whenLabel(apt) }}</p>
              <div class="flex shrink-0 items-center gap-1.5">
                <PatientUrgencyBadge :appointment="apt" />
                <UBadge v-if="statusShown(apt)" :color="statusColor(apt)" variant="subtle" size="sm" :label="statusLabel(apt)" />
              </div>
            </div>
            <p v-if="firstCareLine(apt)" class="flex min-w-0 items-center gap-2 text-[13px] text-ink-soft">
              <span class="grid size-7 shrink-0 place-items-center overflow-hidden rounded-full bg-mist" aria-hidden="true">
                <CareCategoryVisual v-bind="careVisual(apt)" img-class="size-5 object-contain" icon-class="size-3.5 text-ink-soft" />
              </span>
              <span class="min-w-0 truncate">{{ firstCareLine(apt)?.label }}</span>
              <span v-if="moreCares(apt) > 0" class="shrink-0 tabular-nums" :aria-label="`et ${moreCares(apt)} autre(s) soin(s)`">+{{ moreCares(apt) }}</span>
            </p>
          </li>
        </ul>
      </component>
      <div v-if="batchOfferFooter" :class="footerClass">
        <UButton color="neutral" variant="ghost" size="sm" :loading="offerLoadingRefuse" label="Refuser" @click.stop="emit('refuseBatch')" />
        <UButton size="sm" :loading="offerLoadingAccept" label="Accepter" @click.stop="emit('acceptBatch')" />
      </div>
    </template>

    <!-- Carte simple (y compris lots fusionnés prise de sang / soins) -->
    <template v-else>
      <component
        :is="singleCardHref ? RouterLink : 'button'"
        v-bind="singleCardHref ? { to: singleCardHref } : { type: 'button' }"
        :class="bodyClass"
        @click="!singleCardHref && emit('cardClick', singleDisplayAppointment)"
      >
        <div class="flex min-w-0 items-center justify-between gap-2">
          <p class="min-w-0 truncate font-display text-[13px] font-bold tabular-nums text-ink dark:text-white">{{ whenLabel(singleDisplayAppointment) }}</p>
          <div class="flex shrink-0 items-center gap-1.5">
            <PatientUrgencyBadge :appointment="singleDisplayAppointment" />
            <UBadge
              v-if="statusShown(singleDisplayAppointment)"
              :color="statusColor(singleDisplayAppointment)"
              variant="subtle"
              size="sm"
              :label="statusLabel(singleDisplayAppointment)"
            />
          </div>
        </div>
        <div class="min-w-0">
          <p class="font-display text-[15px] font-bold leading-snug text-ink dark:text-white">
            {{ displayPatientName(singleDisplayAppointment) }}
          </p>
          <p v-if="displayAddress(singleDisplayAppointment)" class="line-clamp-1 text-[13px] text-ink-soft" :title="displayAddress(singleDisplayAppointment)">
            {{ displayAddress(singleDisplayAppointment) }}
          </p>
        </div>
        <p v-if="firstCareLine(singleDisplayAppointment)" class="flex min-w-0 items-center gap-2 text-[13px] text-ink-soft">
          <span class="grid size-7 shrink-0 place-items-center overflow-hidden rounded-full bg-mist" aria-hidden="true">
            <CareCategoryVisual v-bind="careVisual(singleDisplayAppointment)" img-class="size-5 object-contain" icon-class="size-3.5 text-ink-soft" />
          </span>
          <span class="min-w-0 truncate">{{ firstCareLine(singleDisplayAppointment)?.label }}</span>
          <span
            v-if="moreCares(singleDisplayAppointment) > 0"
            class="shrink-0 tabular-nums"
            :aria-label="`et ${moreCares(singleDisplayAppointment)} autre(s) soin(s)`"
          >+{{ moreCares(singleDisplayAppointment) }}</span>
        </p>
        <p
          v-if="singleDisplayAppointment.status === 'inProgress' && singleDisplayAppointment.started_at"
          class="text-xs text-ink-soft tabular-nums"
        >
          Démarré à {{ formatTime(singleDisplayAppointment.started_at) }}
        </p>
      </component>

      <div v-if="(batchOfferFooter && isNursingOnlyBatch) || singleOfferFooter" :class="footerClass">
        <UButton
          color="neutral"
          variant="ghost"
          size="sm"
          :loading="offerLoadingRefuse"
          label="Refuser"
          @click.stop="singleOfferFooter ? emit('refuseOffer') : emit('refuseBatch')"
        />
        <UButton
          size="sm"
          :loading="offerLoadingAccept"
          label="Accepter"
          @click.stop="singleOfferFooter ? emit('acceptOffer') : emit('acceptBatch')"
        />
      </div>

      <!-- Actions optionnelles (ex. admin) -->
      <div v-if="hasCardActionsSlot" class="flex shrink-0 items-center justify-end gap-1 border-t border-line px-2 py-1.5 dark:border-gray-800">
        <slot name="cardActions" :appointment="singleDisplayAppointment" :base-path="basePath" />
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, useSlots } from 'vue';
import { RouterLink } from 'vue-router';
import { formatSlotShortFr } from '~/utils/appointment-datetime-fr';
import { appointmentDisplayStatus } from '~/utils/appointment-display-status';
import {
  type AppointmentListRow,
  isBloodTestOnlyBatchRow,
  isNursingOnlyBatchRow,
  mergeBloodBatchAppointmentsForListDisplay,
  mergeNursingBatchAppointmentsForListDisplay,
} from '~/utils/appointment-batch';
import {
  buildCategoryAccentMapForList,
  careListBadgeForCatalogItem,
  type CareCategoryRowMinimal,
} from '~/utils/care-icons';
import {
  patientRdvCatalogDisplayLines,
  type PatientRdvCatalogLine,
} from '~/utils/patient-rdv-list-display';

const props = withDefaults(
  defineProps<{
    row: AppointmentListRow;
    basePath: string;
    /** Dans un groupe « jour » : l'heure seule, la date est dans le titre du groupe. */
    hideDate?: boolean;
    resolveCardHref: (appointment: any) => string | null;
    displayPatientName: (appointment: any) => string;
    displayAddress: (appointment: any) => string;
    batchOfferFooter?: boolean;
    singleOfferFooter?: boolean;
    offerLoadingAccept: boolean;
    offerLoadingRefuse: boolean;
    /** `/categories` — mêmes icônes / couleurs que `/rendez-vous/nouveau` et liste patient */
    categories?: CareCategoryRowMinimal[];
  }>(),
  {
    hideDate: false,
    batchOfferFooter: false,
    singleOfferFooter: false,
    categories: () => [],
  },
);

const categoryAccentMap = computed(() => buildCategoryAccentMapForList(props.categories ?? []));

const config = useRuntimeConfig();

const emit = defineEmits<{
  cardClick: [appointment: any];
  acceptBatch: [];
  refuseBatch: [];
  acceptOffer: [];
  refuseOffer: [];
}>();

const slots = useSlots();
const hasCardActionsSlot = computed(() => !!slots.cardActions);

const isBloodOnlyBatch = computed(
  () => props.row.kind === 'batch' && isBloodTestOnlyBatchRow(props.row),
);

const isNursingOnlyBatch = computed(
  () => props.row.kind === 'batch' && isNursingOnlyBatchRow(props.row),
);

/** RDV affiché dans la branche « carte simple » (y compris lot 100 % prise de sang fusionné ou lot 100 % soins fusionné). */
const singleDisplayAppointment = computed(() => {
  if (props.row.kind === 'single') return props.row.appointment;
  if (isBloodOnlyBatch.value) {
    return mergeBloodBatchAppointmentsForListDisplay(props.row.appointments);
  }
  if (isNursingOnlyBatch.value) {
    return mergeNursingBatchAppointmentsForListDisplay(props.row.appointments);
  }
  return props.row.appointments[0];
});

/** Lien fiche (carte simple). `RouterLink` ref — pas la chaîne `'NuxtLink'` sur `<component :is>` (résolution fragile avec auto-import). */
const singleCardHref = computed(() => {
  if (props.row.kind === 'single') return props.resolveCardHref(props.row.appointment);
  if (isBloodOnlyBatch.value || isNursingOnlyBatch.value) return props.resolveCardHref(singleDisplayAppointment.value);
  return null;
});

/** RDV du lot triés (affichage + lien détail cohérent avec la fiche `/appointments/:id`). */
const sortedBatchAppointments = computed(() => {
  if (props.row.kind !== 'batch') return [];
  return [...props.row.appointments].sort(
    (a, b) =>
      new Date(a.scheduled_at || a.created_at || 0).getTime() -
      new Date(b.scheduled_at || b.created_at || 0).getTime(),
  );
});

/**
 * `resolveCardHref` peut être null pour un RDV du lot (ex. offre en attente hors segment « Mes demandes »)
 * alors qu’un autre du même lot a bien une URL — on prend le premier lien non null.
 */
const batchPrimaryHref = computed(() => {
  if (props.row.kind !== 'batch' || sortedBatchAppointments.value.length === 0) return null;
  for (const apt of sortedBatchAppointments.value) {
    const href = props.resolveCardHref(apt);
    if (href) return href;
  }
  return null;
});

/** Cible pour `@cardClick` quand aucun lien (modal / navigation programmatique). */
const batchCardClickAppointment = computed(() => {
  if (props.row.kind !== 'batch' || sortedBatchAppointments.value.length === 0) {
    return props.row.kind === 'batch' ? props.row.appointments[0] : undefined;
  }
  const list = sortedBatchAppointments.value;
  for (const apt of list) {
    if (props.resolveCardHref(apt)) return apt;
  }
  return list[0];
});

const { user: viewer } = useAuth();
const displayStatus = (apt: Parameters<typeof appointmentDisplayStatus>[0]) => appointmentDisplayStatus(apt, viewer.value);

const bodyClass =
  'relative z-0 flex flex-1 flex-col gap-3 rounded-[18px] p-4 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-900';
/** Pied d'offre : actions à droite, séparées du contenu par un trait fin. */
const footerClass = 'flex shrink-0 items-center justify-end gap-1 border-t border-line px-4 py-3';

const STATUS: Record<string, { label: string; color: 'warning' | 'info' | 'neutral' | 'error' }> = {
  pending: { label: 'En attente', color: 'warning' },
  referred: { label: 'Transmis', color: 'info' },
  inProgress: { label: 'En cours', color: 'info' },
  canceled: { label: 'Annulé', color: 'neutral' },
  cancelled: { label: 'Annulé', color: 'neutral' },
  refused: { label: 'Refusé', color: 'neutral' },
  expired: { label: 'Expiré', color: 'neutral' },
};
/** L'état normal (confirmé, prévu, terminé) reste silencieux : seule la pastille d'un état à surveiller s'affiche. */
const statusShown = (apt: any) => !!STATUS[displayStatus(apt)];
const statusLabel = (apt: any) => STATUS[displayStatus(apt)]?.label ?? '';
const statusColor = (apt: any) => STATUS[displayStatus(apt)]?.color ?? 'neutral';

function whenLabel(apt: any): string {
  const day = props.hideDate ? '' : formatDateCompact(apt?.scheduled_at);
  const slot = formatSlotShortFr(apt?.form_data?.availability, apt?.scheduled_at);
  return [day, slot].filter(Boolean).join(' · ') || 'Date à définir';
}

/** Un seul soin lisible, les autres résumés par « +N ». */
const firstCareLine = (apt: any): PatientRdvCatalogLine | null => catalogLinesForAppointment(apt)[0] ?? null;
const moreCares = (apt: any) => Math.max(0, catalogLinesForAppointment(apt).length - 1);
function careVisual(apt: any): { emoji?: string | null; imageSrc: string | null; iconName: string } {
  const line = firstCareLine(apt);
  if (!line) return { imageSrc: null, iconName: 'i-lucide-stethoscope' };
  const b = catalogLineBadge(apt?.type, line);
  return { emoji: b.emoji, imageSrc: b.imageSrc, iconName: b.iconName };
}

function formatDateCompact(date: string | undefined) {
  if (!date) return '';
  try {
    const d = new Date(date);
    const today = new Date();
    if (d.toDateString() === today.toDateString()) return "Aujourd'hui";
    const s = d.toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' });
    return s ? s.charAt(0).toUpperCase() + s.slice(1) : '';
  } catch {
    return '';
  }
}

function catalogLinesForAppointment(apt: any): PatientRdvCatalogLine[] {
  return patientRdvCatalogDisplayLines(apt);
}

function catalogLineBadge(
  appointmentType: string | null | undefined,
  line: PatientRdvCatalogLine,
): ReturnType<typeof careListBadgeForCatalogItem> {
  return careListBadgeForCatalogItem(
    appointmentType,
    { category_id: line.category_id, category_name: line.label, category_image_url: line.category_image_url },
    props.categories ?? [],
    categoryAccentMap.value,
    config.public.apiBase,
  );
}

function formatTime(date: string) {
  return new Date(date).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
}
</script>