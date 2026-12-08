<template>
  <div class="space-y-4">
    <section class="rounded-xl border border-gray-100 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
      <p class="text-xs uppercase tracking-wide text-ink-soft">Patient</p>
      <p class="mt-1 text-lg font-medium text-ink">{{ fullName }}</p>
      <p class="text-sm text-ink-soft">{{ details }}</p>
      <p v-if="record.address" class="mt-3 flex items-start gap-2 text-sm text-ink">
        <UIcon name="i-lucide-map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-ink-soft" />
        <span>{{ record.address }}</span>
      </p>
    </section>
    <section class="rounded-xl border border-gray-100 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
      <p class="text-xs uppercase tracking-wide text-ink-soft">Soins en cours</p>
      <p v-if="record.current_care.length === 0" class="mt-2 text-sm text-ink-soft">Aucun soin à venir.</p>
      <ul v-else class="mt-2 divide-y divide-gray-100 dark:divide-gray-800">
        <li v-for="care in record.current_care" :key="care.label" class="flex items-center justify-between gap-3 py-2 text-sm">
          <span class="text-ink">{{ care.label }}</span>
          <span class="shrink-0 text-ink-soft">{{ careWhen(care) }}</span>
        </li>
      </ul>
    </section>
    <p class="text-xs text-ink-soft">Fiche en lecture seule, partagée par {{ sharer }}.</p>
  </div>
</template>

<script setup lang="ts">
import type { PatientShareRecord } from '@oneandlab/shared-constants';

const props = defineProps<{ record: PatientShareRecord; sharer: string }>();

const fullName = computed(() => `${props.record.first_name} ${props.record.last_name}`.trim() || 'Patient');
const details = computed(() =>
  [props.record.age !== null ? `${props.record.age} ans` : '', props.record.gender ?? ''].filter(Boolean).join(' · '),
);

function careWhen(care: { next_at: string | null; count: number }): string {
  const next = care.next_at ? new Date(care.next_at.replace(' ', 'T')).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' }) : '';
  const count = care.count > 1 ? `${care.count} passages` : '';
  return [next ? `prochain le ${next}` : '', count].filter(Boolean).join(' · ');
}
</script>
