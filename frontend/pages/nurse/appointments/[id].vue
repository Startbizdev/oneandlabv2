<template>
  <AppointmentDetailPage
    ref="detailRef"
    base-path="/nurse"
    :show-sidebar-actions-card="nurseSidebarActionsCardVisible"
  >
    <template #prescriptionSection="{ appointment, documents, loadDocuments }">
      <PrescriptionSection
        v-if="appointment && !['canceled'].includes(appointment.status) && nurseCanGeneratePrescription"
        :patient-id="appointment.patient_id"
        :appointment="{ id: appointment.id }"
        :documents="documents"
        :load-documents="loadDocuments"
        prescription-kind="nursing"
      />
    </template>
    <template #sidebarActions="{ appointment, loadAppointment }">
      <div class="flex flex-col gap-3">
        <AppointmentDetailSidebarTerminalShell :status="appointment.status">
          <template #after>
            <UAlert
              v-if="isAppointmentCanceled(appointment.status) && appointment.type === 'nursing'"
              color="neutral"
              variant="subtle"
              icon="i-lucide-share-2"
              title="Partage indisponible"
              description="Le bouton « Partager » (WhatsApp, lien) sert à proposer un soin encore actif à un confrère. Pour un rendez-vous annulé, le partage n’est plus proposé."
              class="rounded-xl text-left"
            />
          </template>
          <div class="flex flex-col gap-2">
            <div
              v-if="nurseCanManageAppointmentActions(appointment)"
              class="grid grid-cols-2 gap-2 md:grid-cols-1 [&>*:only-child]:col-span-2 md:[&>*:only-child]:col-span-1"
            >
              <UButton
                type="button"
                color="primary"
                variant="solid"
                size="md"
                leading-icon="i-lucide-calendar-plus"
                class="flex-1 min-w-0 justify-center"
                :on-click="() => openRescheduleModal(appointment)"
              >
                Reprendre le RDV
              </UButton>
            </div>
  
            <UButton
              v-if="nurseOwnerOnlyActionsVisible(appointment) && appointment.status === 'confirmed' && appointment.type !== 'nursing' && !isBloodTestAppointment(appointment.type)"
              color="neutral"
              variant="outline"
              size="md"
              leading-icon="i-lucide-refresh-ccw"
              :loading="processing"
              :loading-auto="false"
              block
              class="justify-center font-medium"
              :on-click="() => openRedispatchModal(appointment, loadAppointment)"
            >
              Redispatcher
            </UButton>
  
            <div
              v-if="nurseOwnerOnlyActionsVisible(appointment) && appointment.type === 'nursing' && appointment.status !== 'completed' && !isAppointmentCanceled(appointment.status)"
              class="min-w-0"
              :class="
                appointment.status === 'confirmed'
                  ? 'grid grid-cols-2 gap-2 md:grid-cols-1 [&>*:only-child]:col-span-2 md:[&>*:only-child]:col-span-1'
                  : 'w-full'
              "
            >
              <UButton
                v-if="appointment.status === 'confirmed'"
                type="button"
                color="neutral"
                variant="outline"
                size="md"
                leading-icon="i-lucide-refresh-ccw"
                :loading="processing"
                :loading-auto="false"
                class="min-w-0 w-full justify-center font-medium [&_span.iconify]:size-4"
                :on-click="() => openRedispatchModal(appointment, loadAppointment)"
              >
                Redispatcher
              </UButton>
              <NurseRdvSharePanel
                :appointment-id="String(appointment.id)"
                :split-row="appointment.status === 'confirmed'"
                @released="() => loadAppointment()"
              />
            </div>
          </div>
        </AppointmentDetailSidebarTerminalShell>
        <PatientShareAppointmentActions :appointment="appointment" />
        <div v-if="appointment && !getAppointmentSidebarTerminalEmpty(appointment.status) && nurseCanManageAppointmentActions(appointment) && nurseOwnerOnlyActionsVisible(appointment) && canCancelAppointment(appointment, { role: user?.role, id: user?.id })" class="border-t border-line pt-3 dark:border-gray-800">
          <UButton
            block
            type="button"
            color="error"
            variant="ghost"
            size="md"
            leading-icon="i-lucide-x-circle"
            :loading="canceling"
            :on-click="() => openCancelModal(appointment, loadAppointment)"
          >
            Annuler le rendez-vous
          </UButton>
        </div>
      </div>
    </template>

    <template #mainExtra="{ appointment, loadAppointment }">
      <NurseCoNursesPanel
        v-if="appointment?.id"
        :appointment="appointment"
        :viewer-id="user?.id"
        @self-removed="navigateTo('/nurse/appointments')"
        @changed="loadAppointment()"
      />
    </template>

    <template #conversationCard="{ appointment, fill }">
      <AppointmentConversationPanel
        v-if="appointment?.id"
        :appointment-id="String(appointment.id)" :fill="fill"
        title="Messages patient"
      />
    </template>
    <template #carePhotosCard="{ appointment, documents, documentsLoading, loadDocuments }">
      <RdvCarePhotosSection
        v-if="appointment && isCarePhotoGalleryContext(appointment)"
        :appointment="appointment as Record<string, unknown>"
        :documents="documents || []"
        :documents-loading="documentsLoading"
        :enable-care-photo-upload="canUploadCarePhotos(appointment, user)"
        :care-photo-uploading="carePhotoUploading"
        @download="downloadDocument"
        @care-photo-upload="uploadCarePhotoFile"
        @care-photo-thread-updated="() => loadDocuments()"
        @load-documents-needed="loadDocuments"
      />
    </template>

    <template #documentsCard="{ appointment, documents, documentsLoading, loadDocuments }">
      <AppointmentDocumentsSection
        :documents="documents || []"
        :loading="documentsLoading"
        empty-description="Aucun document médical n'a été uploadé pour ce rendez-vous."
        :show-upload-area="canUploadDocuments(appointment)"
        :upload-types="uploadDocumentTypes"
        :show-resultats="false"
        :merge-resultats-into-documents-list="appointment?.type === 'blood_test'"
        :can-replace="canUploadDocuments(appointment)"
        :downloading-ids="downloadingDocuments"
        :uploading-types="uploadingTypes"
        :care-photo-appointment-id="appointment?.id ?? null"
        :enable-care-photo-upload="canUploadCarePhotos(appointment, user)"
        :care-photo-uploading="carePhotoUploading"
        :omit-care-photos-in-list="true"
        @download="downloadDocument"
        @upload="(docType, file) => { setAppointmentForUpload(appointment); uploadDocumentFile(file, docType); }"
        @replaced="loadDocuments()"
        @care-photo-upload="uploadCarePhotoFile"
        @care-photo-thread-updated="() => loadDocuments()"
      />
    </template>

  </AppointmentDetailPage>

  <CancelAppointmentModal
    v-model:open="showCancelModal"
    :loading="canceling"
    @confirm="onConfirmCancel"
  />
  <RescheduleAppointmentModal
    v-model="showRescheduleModal"
    :appointment="rescheduleAppointment"
    @done="onRescheduleDone"
  />
  <RedispatchAppointmentModal
    v-model:open="showRedispatchModal"
    :loading="processing"
    :care-lines="redispatchCareLines"
    @confirm="onConfirmRedispatch"
  />
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'nurse',
});

