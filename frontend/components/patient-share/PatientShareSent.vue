<template>
  <div class="space-y-4 rounded-xl border border-gray-100 bg-white p-5 text-center dark:border-gray-800 dark:bg-gray-900">
    <div class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-mint">
      <UIcon name="i-lucide-check" class="h-6 w-6 text-ink" />
    </div>
    <template v-if="result.share.channel === 'in_app'">
      <p class="text-lg font-medium">Envoyé dans Cary</p>
      <p class="text-sm text-ink-soft">{{ recipient }} a reçu une notification.</p>
    </template>
    <template v-else>
      <p class="text-lg font-medium">Lien personnel créé</p>
      <p class="text-sm text-ink-soft">Envoyez-le à {{ recipient }}. Il est valable 7 jours et s’ouvre après connexion.</p>
      <slot name="send" :url="url" />
      <UButton variant="outline" icon="i-lucide-copy" :label="copied ? 'Lien copié' : 'Copier le lien'" @click="copy" />
    </template>
    <div>
      <UButton :to="`/partages/${result.share.id}`" variant="link" :label="kind === 'opinion' ? 'Voir la demande' : 'Voir le partage'" />
    </div>
  </div>
</template>

<script setup lang="ts">
import type { PatientShareSummary } from '@oneandlab/shared-constants';
import { recipientName } from '~/utils/patient-share';

const props = defineProps<{
  result: { share: PatientShareSummary; token: string | null; path: string | null };
  kind: 'record' | 'opinion';
}>();

const recipient = computed(() => recipientName(props.result.share));
const url = computed(() => (props.result.path && import.meta.client ? `${window.location.origin}${props.result.path}` : ''));
const copied = ref(false);

async function copy() {
  if (!url.value) return;
  await navigator.clipboard.writeText(url.value);
  copied.value = true;
}
</script>
