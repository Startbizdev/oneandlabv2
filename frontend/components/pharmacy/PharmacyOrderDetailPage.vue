<template>
  <AppPageShell max-width="5xl" class="space-y-6">
    <template #pageHeader>
      <AppPageHeader :edge-bleed="false" :title="pageTitle" :description="pageDescription">
        <template #actions>
          <UButton
            v-if="mode === 'requester'"
            color="primary"
            icon="i-lucide-plus"
            :to="`${listPath}/new`"
          >
            Nouvelle commande
          </UButton>
          <UButton variant="ghost" color="neutral" icon="i-lucide-arrow-left" :to="listPath">
            Retour
          </UButton>
        </template>
      </AppPageHeader>
    </template>

    <div v-if="loading" class="flex justify-center py-16">
      <UIcon name="i-lucide-loader-2" class="h-8 w-8 animate-spin text-primary" />
    </div>

    <template v-else-if="order">
      <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
          <UCard>
            <div class="flex flex-wrap items-center gap-2">
              <UBadge :color="statusColor(order.status)" variant="subtle">
                {{ statusLabel(order.status) }}
              </UBadge>
              <span class="text-sm text-muted">{{ fulfillmentLabel(order.fulfillment_mode) }}</span>
            </div>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
              <div>
                <dt class="text-muted">Patient</dt>
                <dd class="font-medium">
                  <NuxtLink
                    v-if="mode !== 'patient'"
                    :to="patientProfileLink(order)"
                    class="text-primary hover:underline"
                  >
                    {{ order.relative_display_name || order.patient_display_name || 'Patient' }}
                  </NuxtLink>
                  <span v-else>{{ order.relative_display_name || order.patient_display_name || 'Patient' }}</span>
                </dd>
              </div>
              <div>
                <dt class="text-muted">Pharmacie</dt>
                <dd class="font-medium">
                  <button
                    type="button"
                    class="text-left text-primary hover:underline"
                    @click="pharmacyProfileOpen = true"
                  >
                    {{ order.pharmacy_display_name || 'Pharmacie' }}
                  </button>
                </dd>
              </div>
              <div v-if="mode === 'receiver' && (order.patient_phone || order.patient_email)">
                <dt class="text-muted">Contact du patient</dt>
                <dd class="space-y-1">
                  <p v-if="order.patient_phone">
                    <a :href="`tel:${order.patient_phone}`" class="text-primary hover:underline">{{ order.patient_phone }}</a>
                  </p>
                  <p v-if="order.patient_email">
                    <a :href="`mailto:${order.patient_email}`" class="text-primary hover:underline">{{ order.patient_email }}</a>
                  </p>
                </dd>
              </div>
              <div v-if="order.desired_fulfillment_date">
                <dt class="text-muted">Date souhaitée</dt>
                <dd class="font-medium">{{ formatDesiredDate(order.desired_fulfillment_date) }}</dd>
              </div>
              <div v-if="order.delivery_postal_code">
                <dt class="text-muted">Code postal livraison</dt>
                <dd>{{ order.delivery_postal_code }}</dd>
              </div>
              <div
                v-if="order.delivery_address?.formatted_address || order.delivery_address?.label"
                class="sm:col-span-2"
              >
                <dt class="text-muted">Adresse de livraison</dt>
                <dd>{{ order.delivery_address.formatted_address || order.delivery_address.label }}</dd>
              </div>
              <div v-if="orderedByLabel || showRequesterFiche" class="sm:col-span-2">
                <dt class="text-muted">{{ mode === 'receiver' ? 'Professionnel de santé' : 'Commande passée par' }}</dt>
                <dd class="space-y-1">
                  <NuxtLink
                    v-if="showRequesterFiche"
                    :to="requesterFicheLink"
                    class="font-medium text-primary hover:underline"
                  >
                    {{ orderedByLabel || order.requester_display_name || 'Voir la fiche' }}
                  </NuxtLink>
                  <p v-else class="font-medium text-primary">{{ orderedByLabel }}</p>
                  <p v-if="mode === 'receiver' && order.requester_emploi" class="text-muted">{{ order.requester_emploi }}</p>
                  <p v-if="mode === 'receiver' && order.requester_phone">
                    <a :href="`tel:${order.requester_phone}`" class="text-primary hover:underline">{{ order.requester_phone }}</a>
                  </p>
                  <p v-if="mode === 'receiver' && order.requester_email">
                    <a :href="`mailto:${order.requester_email}`" class="text-primary hover:underline">{{ order.requester_email }}</a>
                  </p>
                  <NuxtLink
                    v-if="showRequesterFiche"
                    :to="requesterFicheLink"
                    class="inline-flex text-sm text-primary hover:underline"
                  >
                    Voir la fiche du professionnel
                  </NuxtLink>
                </dd>
              </div>
              <div v-if="order.requester_comment" class="sm:col-span-2">
                <dt class="text-muted">Commentaire demandeur</dt>
                <dd class="whitespace-pre-wrap">{{ order.requester_comment }}</dd>
              </div>
              <div v-if="order.pharmacy_note" class="sm:col-span-2">
                <dt class="text-muted">Note pharmacie</dt>
                <dd class="whitespace-pre-wrap">{{ order.pharmacy_note }}</dd>
              </div>
              <div v-if="order.rejection_reason" class="sm:col-span-2">
                <dt class="text-muted">Motif de refus</dt>
                <dd class="text-error whitespace-pre-wrap">{{ order.rejection_reason }}</dd>
              </div>
            </dl>
          </UCard>

          <UCard>
            <template #header>
              <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">Ordonnances</h2>
            </template>
            <div v-if="order.prescription_document_ids.length" class="space-y-3">
              <p class="text-sm text-muted">
                {{
                  order.prescription_document_ids.length === 1
                    ? '1 ordonnance jointe à cette commande.'
                    : `${order.prescription_document_ids.length} ordonnances jointes à cette commande.`
                }}
              </p>
              <UButton
                variant="outline"
                icon="i-lucide-file-text"
                :to="`${listPath}/${orderId}/ordonnances`"
              >
                Voir et télécharger les ordonnances
              </UButton>
            </div>
            <p v-else class="text-sm text-muted">Aucune ordonnance jointe.</p>
            <div v-if="order.can_attach_prescriptions" class="mt-3">
              <input
                ref="attachInputRef"
                type="file"
                class="hidden"
                :accept="MEDICAL_DOCUMENT_ACCEPT"
                @change="onAttachFile"
              />
              <UButton
                variant="outline"
                color="neutral"
                icon="i-lucide-file-plus-2"
                :loading="attachingPrescription"
                @click="attachInputRef?.click()"
              >
                Ajouter une ordonnance
              </UButton>
            </div>
          </UCard>

          <NuxtLink
            :to="`${listPath}/${orderId}/messages`"
            class="flex items-center gap-3 rounded-xl px-4 py-3 ring-1 ring-default/60 transition-colors hover:bg-elevated/60"
          >
            <UIcon name="i-lucide-message-circle" class="h-5 w-5 shrink-0 text-muted" />
            <span class="flex-1 text-sm font-medium">Messages</span>
            <span v-if="messageCount !== null" class="text-sm text-muted">{{ messageCount }}</span>
            <UIcon name="i-lucide-chevron-right" class="h-4 w-4 shrink-0 text-muted" />
          </NuxtLink>
        </div>

        <aside class="space-y-6">
          <UCard>
            <template #header>
              <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">Informations</h2>
            </template>
            <dl class="space-y-3 text-sm">
              <div>
                <dt class="text-muted">Créée le</dt>
                <dd class="font-medium">{{ formatDate(order.created_at) }}</dd>
              </div>
              <div>
                <dt class="text-muted">Dernière mise à jour</dt>
                <dd class="font-medium">{{ formatDate(order.updated_at) }}</dd>
              </div>
              <div>
                <dt class="text-muted">Référence</dt>
                <dd class="font-mono text-xs break-all">{{ order.id }}</dd>
              </div>
            </dl>
          </UCard>

          <UCard v-if="mode === 'admin'">
            <template #header>
              <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">Suivi administration</h2>
            </template>
            <dl class="space-y-3 text-sm">
              <div>
                <dt class="text-muted">Demandeur</dt>
                <dd>
                  <NuxtLink :to="profileLink(order.requester_id)" class="font-medium text-primary hover:underline">
                    {{ requesterRoleLabel(order.requester_role) }}
                  </NuxtLink>
                  <p class="mt-0.5 font-mono text-xs text-muted break-all">{{ order.requester_id }}</p>
                </dd>
              </div>
              <div v-if="order.relative_id">
                <dt class="text-muted">Proche (ID)</dt>
                <dd class="font-mono text-xs break-all">{{ order.relative_id }}</dd>
              </div>
              <div v-if="order.created_by_admin_id">
                <dt class="text-muted">Créée par admin</dt>
                <dd>
                  <NuxtLink :to="profileLink(order.created_by_admin_id)" class="text-primary hover:underline font-mono text-xs break-all">
                    {{ order.created_by_admin_id }}
                  </NuxtLink>
                </dd>
              </div>
            </dl>
          </UCard>
        </aside>
      </div>

      <UCard v-if="showPharmacyActions">
        <template #header>
          <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">Actions pharmacie</h2>
        </template>
        <div class="flex flex-wrap gap-2">
          <UButton color="success" icon="i-lucide-check" :loading="actionLoading" @click="accept">
            Accepter
          </UButton>
          <UButton color="error" variant="outline" icon="i-lucide-x" @click="() => { showRefuseModal = true }">
            Refuser
          </UButton>
          <UButton
            v-if="order.status === 'acceptee'"
            color="primary"
            variant="outline"
            icon="i-lucide-truck"
            :loading="actionLoading"
            @click="setStatus('en_cours')"
          >
            Marquer en cours
          </UButton>
          <UButton
            v-if="order.status === 'en_cours'"
            color="primary"
            icon="i-lucide-check-circle"
            :loading="actionLoading"
            @click="setStatus('terminee')"
          >
            Terminer
          </UButton>
        </div>
      </UCard>

      <UCard v-if="mode === 'requester' || canCancelOrder">
        <template #header>
          <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">Actions</h2>
        </template>
        <div class="flex flex-wrap gap-2">
          <UButton v-if="mode === 'requester'" color="primary" icon="i-lucide-plus" :to="`${listPath}/new`">
            Nouvelle commande
          </UButton>
          <UButton
            v-if="canCancelOrder"
            color="error"
            variant="outline"
            icon="i-lucide-ban"
            :loading="actionLoading"
            @click="cancelOrder"
          >
            Annuler la commande
          </UButton>
        </div>
      </UCard>

    </template>

    <ClientOnly>
      <Teleport to="body">
        <div
          v-if="showRefuseModal"
          class="fixed inset-0 z-[100] flex items-center justify-center p-4"
          role="dialog"
          aria-modal="true"
        >
          <div class="absolute inset-0 bg-black/50" @click="() => { showRefuseModal = false }" />
          <div class="relative z-10 w-full max-w-md rounded-xl border border-default bg-default p-5 shadow-xl">
            <h3 class="font-display text-[17px] font-bold text-ink dark:text-white">Refuser la commande</h3>
            <UFormField label="Motif de refus" name="reason" class="mt-4">
              <UTextarea v-model="refusalReason" :rows="3" placeholder="Obligatoire…" />
            </UFormField>
            <div class="mt-4 flex justify-end gap-2">
              <UButton variant="ghost" color="neutral" @click="() => { showRefuseModal = false }">Annuler</UButton>
              <UButton color="error" :loading="actionLoading" @click="refuse">Confirmer</UButton>
            </div>
          </div>
        </div>
      </Teleport>
    </ClientOnly>

    <PharmacyPublicProfileModal
      :open="pharmacyProfileOpen"
      :pharmacy-id="order?.pharmacy_id ?? null"
      @close="pharmacyProfileOpen = false"
    />
  </AppPageShell>
