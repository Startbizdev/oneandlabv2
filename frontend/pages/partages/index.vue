<template>
  <AppPageShell>
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Partages"
        description="Fiches et demandes d’avis partagées. Un partage reste actif jusqu’à sa révocation ; un lien WhatsApp vaut 7 jours."
      />
    </template>

    <ListSkeleton v-if="loading" label="Chargement des partages" />
    <UAlert v-else-if="error" color="error" variant="subtle" :title="error" />
    <UEmpty
      v-else-if="shares.length === 0"
      icon="i-lucide-share-2"
      title="Aucun partage"
      description="Partagez une fiche ou demandez un avis depuis une fiche patient ou le détail d’un rendez-vous."
    />
    <!-- Une ligne par partage : destinataire, patient, dates ; état et révocation à droite. -->
    <ul v-else class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
      <li v-for="share in shares" :key="share.id" class="flex flex-col sm:flex-row sm:items-center sm:gap-3 sm:pr-3">
        <NuxtLink
          :to="`/partages/${share.id}`"
          class="flex min-w-0 flex-1 flex-col gap-0.5 px-4 py-3 transition-colors hover:bg-mist/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-900 sm:pr-0"
        >
          <span class="flex items-center gap-2 text-[13px] text-ink-soft">
            {{ share.kind === 'opinion' ? 'Demande d’avis' : 'Fiche patient' }} · {{ channelLabel(share) }}
            <PatientShareStateBadge :state="share.state" class="shrink-0" />
          </span>
          <span class="truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ share.recipient.label ?? recipientName(share) }}</span>
          <span class="text-[13px] text-ink-soft sm:truncate">Patient : {{ share.patient?.first_name }} {{ share.patient?.last_name }} · {{ dateLine(share) }}</span>
        </NuxtLink>
        <UButton
          v-if="shareIsLive(share)"
          size="sm"
          color="error"
          variant="ghost"
          label="Révoquer"
          class="-mt-2 mb-2 ml-2 self-start sm:m-0 sm:self-center"
          :loading="revoking === share.id"
          @click="askRevoke(share)"
        />
      </li>
    </ul>

    <UModal v-model:open="revokeOpen" title="Révoquer ce partage ?" :description="revokeDescription">
      <template #footer>
        <div class="flex w-full justify-end gap-2">
          <UButton variant="ghost" color="neutral" label="Annuler" @click="cancelRevoke" />
          <UButton color="error" label="Révoquer" :loading="revoking !== null" @click="confirmRevoke" />
        </div>
      </template>
    </UModal>
  </AppPageShell>
</template>

<script setup lang="ts">
import type { PatientShareSummary } from '@oneandlab/shared-constants';
import { apiFetch } from '~/utils/api';
import { recipientName, shareDateLine as dateLine, shareChannelLabel as channelLabel, shareIsLive } from '~/utils/patient-share';

definePageMeta({ layout: 'dashboard', middleware: ['auth', 'role'], role: ['nurse', 'pro', 'preleveur'] });
useHead({ title: 'Partages – Cary' });

const toast = useToast();
const shares = ref<PatientShareSummary[]>([]);
const loading = ref(true);
const error = ref<string | null>(null);
const revoking = ref<string | null>(null);
const toRevoke = ref<PatientShareSummary | null>(null);
const revokeDescription = computed(() => {
  const share = toRevoke.value;
  if (!share) return '';
  const who = share.recipient.label ?? recipientName(share);
  return share.state === 'active'
    ? `Le patient quittera la liste de ${who}, qui n’aura plus accès à sa fiche ni à la discussion.`
    : `${who} ne pourra plus ouvrir le lien.`;
});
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