import { computed, nextTick, onMounted, watch } from 'vue';
import { apiFetch } from '~/utils/api';
import { cancelAppointmentWithOptionalPhoto } from '~/utils/appointment-cancellation';
import { MAX_UPLOAD_BYTES } from '~/constants/upload-limits';
import {
  isAllowedMedicalDocumentFile,
  isMedicalDocumentTooLarge,
  medicalDocumentFormatError,
} from '~/utils/medical-document-upload';
import { canUploadMedicalDocumentsForAppointmentStatus } from '~/utils/appointment-documents-upload';
import {
  buildAppointmentDetailUploadTypes,
  getAppointmentDetailDocumentLabel,
} from '~/utils/appointment-detail-document-types';
import {
  canCancelAppointment,
  isPendingIncomingOffer,
  nurseOwnerOnlyActionsVisible,
  staffCanManageOwnPendingBloodTest,
} from '@oneandlab/shared-utils';
import { getAppointmentFromDetailRef } from '~/composables/useAppointmentDetailRef';
import { nurseAppointmentSidebarCardVisible } from '~/utils/appointment-sidebar-terminal';
import { isBloodTestAppointment } from '~/utils/appointment-type-rules';
import { isCarePhotoGalleryContext, canUploadCarePhotos } from '~/utils/care-photo-gallery-context';
import { prescriptionGenerationEnabled } from '~/utils/prescription-access';

