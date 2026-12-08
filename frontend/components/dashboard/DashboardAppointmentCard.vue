<template>
  <!-- Tuile RDV du tableau de bord : même rendu que les listes (quand, patient, soin). Toute la tuile est cliquable. -->
  <component
    :is="onAction ? 'button' : NuxtLinkComp"
    v-bind="onAction ? { type: 'button' } : { to: `${basePath}/appointments/${appointment.id}` }"
    class="group flex h-full w-full flex-col gap-3 rounded-[18px] bg-white p-4 text-left ring-1 ring-line transition-shadow hover:ring-[#c9d3d0] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900 dark:bg-gray-950 dark:ring-gray-800"
    @click="onAction ? onAction(appointment) : undefined"
  >
    <div class="flex min-w-0 items-center gap-2">
      <span class="min-w-0 truncate text-[13px] font-bold tabular-nums text-ink dark:text-white">{{ whenLabel }}</span>
      <span class="ml-auto flex shrink-0 items-center gap-1.5">
        <PatientUrgencyBadge :appointment="appointment" />
        <UBadge v-if="statusShown" :color="statusShown.color" variant="subtle" :label="statusShown.label" />
      </span>
    </div>
    <div class="min-w-0">
      <p class="truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ displayPatientName(appointment) }}</p>
      <p v-if="displayPhone(appointment)" class="truncate text-[13px] tabular-nums text-ink-soft dark:text-gray-400">{{ displayPhone(appointment) }}</p>
    </div>
    <div v-if="catalogLines.length" class="flex min-w-0 items-center gap-2">
      <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-mist dark:bg-gray-800" aria-hidden="true">
        <CareCategoryVisual
          :emoji="headerCareBadge.emoji"
          :image-src="headerCareBadge.imageSrc"
          :icon-name="headerCareBadge.iconName"
          img-class="size-4 object-contain"
          icon-class="size-3.5 shrink-0 text-ink-soft"
        />
      </span>
      <span class="min-w-0 truncate text-[13px] text-ink dark:text-gray-200">{{ catalogLines[0]!.label }}</span>
      <span v-if="catalogLines.length > 1" class="shrink-0 text-[13px] text-ink-soft" :aria-label="`et ${catalogLines.length - 1} autre${catalogLines.length > 2 ? 's' : ''}`">+{{ catalogLines.length - 1 }}</span>
    </div>
    <p v-if="appointment.type === 'blood_test' && getBloodTestTypeLabel(appointment.form_data)" class="text-[13px] text-ink-soft">
      {{ getBloodTestTypeLabel(appointment.form_data) }}
    </p>
    <slot name="details" :appointment="appointment" />
    <slot name="action" :appointment="appointment" :base-path="basePath" />
  </component>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { NuxtLink as NuxtLinkComp } from '#components';
import { normalizeSlotLabelFr } from '~/utils/appointment-datetime-fr';
import { formatBloodTestSeriesDurationDays } from '~/utils/duration-display';
import {
  buildCategoryAccentMapForList,
  careListBadgeForCatalogItem,
  resolveCareCategoryImageSrc,
  resolveCareIconFromCategory,
  type CareCategoryRowMinimal,
} from '~/utils/care-icons';
import { appointmentPatientDisplayName } from '~/utils/appointment-patient-display';
import { formatAvailabilityDisplayFr } from '~/utils/appointment-datetime-fr';
import {
  patientRdvCatalogDisplayLines,
  type PatientRdvCatalogLine,
} from '~/utils/patient-rdv-list-display';

const config = useRuntimeConfig();

const props = withDefaults(
  defineProps<{
    appointment: any;
    basePath: string;
    /** Si fourni, le clic sur la carte appelle cette fonction (ex: ouvrir modal pour RDV pending) */
    onAction?: (apt: any) => void;
    /** Formatter pour la date (ex: heure seule pour "aujourd'hui", date complète pour "en attente") */
    formatDateLabel: (apt: any) => string;
    /** Masquer les données sensibles (patient, tél, adresse) tant que RDV pending */
    maskSensitive?: boolean;
    /** Catalogue `/categories` — icônes / images officielles par id (optionnel). */
    categories?: CareCategoryRowMinimal[];
  }>(),
  { maskSensitive: false, categories: () => [] },
);

const categoryAccentMap = computed(() => buildCategoryAccentMapForList(props.categories ?? []));