</template>

<script setup lang="ts">
import type { PharmacyOrder, PharmacyOrderStatus } from '@oneandlab/shared-types';
import { PHARMACY_FULFILLMENT_LABELS, PHARMACY_ORDER_STATUS_LABELS } from '@oneandlab/shared-constants';
import { parseAppointmentDateFrance } from '@oneandlab/shared-utils';
import { downloadMedicalDocument } from '~/utils/download-medical-document';
import { apiFetch } from '~/utils/api';
import {
  MEDICAL_DOCUMENT_ACCEPT,
  isAllowedMedicalDocumentFile,
  isMedicalDocumentTooLarge,
  medicalDocumentFormatError,
} from '~/utils/medical-document-upload';

const props = defineProps<{
  orderId: string;
  listPath: string;
  mode: 'requester' | 'receiver' | 'patient' | 'admin';
  pageTitle?: string;
  pageDescription?: string;
}>();

const toast = useAppToast();
const { user } = useAuth();
const { fetchOrder, updateOrderStatus, fetchMessages } = usePharmacyModule();

const loading = ref(true);
const order = ref<PharmacyOrder | null>(null);
const actionLoading = ref(false);

const messageCount = ref<number | null>(null);

const showRefuseModal = ref(false);
const pharmacyProfileOpen = ref(false);
const refusalReason = ref('');

