<template>
  <div class="mx-auto max-w-3xl px-4 py-6 font-display text-ink">
    <h1 class="text-2xl font-medium tracking-[-0.02em]">Partages</h1>
    <p class="mb-5 text-sm text-ink-soft">Fiches patients et demandes d’avis que vous avez partagées. Un lien est valable 7 jours et peut être révoqué à tout moment.</p>

    <div v-if="loading" class="flex justify-center py-10">
      <UIcon name="i-lucide-loader-2" class="h-6 w-6 animate-spin text-primary-500" />
    </div>
    <UAlert v-else-if="error" color="error" variant="subtle" :title="error" />
    <UEmpty
      v-else-if="shares.length === 0"
      icon="i-lucide-share-2"
      title="Aucun partage"
      description="Partagez une fiche ou demandez un avis depuis le détail d’un rendez-vous."
    />
    <ul v-else class="space-y-2">
      <li
        v-for="share in shares"
        :key="share.id"
        class="rounded-xl border border-gray-100 bg-white p-4 dark:border-gray-800 dark:bg-gray-900"
      >
        <div class="flex items-start justify-between gap-3">
          <NuxtLink :to="`/partages/${share.id}`" class="min-w-0 flex-1">
            <p class="text-sm text-ink-soft">{{ share.kind === 'opinion' ? 'Demande d’avis' : 'Fiche patient' }} · {{ channelLabel(share) }}</p>
            <p class="mt-0.5 truncate font-medium text-ink">{{ recipientName(share) }}</p>
            <p class="truncate text-sm text-ink-soft">Patient : {{ share.patient?.first_name }} {{ share.patient?.last_name }}</p>
            <p class="mt-1 text-xs text-ink-soft">{{ dateLine(share) }}</p>
          </NuxtLink>
          <div class="flex shrink-0 flex-col items-end gap-2">
            <PatientShareStateBadge :state="share.state" />
            <UButton
              v-if="share.state === 'pending' || share.state === 'opened'"
              size="xs"
              color="error"
              variant="ghost"
              label="Révoquer"
              :loading="revoking === share.id"
              @click="askRevoke(share)"
            />
          </div>
        </div>
      </li>
    </ul>

    <UModal v-model:open="revokeOpen" title="Révoquer ce partage ?" :description="toRevoke ? `${recipientName(toRevoke)} ne pourra plus ouvrir le lien.` : ''">
      <template #footer>
        <div class="flex w-full justify-end gap-2">
          <UButton variant="ghost" color="neutral" label="Annuler" @click="cancelRevoke" />
          <UButton color="error" label="Révoquer" :loading="revoking !== null" @click="confirmRevoke" />
        </div>
      </template>
    </UModal>
  </div>
</template>

<script setup lang="ts">
import type { PatientShareSummary } from '@oneandlab/shared-constants';
import { apiFetch } from '~/utils/api';
import { recipientName, shareDateLine as dateLine, shareChannelLabel as channelLabel } from '~/utils/patient-share';

definePageMeta({ layout: 'dashboard', middleware: ['auth', 'role'], role: ['nurse', 'pro', 'preleveur'] });
useHead({ title: 'Partages – Cary' });

const toast = useToast();
const shares = ref<PatientShareSummary[]>([]);
const loading = ref(true);
const error = ref<string | null>(null);
const revoking = ref<string | null>(null);
const toRevoke = ref<PatientShareSummary | null>(null);
const revokeOpen = computed({
  get: () => toRevoke.value !== null,
  set: (open: boolean) => {
    if (!open) toRevoke.value = null;
  },
});

async function load() {
  loading.value = true;
  error.value = null;
  try {
    const res = await apiFetch('/shares', { method: 'GET' });
    shares.value = (res.data as PatientShareSummary[]) ?? [];
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Impossible de charger les partages.';
  } finally {
    loading.value = false;
  }
}

function askRevoke(share: PatientShareSummary): void {
  toRevoke.value = share;
}

function cancelRevoke(): void {
  toRevoke.value = null;
}

async function confirmRevoke(): Promise<void> {
  if (toRevoke.value) await revoke(toRevoke.value);
}

async function revoke(share: PatientShareSummary) {
  revoking.value = share.id;
  try {
    const res = await apiFetch(`/shares/${share.id}/revoke`, { method: 'POST' });
    const updated = res.data as PatientShareSummary;
    shares.value = shares.value.map((s) => (s.id === share.id ? { ...s, ...updated, patient: s.patient } : s));
    toRevoke.value = null;
    toast.add({ title: 'Partage révoqué', color: 'success' });
  } catch (e) {
    toast.add({ title: e instanceof Error ? e.message : 'Révocation impossible', color: 'error' });
  } finally {
    revoking.value = null;
  }
}

onMounted(load);
</script>
