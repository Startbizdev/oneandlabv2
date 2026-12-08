<template>
  <div class="mx-auto max-w-3xl px-4 py-6 font-display text-ink">
    <UButton :to="isAdmin ? '/admin/logs' : '/partages'" variant="link" icon="i-lucide-arrow-left" :label="isAdmin ? 'Logs HDS' : 'Partages'" class="mb-3 px-0" />
    <div v-if="loading" class="flex justify-center py-10">
      <UIcon name="i-lucide-loader-2" class="h-6 w-6 animate-spin text-primary-500" />
    </div>
    <UAlert v-else-if="error" color="error" variant="subtle" :title="error" />
    <template v-else-if="isAdmin">
      <div class="mb-4 flex items-start justify-between gap-3">
        <div>
          <h1 class="text-2xl font-medium tracking-[-0.02em]">Journal du partage</h1>
          <p v-if="adminJournal" class="text-sm text-ink-soft">
            {{ adminJournal.sharer }} → {{ recipientName(adminJournal.share) }} · {{ shareChannelLabel(adminJournal.share) }}
          </p>
        </div>
        <PatientShareStateBadge v-if="adminJournal" :state="adminJournal.share.state" />
      </div>
      <PatientShareJournal :share-id="shareId" @loaded="adminJournal = $event" />
    </template>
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
      <OpinionRequestPanel
        v-if="content.opinion"
        :opinion="content.opinion"
        :share-id="content.share.id"
        :is-sharer="content.is_sharer"
        @answered="onAnswered"
      />
      <PatientShareJournal v-if="content.is_sharer" :share-id="shareId" class="mt-4" />
    </template>
  </div>
</template>

<script setup lang="ts">
import type { PatientShareContent, PatientShareJournal as ShareJournal } from '@oneandlab/shared-constants';
import { apiFetch } from '~/utils/api';
import { recipientName, shareChannelLabel, shareDateLine } from '~/utils/patient-share';

definePageMeta({ layout: 'dashboard', middleware: ['auth', 'role'], role: ['nurse', 'pro', 'preleveur', 'super_admin'] });
useHead({ title: 'Partage – Cary', meta: [{ name: 'referrer', content: 'no-referrer' }] });

const route = useRoute();
const { user } = useAuth();
const shareId = computed(() => String(route.params.id));
const isAdmin = computed(() => user.value?.role === 'super_admin');
const adminJournal = ref<ShareJournal | null>(null);
const content = ref<PatientShareContent | null>(null);
const loading = ref(true);
const error = ref<string | null>(null);

function onAnswered(updated: PatientShareContent) {
  content.value = updated;
}

async function load() {
  if (isAdmin.value) {
    // L'administration voit le journal, pas le contenu patient.
    loading.value = false;
    return;
  }
  loading.value = true;
  error.value = null;
  try {
    const res = await apiFetch(`/shares/${encodeURIComponent(shareId.value)}`, { method: 'GET' });
    content.value = res.data as PatientShareContent;
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Partage introuvable.';
  } finally {
    loading.value = false;
  }
}

onMounted(load);
</script>
