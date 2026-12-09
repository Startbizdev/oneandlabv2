<template>
  <div class="mx-auto max-w-3xl px-4 py-6 font-display text-ink">
    <UButton :to="isAdmin ? '/admin/logs' : '/partages'" variant="link" icon="i-lucide-arrow-left" :label="isAdmin ? 'Logs HDS' : 'Partages'" class="mb-3 px-0" />
    <div v-if="loading || redirecting" class="flex justify-center py-10">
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
          <p v-if="content.is_sharer" class="text-sm text-ink-soft">
            Avec {{ content.share.recipient.label ?? recipientName(content.share) }} · {{ shareChannelLabel(content.share) }}
          </p>
          <p v-else class="text-sm text-ink-soft">Partagé par {{ content.sharer }}</p>
          <p v-if="content.is_sharer" class="mt-1 text-xs text-ink-soft">{{ shareDateLine(content.share) }}</p>
        </div>
        <PatientShareStateBadge :state="content.share.state" />
      </div>
      <PatientShareRecordView v-if="content.record" :record="content.record" :sharer="content.sharer" />
      <OpinionRequestPanel v-if="content.opinion" :opinion="content.opinion" :is-sharer="content.is_sharer" />

      <div class="mt-4 flex flex-wrap gap-2">
        <UButton
          v-if="content.is_sharer && content.patient_dossier_id && isCareStaff"
          :to="staffPatientFilePath(content.patient_dossier_id)"
          variant="outline"
          icon="i-lucide-user-round"
          label="Voir la fiche patient"
        />
        <UButton
          v-if="content.opinion?.can_close"
          variant="outline"
          icon="i-lucide-check-circle"
          label="Clore la demande"
          @click="() => { confirmAction = 'close' }"
        />
        <UButton
          v-if="content.can_decline"
          color="error"
          variant="outline"
          icon="i-lucide-user-x"
          label="Refuser le partage"
          @click="() => { confirmAction = 'decline' }"
        />
      </div>
      <UAlert v-if="actionError" class="mt-3" color="error" variant="subtle" :title="actionError" />

      <AppointmentConversationPanel
        v-if="content.can_chat"
        class="mt-4"
        :share-id="content.share.id"
        title="Discussion"
        :subtitle="`Entre vous et ${content.is_sharer ? (content.share.recipient.label ?? recipientName(content.share)) : content.sharer} · le patient ne la voit pas`"
      />
      <PatientShareJournal :share-id="shareId" class="mt-4" />
    </template>

    <UModal
      :open="confirmAction !== null"
      :title="confirmAction === 'close' ? 'Clore la demande d’avis ?' : 'Refuser ce partage ?'"
      :description="
        confirmAction === 'close'
          ? 'La discussion passe en lecture seule pour vous deux.'
          : 'Le patient quitte votre liste et vous n’avez plus accès à sa fiche. Le soignant qui l’a partagé est prévenu.'
      "
      @update:open="(open) => { if (!open) confirmAction = null }"
    >
      <template #footer>
        <div class="flex w-full justify-end gap-2">
          <UButton variant="ghost" color="neutral" label="Annuler" @click="() => { confirmAction = null }" />
          <UButton
            :color="confirmAction === 'close' ? 'primary' : 'error'"
            :label="confirmAction === 'close' ? 'Clore la demande' : 'Refuser'"
            :loading="acting"
            @click="runAction"
          />
        </div>
      </template>
    </UModal>
  </div>
</template>

<script setup lang="ts">
import type { PatientShareContent, PatientShareJournal as ShareJournal } from '@oneandlab/shared-constants';
import { apiFetch } from '~/utils/api';
import {
  recipientName,
  shareChannelLabel,
  shareDateLine,
  sharedPatientFileId,
  staffPatientFilePath,
} from '~/utils/patient-share';

definePageMeta({ layout: 'dashboard', middleware: ['auth', 'role'], role: ['nurse', 'pro', 'preleveur', 'super_admin'] });
useHead({ title: 'Partage – Cary', meta: [{ name: 'referrer', content: 'no-referrer' }] });

const route = useRoute();
const { user } = useAuth();
const shareId = computed(() => String(route.params.id));
const isAdmin = computed(() => user.value?.role === 'super_admin');
const isCareStaff = computed(() => user.value?.role === 'pro' || user.value?.role === 'nurse');
const adminJournal = ref<ShareJournal | null>(null);
const content = ref<PatientShareContent | null>(null);
const loading = ref(true);
const redirecting = ref(false);
const error = ref<string | null>(null);
const confirmAction = ref<'decline' | 'close' | null>(null);
const acting = ref(false);
const actionError = ref<string | null>(null);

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
    // Fiche partagée active : le destinataire arrive directement sur la fiche du patient (« Mes patients »).
    const fileId = sharedPatientFileId(content.value, user.value?.role);
    if (fileId) {
      redirecting.value = true;
      const discussion = route.query.discussion === '1' ? '&discussion=1' : '';
      await navigateTo(staffPatientFilePath(fileId) + discussion, { replace: true });
    }
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Partage introuvable.';
  } finally {
    loading.value = false;
  }
}

async function runAction() {
  const action = confirmAction.value;
  if (!action) return;
  acting.value = true;
  actionError.value = null;
  try {
    if (action === 'close') {
      const res = await apiFetch(`/shares/${encodeURIComponent(shareId.value)}/close`, { method: 'POST' });
      content.value = res.data as PatientShareContent;
    } else {
      await apiFetch(`/shares/${encodeURIComponent(shareId.value)}/decline`, { method: 'POST' });
      await load();
    }
    confirmAction.value = null;
  } catch (e) {
    actionError.value = e instanceof Error ? e.message : 'Action impossible. Réessayez.';
    confirmAction.value = null;
  } finally {
    acting.value = false;
  }
}

onMounted(load);
</script>