const toast = useAppToast();
const { user } = useAuth();
const nurseCanGeneratePrescription = computed(() => prescriptionGenerationEnabled(user.value));
const route = useRoute();

function isAppointmentCanceled(status: unknown) {
  const s = String(status ?? '').toLowerCase();
  return s === 'canceled' || s === 'cancelled';
}
const detailRef = ref<{ loadAppointment: () => Promise<void>; loadDocuments: () => Promise<void>; appointment: { value: any } } | null>(null);

const nurseSidebarActionsCardVisible = computed(() =>
  nurseAppointmentSidebarCardVisible(getAppointmentFromDetailRef(detailRef), user.value?.id),
);

function nurseCanManageAppointmentActions(appointment: unknown) {
  const apt = appointment as {
    status?: string;
    created_by?: string | null;
    assigned_nurse_id?: string | null;
  } | null | undefined;
  const viewerId = String(user.value?.id ?? '');
  if (!apt || !viewerId) return false;
  const related =
    String(apt.created_by ?? '') === viewerId
    || String(apt.assigned_nurse_id ?? '') === viewerId;
  if (related && ['pending', 'confirmed', 'inProgress', 'in_progress'].includes(String(apt.status ?? ''))) return true;
  return staffCanManageOwnPendingBloodTest(appointment as Parameters<typeof staffCanManageOwnPendingBloodTest>[0], user.value?.id);
}

const shareTokenQuery = computed(() => {
  const q = route.query.shareToken ?? route.query.token;
  const v = Array.isArray(q) ? q[0] : q;
  return typeof v === 'string' && v.length > 0 ? v : '';
});

/** Lien WhatsApp : pas d’accès à la fiche détail tant que le RDV n’est pas accepté → liste + modal. */
const shareLinkDetailRedirected = ref(false);
watch(
  () => ({
    apt: getAppointmentFromDetailRef(detailRef),
    tok: shareTokenQuery.value,
    uid: user.value?.id,
  }),
  ({ apt, tok, uid }) => {
    if (!tok || !apt || shareLinkDetailRedirected.value) return;
    if (apt.type !== 'nursing' || apt.status !== 'pending') return;
    const an =
      apt.assigned_nurse_id != null && apt.assigned_nurse_id !== '' ? String(apt.assigned_nurse_id) : '';
    const my = uid != null && uid !== '' ? String(uid) : '';
    if (an && my && an === my) return;
    if (an && my && an !== my) return;
    shareLinkDetailRedirected.value = true;
    navigateTo({
      path: '/nurse/demandes',
      query: {
        shareToken: tok,
        openAppointment: String(apt.id),
      },
      replace: true,
    });
  },
  { deep: true },
);

// Rediriger vers la liste + popup pour les offres zone — pas si lien partage (confrère hors zone)
watch(
  () => getAppointmentFromDetailRef(detailRef),
  (app) => {
    if (shareTokenQuery.value) return;
    if (app && isPendingIncomingOffer(app, user.value?.id)) {
      navigateTo(`/nurse/appointments?openAppointment=${app.id}`);
    }
  },
  { immediate: true },
);

const processing = ref(false);
const currentAppointmentForUpload = ref<any>(null);
const showCancelModal = ref(false);
const showRescheduleModal = ref(false);
const currentAppointmentForCancel = ref<any>(null);
const currentLoadAppointmentForCancel = ref<(() => Promise<void>) | null>(null);
const canceling = ref(false);
const rescheduleAppointment = ref<any>(null);
const showRedispatchModal = ref(false);
const currentAppointmentForRedispatch = ref<any>(null);

function formatRedispatchDateShort(iso: string | null | undefined) {
  if (!iso) return '';
  try {
    return new Date(iso).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' });
  } catch {
    return String(iso);
  }
}

const redispatchCareLines = computed((): { label: string; sub: string }[] => {
  const apt = currentAppointmentForRedispatch.value;
  if (!apt) return [];
  const labelOf = (a: any) => a?.category_name || a?.form_data?.category_name || 'Soin';
  const rows: { label: string; sub: string }[] = [{ label: labelOf(apt), sub: formatRedispatchDateShort(apt.scheduled_at) }];
  const sibs = [...(apt.batch_siblings || [])].sort((a: any, b: any) =>
    String(a.scheduled_at || '').localeCompare(String(b.scheduled_at || '')),
  );
  for (const s of sibs) {
    rows.push({ label: s.category_name || 'Soin', sub: formatRedispatchDateShort(s.scheduled_at) });
  }
  return rows;
});