const pageTitle = computed(() => props.pageTitle ?? 'Détail commande');
const pageDescription = computed(() => {
  if (props.pageDescription) return props.pageDescription;
  return order.value ? `Statut : ${statusLabel(order.value.status)}` : '';
});

function profileLink(userId: string): string {
  return `/profile?userId=${encodeURIComponent(userId)}`;
}

/** Commande pour un proche : la page profil ouvre le dossier du proche à partir du titulaire. */
function patientProfileLink(current: PharmacyOrder): string {
  if (!current.relative_id) return profileLink(current.patient_id);
  return `/profile?${new URLSearchParams({ userId: current.patient_id, relativeId: current.relative_id }).toString()}`;
}

function requesterRoleLabel(role: string): string {
  const map: Record<string, string> = {
    nurse: 'Infirmier·ère',
    pro: 'Professionnel de santé',
    super_admin: 'Administration',
  };
  return map[role] ?? role;
}

const showPharmacyActions = computed(() => {
  if (props.mode !== 'receiver' || !order.value) return false;
  return ['en_attente', 'acceptee', 'en_cours', 'complement_demande'].includes(order.value.status);
});

const orderedByLabel = computed(() => {
  const current = order.value;
  if (!current) return null;
  const name = current.requester_display_name?.trim();
  if (!name || current.requester_id === user.value?.id) return null;
  if (current.requester_id === current.patient_id) return null;
  if (props.mode === 'receiver') {
    if (current.requester_role === 'nurse') return `Infirmier · ${name}`;
    if (current.requester_emploi?.trim()) return `${current.requester_emploi.trim()} · ${name}`;
    if (current.requester_role === 'pro') return `Professionnel de santé · ${name}`;
    return name;
  }
  if (current.requester_role === 'nurse') return `Votre infirmier · ${name}`;
  if (current.requester_role === 'pro') return `Votre professionnel · ${name}`;
  return name;
});

