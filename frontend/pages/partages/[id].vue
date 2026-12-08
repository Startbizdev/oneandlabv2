<template>
  <div class="mx-auto max-w-3xl px-4 py-6 font-display text-ink">
    <UButton to="/partages" variant="link" icon="i-lucide-arrow-left" label="Partages" class="mb-3 px-0" />
    <div v-if="loading" class="flex justify-center py-10">
      <UIcon name="i-lucide-loader-2" class="h-6 w-6 animate-spin text-primary-500" />
    </div>
    <UAlert v-else-if="error" color="error" variant="subtle" :title="error" />
    <template v-else-if="content">
      <div class="mb-4 flex items-start justify-between gap-3">
        <div>
          <h1 class="text-2xl font-medium tracking-[-0.02em]">{{ content.kind === 'opinion' ? 'Demande d’avis' : 'Fiche patient partagée' }}</h1>
          <p v-if="content.is_sharer" class="text-sm text-ink-soft">Avec {{ recipientName(content.share) }} · {{ shareChannelLabel(content.share) }}</p>
          <p v-else class="text-sm text-ink-soft">Partagé par {{ content.sharer }}</p>
          <p v-if="content.is_sharer" class="mt-1 text-xs text-ink-soft">{{ shareDateLine(content.share) }}</p>
        </div>
        <PatientShareStateBadge :state="content.share.state" />
      </div>
      <PatientShareRecordView v-if="content.record" :record="content.record" :sharer="content.sharer" />
      <slot />
    </template>
  </div>
</template>

<script setup lang="ts">
import type { PatientShareContent } from '@oneandlab/shared-constants';
import { apiFetch } from '~/utils/api';
import { recipientName, shareChannelLabel, shareDateLine } from '~/utils/patient-share';

definePageMeta({ layout: 'dashboard', middleware: ['auth', 'role'], role: ['nurse', 'pro', 'preleveur', 'admin'] });
useHead({ title: 'Partage – Cary', meta: [{ name: 'referrer', content: 'no-referrer' }] });

const route = useRoute();
const content = ref<PatientShareContent | null>(null);
const loading = ref(true);
const error = ref<string | null>(null);

async function load() {
  loading.value = true;
  error.value = null;
  try {
    const res = await apiFetch(`/shares/${encodeURIComponent(String(route.params.id))}`, { method: 'GET' });
    content.value = res.data as PatientShareContent;
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Partage introuvable.';
  } finally {
    loading.value = false;
  }
}

onMounted(load);
</script>