function setAppointmentForUpload(apt: any) {
  currentAppointmentForUpload.value = apt;
}

function openCancelModal(apt: any, loadAppointment: () => Promise<void>) {
  currentAppointmentForCancel.value = apt;
  currentLoadAppointmentForCancel.value = loadAppointment;
  showCancelModal.value = true;
}

function openRescheduleModal(apt: any) {
  rescheduleAppointment.value = apt ?? null;
  showRescheduleModal.value = true;
}

async function onConfirmCancel(payload: { reason: string; comment: string; photoFile: File | null }) {
  const apt = currentAppointmentForCancel.value;
  const loadAppointment = currentLoadAppointmentForCancel.value;
  const appointmentId = String(apt?.id ?? route.params?.id ?? '');
  if (!appointmentId || typeof loadAppointment !== 'function') return;
  currentAppointmentForCancel.value = null;
  currentLoadAppointmentForCancel.value = null;
  canceling.value = true;
  try {
    const result = await cancelAppointmentWithOptionalPhoto(appointmentId, payload);
    if (result.ok) {
      showCancelModal.value = false;
      await loadAppointment();
      toast.add({ title: 'Rendez-vous annulé', description: "L'annulation a été enregistrée.", color: 'success' });
    } else {
      toast.add({
        title: result.photoUploadFailed ? 'Photo non envoyée' : 'Erreur',
        description: result.error,
        color: 'error',
      });
    }
  } catch (error: any) {
    toast.add({ title: 'Erreur', description: error.message || 'Une erreur est survenue', color: 'error' });
  } finally {
    canceling.value = false;
  }
}

function onRescheduleDone(newAppointmentId?: string) {
  rescheduleAppointment.value = null;
  if (newAppointmentId) {
    navigateTo(`/nurse/appointments/${newAppointmentId}`);
  } else {
    detailRef.value?.loadAppointment();
  }
}
const downloadingDocuments = ref(new Set<string>());
const uploadingTypes = ref(new Set<string>());
const carePhotoUploading = ref(false);
const draggedOver = ref<string | null>(null);
const fileInputs = ref<Record<string, HTMLInputElement>>({});

function setFileInput(docType: string, el: any) {
  if (el) fileInputs.value[docType] = el as HTMLInputElement;
}

const uploadDocumentTypes = buildAppointmentDetailUploadTypes();

function canUploadDocuments(appointment: any) {
  return !!appointment && canUploadMedicalDocumentsForAppointmentStatus(appointment.status);
}

