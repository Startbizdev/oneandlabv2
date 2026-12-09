<template>
  <div class="space-y-3">
    <section
      v-for="r in received"
      :key="r.share_id"
      class="space-y-3 rounded-xl border border-primary-100 bg-primary-50/40 p-4 dark:border-primary-900 dark:bg-primary-950/30"
    >
      <div>
        <p class="text-xs uppercase tracking-wide text-ink-soft">Patient partagé avec vous</p>
        <p class="mt-1 font-medium text-ink">Partagé par {{ r.shared_by }}</p>
        <p class="text-sm text-ink-soft">
          Depuis le {{ shareDate(r.since) }}. Vous voyez ses soins, rendez-vous, transmissions et ordonnances ; sa fiche reste
          modifiable par le soignant qui le suit.
        </p>
      </div>
      <div class="flex flex-wrap gap-2">
        <UButton size="sm" icon="i-lucide-message-circle" label="Discuter" @click="toggle('chat', r.share_id)" />
        <UButton size="sm" variant="ghost" icon="i-lucide-history" :label="open === `journal:${r.share_id}` ? 'Masquer l’historique' : 'Historique du partage'" @click="toggle('journal', r.share_id)" />
        <UButton size="sm" color="error" variant="outline" label="Refuser le partage" @click="ask('decline', r.share_id, r.shared_by)" />
      </div>
      <AppointmentConversationPanel
        v-if="open === `chat:${r.share_id}`"
        :share-id="r.share_id"
        title="Discussion"
        :subtitle="`Avec ${r.shared_by} · le patient ne la voit pas`"
      />
      <PatientShareJournal v-if="open === `journal:${r.share_id}`" :share-id="r.share_id" />
    </section>

    <section v-if="sent.length" class="space-y-3 rounded-xl border border-gray-100 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
      <p class="text-xs uppercase tracking-wide text-ink-soft">Partagé avec</p>
      <div v-for="s in sent" :key="s.share_id" class="space-y-3">
        <div class="flex flex-wrap items-center gap-2">
          <div class="min-w-0 flex-1">
            <p class="text-sm text-ink">{{ s.shared_with }}</p>
            <p class="text-xs text-ink-soft">Depuis le {{ shareDate(s.since) }}</p>
          </div>
          <UButton size="xs" variant="soft" icon="i-lucide-message-circle" label="Discuter" @click="toggle('chat', s.share_id)" />
          <UButton size="xs" color="error" variant="ghost" label="Révoquer" @click="ask('revoke', s.share_id, s.shared_with)" />
        </div>
        <AppointmentConversationPanel
          v-if="open === `chat:${s.share_id}`"
          :share-id="s.share_id"
          title="Discussion"
          :subtitle="`Avec ${s.shared_with} · le patient ne la voit pas`"
        />
      </div>
    </section>

    <div v-if="!restricted" class="flex flex-wrap gap-2">
      <UButton :to="`/partages/nouveau?patient=${encodeURIComponent(patientId)}&kind=record`" variant="outline" icon="i-lucide-share-2" label="Partager la fiche" />
      <UButton :to="`/partages/nouveau?patient=${encodeURIComponent(patientId)}&kind=opinion`" variant="outline" icon="i-lucide-stethoscope" label="Demander un avis" />
    </div>
    <UAlert v-if="error" color="error" variant="subtle" :title="error" />

    <UModal
      :open="pending !== null"
      :title="pending?.action === 'decline' ? 'Refuser ce partage ?' : 'Révoquer ce partage ?'"
      :description="
        pending?.action === 'decline'
          ? `Le patient quitte votre liste. ${pending.who} est prévenu(e).`
          : pending
            ? `Le patient quittera la liste de ${pending.who}, qui n’aura plus accès à sa fiche ni à la discussion.`
            : ''
      "
      @update:open="(v) => { if (!v) pending = null }"
    >
      <template #footer>
        <div class="flex w-full justify-end gap-2">
          <UButton variant="ghost" color="neutral" label="Annuler" @click="() => { pending = null }" />
          <UButton color="error" :label="pending?.action === 'decline' ? 'Refuser' : 'Révoquer'" :loading="acting" @click="confirm" />
        </div>
      </template>
    </UModal>
  </div>
</template>

<script setup lang="ts">
import type { PatientFileShares } from '@oneandlab/shared-constants';
import { apiFetch } from '~/utils/api';
import { shareDate } from '~/utils/patient-share';

/**
 * Fiche patient : partage reçu (« Partagé par … », discussion, historique, refus), partages envoyés
 * (discussion, révocation) et boutons « Partager la fiche » / « Demander un avis ».
 */
const props = defineProps<{ patientId: string; shares: PatientFileShares | null }>();
const emit = defineEmits<{ changed: [action: 'decline' | 'revoke'] }>();

const received = computed(() => props.shares?.received ?? []);
const sent = computed(() => props.shares?.sent ?? []);
const restricted = computed(() => props.shares?.restricted === true);
const route = useRoute();
const open = ref<string | null>(null);
const pending = ref<{ action: 'decline' | 'revoke'; shareId: string; who: string } | null>(null);
const acting = ref(false);
const error = ref<string | null>(null);

// Notification « nouveau message » : la discussion du partage reçu s'ouvre directement.
watch(
  () => [route.query.discussion, received.value[0]?.share_id] as const,
  ([discussion, first]) => {
    if (discussion === '1' && first && open.value === null) open.value = `chat:${first}`;
  },
  { immediate: true },
);

function toggle(kind: 'chat' | 'journal', shareId: string) {
  const key = `${kind}:${shareId}`;
  open.value = open.value === key ? null : key;
}

function ask(action: 'decline' | 'revoke', shareId: string, who: string) {
  pending.value = { action, shareId, who };
}

async function confirm() {
  const p = pending.value;
  if (!p) return;
  acting.value = true;
  error.value = null;
  try {
    await apiFetch(`/shares/${encodeURIComponent(p.shareId)}/${p.action}`, { method: 'POST' });
    pending.value = null;
    emit('changed', p.action);
  } catch (e) {
    pending.value = null;
    error.value = e instanceof Error ? e.message : 'Action impossible. Réessayez.';
  } finally {
    acting.value = false;
  }
}
</script>
