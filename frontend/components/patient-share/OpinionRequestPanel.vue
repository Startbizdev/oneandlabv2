<template>
  <div class="space-y-4">
    <section class="rounded-xl border border-gray-100 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
      <div class="flex flex-wrap items-center gap-2">
        <UBadge :color="urgencyColor" variant="subtle" :label="opinion.urgency_label" />
        <span class="text-sm text-ink">{{ opinion.reason_label }}</span>
      </div>
      <p v-if="opinion.reason_detail" class="mt-1 text-sm text-ink-soft">{{ opinion.reason_detail }}</p>
      <p class="mt-3 whitespace-pre-line text-sm text-ink">{{ opinion.message }}</p>
      <div v-if="requestPhotos.length" class="mt-3 flex flex-wrap gap-2">
        <OpinionRequestPhoto v-for="photo in requestPhotos" :key="photo.id" :photo-id="photo.id" />
      </div>
      <p class="mt-3 text-xs text-ink-soft">Envoyée le {{ shareDate(opinion.created_at) }}</p>
    </section>

    <section class="rounded-xl border border-gray-100 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
      <p class="text-xs uppercase tracking-wide text-ink-soft">Patient</p>
      <p class="mt-1 font-medium text-ink">{{ patientName }}</p>
      <p class="text-sm text-ink-soft">{{ patientDetails }}</p>
    </section>

    <section v-if="opinion.answer" class="rounded-xl border border-primary-100 bg-primary-50/40 p-4 dark:border-primary-900 dark:bg-primary-950/30">
      <p class="text-xs uppercase tracking-wide text-ink-soft">Réponse</p>
      <p class="mt-2 whitespace-pre-line text-sm text-ink">{{ opinion.answer.text }}</p>
      <div v-if="answerPhotos.length" class="mt-3 flex flex-wrap gap-2">
        <OpinionRequestPhoto v-for="photo in answerPhotos" :key="photo.id" :photo-id="photo.id" />
      </div>
      <p class="mt-3 text-xs text-ink-soft">{{ opinion.answer.answered_by }} · {{ shareDate(opinion.answer.answered_at) }}</p>
    </section>

    <p class="text-sm text-ink-soft">{{ opinionStatusLine(opinion, isSharer) }}</p>
  </div>
</template>

<script setup lang="ts">
import type { OpinionRequestView } from '@oneandlab/shared-constants';
import { opinionStatusLine, shareDate } from '~/utils/patient-share';

/** Demande d'avis : motif, message, photos, patient (identité réduite) ; la réponse se fait dans la discussion. */
const props = defineProps<{ opinion: OpinionRequestView; isSharer: boolean }>();

const requestPhotos = computed(() => props.opinion.photos.filter((p) => p.side === 'request'));
const answerPhotos = computed(() => props.opinion.photos.filter((p) => p.side === 'answer'));
const urgencyColor = computed(() => ({ urgent: 'error', '48h': 'warning', none: 'neutral' } as const)[props.opinion.urgency as 'urgent' | '48h' | 'none'] ?? 'neutral');
const patientName = computed(() => [props.opinion.patient.first_name, props.opinion.patient.last_name].filter(Boolean).join(' ') || 'Patient');
const patientDetails = computed(() =>
  [
    props.opinion.patient.age !== null ? `${props.opinion.patient.age} ans` : '',
    props.opinion.patient.gender ?? '',
    props.opinion.patient.sector,
  ]
    .filter(Boolean)
    .join(' · '),
);
</script>