const showRequesterFiche = computed(() => {
  const current = order.value;
  if (!current) return false;
  if (current.requester_id === user.value?.id) return false;
  if (current.requester_id === current.patient_id) return false;
  if (current.requester_id === current.pharmacy_id) return false;
  return current.requester_role === 'nurse' || current.requester_role === 'pro';
});

const requesterFicheLink = computed(() => {
  const current = order.value;
  if (!current) return '/profile';
  const slug = current.requester_public_slug?.trim();
  if (slug && current.requester_role === 'nurse') return `/infirmier/${encodeURIComponent(slug)}`;
  if (slug && current.requester_role === 'pro') return `/professionnel/${encodeURIComponent(slug)}`;
  return profileLink(current.requester_id);
});

const canCancelOrder = computed(() => {
  const current = order.value;
  const uid = user.value?.id;
  if (!current || !uid) return false;
  if (['terminee', 'refusee', 'annulee'].includes(current.status)) return false;
  return (
    uid === current.requester_id
    || uid === current.patient_id
    || uid === current.pharmacy_id
    || user.value?.role === 'super_admin'
  );
});

function statusLabel(status: PharmacyOrderStatus): string {
  return PHARMACY_ORDER_STATUS_LABELS[status] ?? status;
}

function fulfillmentLabel(mode: string): string {
  return PHARMACY_FULFILLMENT_LABELS[mode as keyof typeof PHARMACY_FULFILLMENT_LABELS] ?? mode;
}

function statusColor(status: PharmacyOrderStatus): 'warning' | 'success' | 'info' | 'error' | 'neutral' {
  const map: Record<PharmacyOrderStatus, 'warning' | 'success' | 'info' | 'error' | 'neutral'> = {
    en_attente: 'warning',
    acceptee: 'success',
    en_cours: 'info',
    terminee: 'success',
    refusee: 'error',
    complement_demande: 'warning',
    annulee: 'neutral',
  };
  return map[status] ?? 'neutral';
}

