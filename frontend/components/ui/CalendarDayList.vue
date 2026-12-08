<template>
  <!-- Rendez-vous regroupés par jour : même liste pour le mobile, la vue Liste et le panneau du jour. -->
  <div class="space-y-6">
    <section v-for="group in groups" :key="group.key" :aria-label="group.title || undefined" class="space-y-2">
      <h3 v-if="group.title" class="font-display text-[15px] font-bold text-ink first-letter:uppercase dark:text-white">
        {{ group.title }}
        <span class="ml-1 text-[13px] font-normal text-ink-soft">{{ group.items.length }}</span>
      </h3>
      <ul class="divide-y divide-line overflow-hidden rounded-[18px] bg-white ring-1 ring-line dark:divide-gray-800 dark:bg-gray-950 dark:ring-gray-800" role="list">
        <li v-for="item in group.items" :key="item.id">
          <button
            type="button"
            class="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-mist/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-900"
            @click="emit('item-click', item)"
          >
            <span class="min-w-0 flex-1">
              <span class="block truncate font-display text-[15px] font-bold text-ink dark:text-white" :class="isClosed(item.status) && 'text-ink-soft line-through decoration-ink-faint'">
                {{ patientLabel(item) }}
              </span>
              <span class="block truncate text-[13px] tabular-nums text-ink-soft">
                {{ slotLabel(item) }} · {{ item.type === 'blood_test' ? 'Prélèvement' : 'Soins infirmiers' }}
              </span>
              <span v-if="addressLabel(item)" class="block truncate text-[13px] text-ink-soft">{{ addressLabel(item) }}</span>
            </span>
            <UBadge v-if="attention(item.status)" :color="attention(item.status)!.color" variant="subtle" :label="attention(item.status)!.label" class="shrink-0" />
            <UIcon name="i-lucide-chevron-right" class="size-4 shrink-0 text-ink-faint" aria-hidden="true" />
          </button>
        </li>
      </ul>
    </section>
  </div>
</template>

<script setup lang="ts">
import { formatSlotShortFr } from '~/utils/appointment-datetime-fr';
import { appointmentListAddressLine } from '~/utils/address-display';
import { appointmentPatientDisplayName } from '~/utils/appointment-patient-display';

/** Un groupe = un jour (titre facultatif quand le contexte le donne déjà, ex. panneau du jour). */
defineProps<{
  groups: { key: string; title?: string; items: Record<string, any>[] }[];
}>();

const emit = defineEmits<{ 'item-click': [item: Record<string, any>] }>();

/** Pastille seulement pour ce qui demande l'attention (règle commune à toutes les listes). */
const ATTENTION: Record<string, { label: string; color: 'warning' | 'info' | 'neutral' }> = {
  pending: { label: 'En attente', color: 'warning' },
  referred: { label: 'Transmis', color: 'info' },
  inProgress: { label: 'En cours', color: 'info' },
  canceled: { label: 'Annulé', color: 'neutral' },
  cancelled: { label: 'Annulé', color: 'neutral' },
  refused: { label: 'Refusé', color: 'neutral' },
  expired: { label: 'Expiré', color: 'neutral' },
};

function attention(status: string) {
  return ATTENTION[status] ?? null;
}

function isClosed(status: string): boolean {
  return ['canceled', 'cancelled', 'refused', 'expired'].includes(status);
}

function patientLabel(item: Record<string, any>): string {
  return appointmentPatientDisplayName(item) || item.patient_name || 'Patient';
}

function slotLabel(item: Record<string, any>): string {
  return formatSlotShortFr(item.form_data?.availability, item.scheduled_at, item.form_data) || 'Horaire à définir';
}

function addressLabel(item: Record<string, any>): string {
  return appointmentListAddressLine(item)?.trim() || '';
}
</script>