const catalogLines = computed(() => patientRdvCatalogDisplayLines(props.appointment));

function catalogLineBadge(line: PatientRdvCatalogLine) {
  return careListBadgeForCatalogItem(
    props.appointment?.type,
    { category_id: line.category_id, category_name: line.label, category_image_url: line.category_image_url },
    props.categories ?? [],
    categoryAccentMap.value,
    config.public.apiBase,
  );
}

const headerCareBadge = computed(() => {
  const lines = catalogLines.value;
  if (lines.length > 0) return catalogLineBadge(lines[0]);
  const t = props.appointment?.type === 'blood_test' ? 'blood_test' : 'nursing';
  return {
    iconName: resolveCareIconFromCategory({ type: t, icon: props.appointment?.category_icon ?? null }),
    iconColor: '',
    emoji: undefined,
    tileBg: '',
    imageSrc: resolveCareCategoryImageSrc(props.appointment?.category_image_url ?? null, config.public.apiBase, {
      name: props.appointment?.category_name,
      type: t,
    }),
  };
});

/** Pastille seulement pour les états qui demandent l'attention (même règle que les tuiles des listes). */
const STATUS: Record<string, { label: string; color: 'warning' | 'info' | 'neutral' }> = {
  pending: { label: 'En attente', color: 'warning' },
  referred: { label: 'Transmis', color: 'info' },
  inProgress: { label: 'En cours', color: 'info' },
  canceled: { label: 'Annulé', color: 'neutral' },
  cancelled: { label: 'Annulé', color: 'neutral' },
  refused: { label: 'Refusé', color: 'neutral' },
  expired: { label: 'Expiré', color: 'neutral' },
};
const statusShown = computed(() => STATUS[String(props.appointment?.status ?? '')] ?? null);

/** « Aujourd'hui · 07:00–09:00 » : jour fourni par le parent, créneau au format court commun. */
const whenLabel = computed(() => {
  const day = props.formatDateLabel(props.appointment) || '';
  const slot = normalizeSlotLabelFr(getCreneauHoraireLabel(props.appointment) || '');
  const dayCap = day ? day.charAt(0).toUpperCase() + day.slice(1) : '';
  return [dayCap, slot].filter(Boolean).join(' · ') || 'Date à définir';
});

function maskString(val: string, visibleStart = 1, visibleEnd = 0): string {
  if (!val || typeof val !== 'string') return '••••••';
  const s = val.trim();
  if (s.length <= visibleStart + visibleEnd) return '••••••';
  const start = s.slice(0, visibleStart);
  const end = visibleEnd > 0 ? s.slice(-visibleEnd) : '';
  const mid = '•'.repeat(Math.min(6, s.length - visibleStart - visibleEnd));
  return start + mid + end;
}

function maskPhone(phone: string): string {
  if (!phone || typeof phone !== 'string') return '••••••••••';
  const digits = phone.replace(/\D/g, '');
  if (digits.length < 4) return '••••••••••';
  return digits.slice(0, 2) + '••••••' + digits.slice(-2);
}

function displayPatientName(apt: any): string {
  if (!apt) return '—';
  const full = appointmentPatientDisplayName(apt);
  if (!full) return '—';
  if (props.maskSensitive) {
    const parts = full.split(/\s+/).filter(Boolean);
    if (parts.length === 0) return '••••••';
    if (parts.length === 1) return maskString(parts[0], 1, 0);
    return `${maskString(parts[0], 1, 0)} ${maskString(parts[parts.length - 1], 1, 0)}`.trim() || '••••••';
  }
  return full;
}

function displayPhone(apt: any): string {
  if (!apt?.form_data?.phone) return '';
  return props.maskSensitive ? maskPhone(apt.form_data.phone) : apt.form_data.phone;
}


function getBloodTestTypeLabel(fd: any): string {
  if (!fd?.blood_test_type) return '';
  if (fd.blood_test_type === 'single') return 'Une seule fois';
  if (fd.blood_test_type === 'multiple') {
    const days = formatBloodTestSeriesDurationDays(fd.duration_days, fd.custom_days);
    return days ? `Série sur ${days}` : 'Plusieurs prélèvements';
  }
  return '';
}

/** Créneau affiché sur la carte (créneau demandé ou heure du RDV). */
function getCreneauHoraireLabel(appointment: any): string {
  return formatAvailabilityDisplayFr(appointment.form_data?.availability, appointment.scheduled_at);
}
</script>