function formatDate(value: string): string {
  const date = parseAppointmentDateFrance(value);
  if (Number.isNaN(date.getTime())) return '—';
  return date.toLocaleString('fr-FR', {
    timeZone: 'Europe/Paris',
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function formatDesiredDate(value: string): string {
  return new Date(`${value}T12:00:00`).toLocaleDateString('fr-FR', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  });
}

async function openPrescription(documentId: string, index: number) {
  try {
    await downloadMedicalDocument(documentId, `ordonnance-${index + 1}`);
  } catch (e: unknown) {
    toast.add({
      title: 'Ordonnance indisponible',
      description: e instanceof Error ? e.message : 'Téléchargement impossible',
      color: 'error',
    });
  }
}

const attachInputRef = ref<HTMLInputElement | null>(null);
const attachingPrescription = ref(false);

/** Ajoute une ordonnance à une commande déjà envoyée (même API que le mobile) ; la pharmacie est notifiée. */
async function onAttachFile(event: Event) {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  input.value = '';
  const current = order.value;
  if (!file || !current || attachingPrescription.value) return;
  if (!isAllowedMedicalDocumentFile(file, 'ordonnance')) {
    toast.add({ title: medicalDocumentFormatError('ordonnance'), color: 'warning' });
    return;
  }
  if (isMedicalDocumentTooLarge(file)) {
    toast.add({ title: 'Fichier trop volumineux (25 Mo max)', color: 'warning' });
    return;
  }
  attachingPrescription.value = true;
  try {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('document_type', 'ordonnance');
    formData.append('patient_id', current.patient_id);
    if (current.relative_id) formData.append('relative_id', current.relative_id);
    const uploaded = (await apiFetch('/medical-documents', { method: 'POST', body: formData })) as {
      success?: boolean;
      data?: { id?: string };
      error?: string;
    };
    const documentId = uploaded.data?.id ? String(uploaded.data.id) : '';
    if (!uploaded.success || !documentId) throw new Error(uploaded.error || 'Envoi de l’ordonnance impossible');
    const res = (await apiFetch(`/pharmacy-orders/${encodeURIComponent(current.id)}/prescriptions`, {
      method: 'POST',
      body: { document_ids: [documentId] },
    })) as { success?: boolean; data?: PharmacyOrder; error?: string };
    if (!res.success || !res.data) throw new Error(res.error || 'L’ordonnance n’a pas pu être ajoutée.');
    toast.add({ title: 'Ordonnance ajoutée', color: 'success' });
    // Relecture complète (noms, libellés) : la réponse de l'ajout ne porte que la commande brute.
    order.value = await fetchOrder(props.orderId).catch(() => res.data ?? current);
  } catch (e: unknown) {
    toast.add({
      title: 'Ordonnance non ajoutée',
      description: e instanceof Error ? e.message : 'L’ordonnance n’a pas pu être ajoutée.',
      color: 'error',
    });
  } finally {
    attachingPrescription.value = false;
  }
}

async function loadOrder() {
  loading.value = true;
  try {
    order.value = await fetchOrder(props.orderId);
  } catch (e: unknown) {
    toast.add({
      title: 'Erreur',
      description: e instanceof Error ? e.message : 'Commande introuvable',
      color: 'error',
    });
  } finally {
    loading.value = false;
  }
}

async function loadMessageCount() {
  try {
    const data = await fetchMessages(props.orderId);
    messageCount.value = data.messages.length;
  } catch (e: unknown) {
    console.warn('[pharmacy-order] message count unavailable', e);
    messageCount.value = null;
  }
}

async function setStatus(status: PharmacyOrderStatus, patch: { rejection_reason?: string } = {}) {
  actionLoading.value = true;
  try {
    order.value = await updateOrderStatus(props.orderId, status, patch);
    toast.add({ title: 'Statut mis à jour', color: 'success' });
    await loadMessageCount();
  } catch (e: unknown) {
    toast.add({
      title: 'Erreur',
      description: e instanceof Error ? e.message : 'Action impossible',
      color: 'error',
    });
  } finally {
    actionLoading.value = false;
  }
}

async function accept() {
  await setStatus('acceptee');
}

async function refuse() {
  if (!refusalReason.value.trim()) {
    toast.add({ title: 'Motif requis', color: 'warning' });
    return;
  }
  showRefuseModal.value = false;
  await setStatus('refusee', { rejection_reason: refusalReason.value.trim() });
  refusalReason.value = '';
}

async function cancelOrder() {
  await setStatus('annulee');
}

onMounted(async () => {
  await Promise.all([loadOrder(), loadMessageCount()]);
});
</script>
