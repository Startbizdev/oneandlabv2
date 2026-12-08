<template>
  <!-- Manques à combler avant l'ordonnance : un seul encart, une ligne par manque avec son action. -->
  <div
    v-if="gaps.length > 0"
    class="rounded-[18px] bg-warning-50 p-4 dark:bg-amber-900/20"
    role="status"
  >
    <div class="flex items-start gap-3">
      <UIcon name="i-lucide-triangle-alert" class="mt-0.5 size-5 shrink-0 text-warning-600 dark:text-amber-400" aria-hidden="true" />
      <div class="min-w-0">
        <p class="text-sm font-semibold text-ink dark:text-white">À compléter pour l’ordonnance</p>
        <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-300">
          Ces informations figurent sur le PDF. Vous pouvez générer quand même, mais le document sera incomplet.
        </p>
      </div>
    </div>
    <ul class="mt-3 divide-y divide-warning-200/70 sm:pl-8 dark:divide-amber-800/40" role="list">
      <li v-for="gap in orderedGaps" :key="gap.id" class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5 py-2">
        <span class="text-[13px] text-ink dark:text-gray-100">
          {{ gap.message }}
          <span class="text-ink-soft dark:text-gray-400">· {{ gap.action === 'edit_patient' ? 'fiche patient' : 'votre profil' }}</span>
        </span>
        <UButton size="xs" variant="outline" color="neutral" class="bg-white dark:bg-transparent" :label="gap.actionLabel" @click="onGapAction(gap)" />
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import type { PrescriptionProfileGap } from '@oneandlab/shared-utils';

const props = defineProps<{
  gaps: PrescriptionProfileGap[];
  patientId?: string;
  prescriberRole?: string;
}>();

const emit = defineEmits<{
  signPrescriber: [];
}>();

const patientGaps = computed(() => props.gaps.filter((g) => g.action === 'edit_patient'));
const prescriberGaps = computed(() => props.gaps.filter((g) => g.action !== 'edit_patient'));
/** Manques de la fiche patient d'abord, puis ceux du prescripteur. */
const orderedGaps = computed(() => [...patientGaps.value, ...prescriberGaps.value]);

function onGapAction(gap: PrescriptionProfileGap) {
  if (gap.action === 'edit_patient' && props.patientId) {
    navigateTo(`/profile?userId=${encodeURIComponent(props.patientId)}`);
    return;
  }
  if (gap.action === 'sign_prescriber') {
    emit('signPrescriber');
    return;
  }
  navigateTo('/profile');
}
</script>
