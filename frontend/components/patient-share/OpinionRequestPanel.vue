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

    <form v-else-if="opinion.can_answer" class="space-y-3 rounded-xl border border-gray-100 bg-white p-4 dark:border-gray-800 dark:bg-gray-900" @submit.prevent="submit">
      <UFormField label="Votre avis" required>
        <UTextarea v-model="answerText" :rows="4" :maxlength="2000" class="w-full" placeholder="Votre réponse est transmise une seule fois au demandeur." />
      </UFormField>
      <UFormField label="Photo (facultative)">
        <input ref="fileInput" type="file" accept="image/*" class="block w-full text-sm" @change="onFile" />
      </UFormField>
      <UAlert v-if="error" color="error" variant="subtle" :title="error" />
      <UButton type="submit" :loading="sending" :disabled="answerText.trim().length < 2" label="Envoyer ma réponse" block />
    </form>
    <p v-else-if="!isSharer" class="text-sm text-ink-soft">Cette demande n’attend plus de réponse.</p>
    <p v-else class="text-sm text-ink-soft">En attente de réponse.</p>
  </div>
</template>

<script setup lang="ts">
import type { OpinionRequestView, PatientShareContent } from '@oneandlab/shared-constants';
import { apiFetch } from '~/utils/api';
import { shareDate } from '~/utils/patient-share';

const props = defineProps<{ opinion: OpinionRequestView; shareId: string; isSharer: boolean }>();
const emit = defineEmits<{ answered: [content: PatientShareContent] }>();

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

const answerText = ref('');
const photo = ref<File | null>(null);
const sending = ref(false);
const error = ref<string | null>(null);

function onFile(event: Event) {
  photo.value = (event.target as HTMLInputElement).files?.[0] ?? null;
}

async function submit() {
  sending.value = true;
  error.value = null;
  try {
    const body = new FormData();
    body.append('text', answerText.value.trim());
    if (photo.value) body.append('photo', photo.value);
    const res = await apiFetch(`/shares/${encodeURIComponent(props.shareId)}/answer`, { method: 'POST', body });
    emit('answered', res.data as PatientShareContent);
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Réponse non envoyée. Réessayez.';
  } finally {
    sending.value = false;
  }
}
</script>