async function uploadCarePhotoFile(file: File) {
  const appointment = getAppointmentFromDetailRef(detailRef);
  if (!appointment?.id) return;
  const allowed = ['image/jpeg', 'image/png', 'image/jpg', 'image/heic', 'image/heif', 'image/webp', 'application/pdf'];
  if (!allowed.includes(file.type)) {
    toast.add({ title: 'Format', description: 'Utilisez une image ou un PDF.', color: 'warning' });
    return;
  }
  if (file.size > MAX_UPLOAD_BYTES) {
    toast.add({ title: 'Fichier trop volumineux', description: 'Le fichier dépasse la limite de 25 Mo.', color: 'error' });
    return;
  }
  carePhotoUploading.value = true;
  try {
    const config = useRuntimeConfig();
    const apiBase = config.public?.apiBase || '';
    const token = typeof localStorage !== 'undefined' ? localStorage.getItem('auth_token') : null;
    const csrf = (typeof window !== 'undefined' && (window as any).__csrfTokenCache) || '';
    const headers: Record<string, string> = {};
    if (token) headers.Authorization = `Bearer ${token}`;
    if (csrf) headers['X-CSRF-Token'] = csrf;
    const formData = new FormData();
    formData.append('file', file);
    const res = await fetch(`${apiBase}/appointments/${appointment.id}/care-photos`, {
      method: 'POST',
      body: formData,
      credentials: 'include',
      headers,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data?.error || 'Upload échoué');
    toast.add({ title: 'Fichier ajouté', color: 'success' });
    await detailRef.value?.loadDocuments();
  } catch (e: any) {
    toast.add({ title: 'Upload', description: e?.message || 'Erreur', color: 'error' });
  } finally {
    carePhotoUploading.value = false;
  }
}

function getDocumentsByType(documents: any[], docType: string) {
  if (!documents) return [];
  return documents.filter((doc: any) => doc.document_type === docType);
}

function getOtherDocuments(documents: any[]) {
  if (!documents) return [];
  const knownTypes = uploadDocumentTypes.map((t) => t.value);
  return documents.filter((doc: any) => !doc.document_type || !knownTypes.includes(doc.document_type));
}

function triggerFileInput(docType: string) {
  fileInputs.value[docType]?.click();
}

function handleDragOver(docType: string) {
  draggedOver.value = docType;
}

function handleDragLeave(docType: string) {
  if (draggedOver.value === docType) draggedOver.value = null;
}

async function handleDrop(event: DragEvent, docType: string) {
  draggedOver.value = null;
  const files = event.dataTransfer?.files;
  if (!files || files.length === 0) return;
  await uploadDocumentFile(files[0], docType);
}

async function handleFileSelectForType(event: Event, docType: string) {
  const target = event.target as HTMLInputElement;
  if (target.files?.length) {
    await uploadDocumentFile(target.files[0], docType);
    target.value = '';
  }
}

async function uploadDocumentFile(file: File, docType: string) {
  const appointment = currentAppointmentForUpload.value ?? getAppointmentFromDetailRef(detailRef);
  if (!appointment) return;
  if (isMedicalDocumentTooLarge(file)) {
    toast.add({ title: 'Fichier trop volumineux', description: 'Le fichier dépasse la limite de 25 Mo autorisée.', color: 'error' });
    return;
  }
  if (!isAllowedMedicalDocumentFile(file, docType)) {
    toast.add({ title: 'Format non accepté', description: medicalDocumentFormatError(docType), color: 'error' });
    return;
  }
  uploadingTypes.value.add(docType);
  try {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('appointment_id', appointment.id);
    formData.append('document_type', docType);
    const response = await apiFetch('/medical-documents', { method: 'POST', body: formData });
    if (response.success) {
      toast.add({ title: 'Document uploadé', description: `${getDocumentTypeLabel(docType)} ajouté avec succès.`, color: 'success' });
      await detailRef.value?.loadDocuments();
    } else {
      toast.add({ title: "Erreur d'upload", description: response.error || "Impossible d'uploader le document", color: 'error' });
    }
  } catch (error: any) {
    toast.add({ title: "Erreur d'upload", description: error.message || "Une erreur est survenue lors de l'upload", color: 'error' });
  } finally {
    uploadingTypes.value.delete(docType);
  }
}

async function downloadDocument(doc: any) {
  downloadingDocuments.value.add(doc.id);
  try {
    const config = useRuntimeConfig();
    const apiBase = config.public.apiBase || '/api';
    const token = typeof localStorage !== 'undefined' ? localStorage.getItem('auth_token') : null;
    const response = await fetch(`${apiBase}/medical-documents/${doc.id}/download`, { method: 'GET', headers: { Authorization: `Bearer ${token}` } });
    if (!response.ok) {
      const errorData = await response.json().catch(() => ({}));
      throw new Error(errorData.error || 'Erreur lors du téléchargement');
    }
    const blob = await response.blob();
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = doc.file_name;
    document.body.appendChild(a);
    a.click();
    window.URL.revokeObjectURL(url);
    document.body.removeChild(a);
    toast.add({ title: 'Téléchargement réussi', description: 'Le document a été téléchargé avec succès.', color: 'success' });
  } catch (error: any) {
    toast.add({ title: 'Erreur', description: error.message || 'Impossible de télécharger le document', color: 'error' });
  } finally {
    downloadingDocuments.value.delete(doc.id);
  }
}

function openRedispatchModal(apt: any, _loadAppointment: () => Promise<void>) {
  if (!apt) return;
  currentAppointmentForRedispatch.value = apt;
  showRedispatchModal.value = true;
}

async function onConfirmRedispatch() {
  const apt = currentAppointmentForRedispatch.value;
  if (!apt) return;
  processing.value = true;
  try {
    const response = await apiFetch(`/appointments/${apt.id}`, {
      method: 'PUT',
      body: { status: 'pending', redispatch: true },
    });
    if (response.success) {
      showRedispatchModal.value = false;
      currentAppointmentForRedispatch.value = null;
      toast.add({
        title: 'Rendez-vous redispatché',
        description:
          'Il est de nouveau proposé aux autres infirmiers. Un récapitulatif (date, patient) est disponible dans vos notifications.',
        color: 'success',
      });
      await navigateTo('/nurse/appointments');
    } else {
      toast.add({ title: 'Erreur', description: response.error || 'Impossible de redispatcher le rendez-vous', color: 'error' });
    }
  } catch (error: any) {
    toast.add({ title: 'Erreur', description: error.message || 'Une erreur est survenue', color: 'error' });
  } finally {
    processing.value = false;
  }
}

function formatDate(date: string) {
  if (!date) return '-';
  try {
    return new Date(date).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  } catch {
    return date;
  }
}

function getFileIcon(mimeType: string) {
  if (mimeType?.startsWith('image/')) return 'i-lucide-image';
  if (mimeType === 'application/pdf') return 'i-lucide-file-text';
  return 'i-lucide-file';
}

function formatFileSize(bytes: number) {
  if (!bytes) return '0 B';
  const k = 1024;
  const sizes = ['B', 'KB', 'MB', 'GB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return Math.round((bytes / Math.pow(k, i)) * 100) / 100 + ' ' + sizes[i];
}

function getDocumentTypeLabel(type: string) {
  const labels: Record<string, string> = {
    carte_vitale: 'Carte Vitale',
    carte_mutuelle: 'Carte Mutuelle',
    attestation_droits_ame: 'Attestation de droits / AME',
    ordonnance: 'Ordonnance',
    resultats: 'Résultats',
    autres_assurances: 'Autre prescription',
    other: 'Autre',
  };
  return labels[type] || 'Document';
}

function getDocumentTypeBadgeColor(type: string): 'error' | 'primary' | 'secondary' | 'success' | 'info' | 'warning' | 'neutral' {
  const colors: Record<string, 'error' | 'primary' | 'secondary' | 'success' | 'info' | 'warning' | 'neutral'> = {
    carte_vitale: 'success', carte_mutuelle: 'info', ordonnance: 'warning', resultats: 'success', autres_assurances: 'secondary', other: 'neutral',
  };
  return colors[type] || 'neutral';
}

function getDocTypeBgClass(color: string) {
  const classes: Record<string, string> = { green: 'bg-green-100 dark:bg-green-900/30', blue: 'bg-blue-100 dark:bg-blue-900/30', orange: 'bg-orange-100 dark:bg-orange-900/30', purple: 'bg-purple-100 dark:bg-purple-900/30', emerald: 'bg-emerald-100 dark:bg-emerald-900/30', gray: 'bg-gray-100 dark:bg-gray-900/30' };
  return classes[color] || 'bg-gray-100 dark:bg-gray-900/30';
}

function getDocTypeIconClass(color: string) {
  const classes: Record<string, string> = { green: 'text-green-600 dark:text-green-400', blue: 'text-blue-600 dark:text-blue-400', orange: 'text-orange-600 dark:text-orange-400', purple: 'text-purple-600 dark:text-purple-400', emerald: 'text-emerald-600 dark:text-emerald-400', gray: 'text-gray-600 dark:text-gray-400' };
  return classes[color] || 'text-gray-600 dark:text-gray-400';
}

function scrollNurseResultsIntoView() {
  const focus = route.query.focus;
  const docQ = route.query.doc;
  const docId = typeof docQ === 'string' ? docQ : Array.isArray(docQ) ? docQ[0] : '';
  if (focus !== 'resultats' && !docId) return;
  nextTick(() => {
    let el: HTMLElement | null = null;
    if (docId) el = document.getElementById(`rdv-doc-${docId}`);
    if (!el) el = document.querySelector('[data-document-type="resultats"]') as HTMLElement | null;
    el?.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });
}

watch(
  () => [route.query.focus, route.query.doc, route.path] as const,
  () => scrollNurseResultsIntoView(),
  { flush: 'post' },
);

onMounted(() => scrollNurseResultsIntoView());
</script>
