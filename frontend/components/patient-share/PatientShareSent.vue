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
      <div class="mx-auto flex max-w-sm flex-col gap-2">
        <UButton
          v-if="result.whatsapp"
          :to="result.whatsapp.url"
          target="_blank"
          rel="noopener noreferrer"
          icon="i-simple-icons-whatsapp"
          label="Envoyer par WhatsApp"
          size="lg"
          block
        />
        <UButton variant="outline" icon="i-lucide-copy" :label="copied ? 'Lien copié' : 'Copier le lien'" block @click="copy" />
        <p class="text-xs text-ink-soft">WhatsApp n’est pas installé ? Copiez le lien et envoyez-le par SMS ou e-mail.</p>
      </div>
    </template>
    <div>
      <UButton :to="`/partages/${result.share.id}`" variant="link" :label="kind === 'opinion' ? 'Voir la demande' : 'Voir le partage'" />
    </div>
  </div>
</template>

<script setup lang="ts">
import type { PatientShareCreated } from '@oneandlab/shared-constants';
import { recipientName } from '~/utils/patient-share';

const props = defineProps<{
  result: PatientShareCreated;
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
