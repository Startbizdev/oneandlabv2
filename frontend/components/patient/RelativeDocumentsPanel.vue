<template>
  <section class="space-y-2" aria-labelledby="relative-documents-title">
    <div>
      <h3 id="relative-documents-title" class="text-sm font-semibold text-highlighted">Documents</h3>
      <p class="text-xs text-muted">Documents de ce proche, y compris ceux ajoutés par l'équipe Cary.</p>
    </div>
    <ProfileDocuments
      :documents="documents"
      :is-loading="loading"
      :uploading-type="uploadingType"
      :downloading-document-id="downloadingId"
      :error="error"
      :load-error="loadError"
      @retry="loadDocuments"
      @upload="uploadDocument"
      @download="downloadDocument"
      @update:error="error = $event"
    />
  </section>
</template>

<script setup lang="ts">
import type { DocumentType, PatientDocument } from '~/types/profile';
import { apiFetch } from '~/utils/api';

/** Documents d'un proche vus par son titulaire : liste (dont ceux déposés par l'admin), ajout, téléchargement. */
const props = defineProps<{ relativeId: string }>();

const toast = useAppToast();
const documents = ref<Record<string, PatientDocument>>({});
const loading = ref(false);
const loadError = ref<string | null>(null);
const error = ref<string | null>(null);
const uploadingType = ref<string | null>(null);
const downloadingId = ref<string | null>(null);
let request = 0;

async function loadDocuments() {
  const current = ++request;
  loading.value = true;
  loadError.value = null;
  try {
    const res = await apiFetch(`/patient-documents?relative_id=${encodeURIComponent(props.relativeId)}`, { method: 'GET' });
    if (current !== request) return;
    if (!res.success) throw new Error(res.error || 'Impossible de charger les documents');
    const next: Record<string, PatientDocument> = {};
    for (const doc of Array.isArray(res.data) ? res.data : []) {
      if (doc?.document_type) next[doc.document_type] = doc;
    }
    documents.value = next;
  } catch (err: any) {
    if (current === request) loadError.value = err?.message || 'Erreur lors du chargement des documents';
  } finally {
    if (current === request) loading.value = false;
  }
}

async function uploadDocument(type: DocumentType, file: File) {
  if (uploadingType.value) return;
  uploadingType.value = type;
  error.value = null;
  try {
    const form = new FormData();
    form.append('file', file);
    form.append('document_type', type);
    form.append('relative_id', props.relativeId);
    const res = await apiFetch('/patient-documents/upload', { method: 'POST', body: form });
    if (!res.success) throw new Error(res.error || "Erreur lors de l'enregistrement");
    toast.add({ title: 'Document enregistré', color: 'success' });
    await loadDocuments();
  } catch (err: any) {
    error.value = err?.message || "Impossible d'enregistrer le document";
  } finally {
    uploadingType.value = null;
  }
}

async function downloadDocument(id: string, fileName: string) {
  downloadingId.value = id;
  try {
    const apiBase = useRuntimeConfig().public.apiBase || '/api';
    const token = localStorage.getItem('auth_token');
    const response = await fetch(`${apiBase}/medical-documents/${encodeURIComponent(id)}/download?t=${Date.now()}`, {
      headers: token ? { Authorization: `Bearer ${token}` } : {},
      credentials: 'include',
      cache: 'no-store',
    });
    if (!response.ok) throw new Error('Erreur lors du téléchargement');
    const url = URL.createObjectURL(await response.blob());
    const a = document.createElement('a');
    a.href = url;
    a.download = fileName?.trim() ? fileName : `document-${id}`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  } catch (err: any) {
    toast.add({ title: 'Erreur', description: err?.message || 'Impossible de télécharger le document', color: 'error' });
  } finally {
    downloadingId.value = null;
  }
}

watch(() => props.relativeId, () => void loadDocuments(), { immediate: true });
</script>
