<template>
  <AppPageShell class="space-y-6" header-bleed="patient">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Mes documents"
        description="Vos ordonnances, résultats et comptes rendus."
      >
        <template #actions>
          <UButton color="primary" icon="i-lucide-upload" @click="() => { showUploadModal = true }">
            Ajouter un document
          </UButton>
        </template>
      </AppPageHeader>
    </template>

    <div class="min-w-0">
      <ListSkeleton v-if="loading" label="Chargement des documents" />

      <UAlert v-else-if="loadError" color="error" variant="subtle" :title="loadError">
        <template #actions><UButton color="neutral" variant="outline" @click="fetchDocuments">Réessayer</UButton></template>
      </UAlert>

      <UEmpty
        v-else-if="documents.length === 0"
        icon="i-lucide-file-text"
        title="Aucun document"
        description="Ajoutez une ordonnance ou un compte rendu pour le retrouver ici."
      >
        <template #actions>
          <UButton color="primary" icon="i-lucide-upload" @click="() => { showUploadModal = true }">Ajouter un document</UButton>
        </template>
      </UEmpty>

      <!-- Liste commune : une ligne par document, actions à droite. -->
      <ul v-else class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
        <li v-for="doc in documents" :key="doc.id" class="flex items-center gap-3 px-4 py-3">
          <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-mist dark:bg-gray-800" aria-hidden="true">
            <UIcon name="i-lucide-file-text" class="size-4 text-ink-soft" />
          </span>
          <div class="min-w-0 flex-1">
            <p class="truncate text-[15px] font-semibold text-ink dark:text-white">{{ documentTypeLabel(doc.document_type) }}</p>
            <p class="truncate text-[13px] text-ink-soft">{{ formatDate(doc.created_at) }} · {{ doc.file_name }}</p>
          </div>
          <UButton
            color="neutral"
            variant="ghost"
            icon="i-lucide-download"
            aria-label="Télécharger"
            @click="() => downloadDocument(doc)"
          />
          <UButton
            v-if="doc.can_delete === true || Number(doc.can_delete) === 1"
            color="neutral"
            variant="ghost"
            icon="i-lucide-trash-2"
            aria-label="Supprimer"
            :loading="deletingId === doc.id"
            @click="() => { documentToDelete = doc }"
          />
        </li>
      </ul>

    <!-- Modal upload -->
    <UModal v-model:open="showUploadModal" title="Ajouter un document" description="PDF ou image, 25 Mo maximum." :dismissible="!uploading">
      <template #body>

        <UForm :state="uploadForm" @submit="uploadDocument" class="space-y-4">
          <UFormField label="Type de document" required>
            <USelect v-model="uploadForm.document_type" :items="docTypeOptions" class="w-full" />
          </UFormField>

          <UFormField label="Fichier" required>
            <input
              type="file"
              accept=".pdf,image/jpeg,image/png,image/webp,image/heic,image/heif"
              aria-label="Fichier à ajouter"
              ref="fileInput"
              @change="handleFileSelect"
              class="block w-full min-w-0 max-w-full text-sm text-ink-soft file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-normal file:bg-mist file:text-ink hover:file:bg-line"
            />
            <p v-if="uploadForm.file" class="text-sm text-gray-600 mt-2">
              {{ uploadForm.file.name }} ({{ (uploadForm.file.size / 1024 / 1024).toFixed(2) }} MB)
            </p>
          </UFormField>

          <UFormField label="Description">
            <UTextarea v-model="uploadForm.description" :rows="3" class="w-full" />
          </UFormField>

          <div class="flex flex-wrap justify-end gap-3">
            <UButton variant="ghost" :disabled="uploading" :on-click="() => { showUploadModal = false }">Annuler</UButton>
            <UButton type="submit" :loading="uploading">Envoyer</UButton>
          </div>
        </UForm>
      </template>
    </UModal>
    <UModal :open="!!documentToDelete" title="Supprimer ce document ?" description="Le document sera retiré de votre espace. Cette action est définitive." @update:open="value => { if (!value && !deletingId) documentToDelete = null }" :dismissible="!deletingId">
      <template #body><p class="break-words text-sm text-gray-600 dark:text-gray-400">{{ documentToDelete?.file_name }}</p></template>
      <template #footer>
        <div class="flex w-full flex-wrap justify-end gap-3">
          <UButton color="neutral" variant="outline" :disabled="!!deletingId" @click="($event) => { documentToDelete = null }">Conserver</UButton>
          <UButton color="error" :loading="!!deletingId" @click="deleteDocument(documentToDelete)">Supprimer le document</UButton>
        </div>
      </template>
    </UModal>
    </div>
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'patient',
  middleware: ['auth', 'role'],
  role: 'patient',
});

import { apiFetch } from '~/utils/api';
import { downloadMedicalDocument } from '~/utils/download-medical-document';
useHead({ title: 'Mes documents – Cary' });

const documents = ref<any[]>([]);
const loading = ref(true);
const showUploadModal = ref(false);
const uploading = ref(false);
const loadError = ref<string | null>(null);
const documentToDelete = ref<any | null>(null);
const deletingId = ref<string | null>(null);
const fileInput = ref<HTMLInputElement | null>(null);
const toast = useAppToast();

const uploadForm = reactive({
  document_type: 'ordonnance',
  file: null as File | null,
  description: '',
});

const docTypeOptions = [
  { label: 'Ordonnance', value: 'ordonnance' },
  { label: 'Résultat analyse', value: 'resultats' },
  { label: 'Compte-rendu ou autre document', value: 'other' },
];

/** Libellés pour les types renvoyés par l’API (clés inchangées côté backend). */
function documentTypeLabel(type: string | null | undefined): string {
  const t = String(type || '');
  const map: Record<string, string> = {
    carte_vitale: 'Carte Vitale',
    carte_mutuelle: 'Carte mutuelle',
    attestation_droits_ame: 'Attestation de droits / AME',
    ordonnance: 'Ordonnance',
    autres_assurances: 'Autre prescription',
    resultats: 'Résultats',
    other: 'Autre document',
    prescription: 'Ordonnance',
    lab_result: 'Résultat analyse',
    report: 'Compte-rendu',
  };
  return map[t] || t || '—';
}

onMounted(async () => {
  await fetchDocuments();
});

const fetchDocuments = async () => {
  loading.value = true;
  loadError.value = null;
  try {
    const response = await apiFetch('/medical-documents', {
      method: 'GET',
    });
    if (response.success && response.data) {
      documents.value = response.data;
    } else {
      throw new Error(response.error || 'Chargement impossible');
    }
  } catch (error) {
    loadError.value = 'Impossible de charger vos documents. Réessayez dans quelques instants.';
  } finally {
    loading.value = false;
  }
};

const handleFileSelect = (event: Event) => {
  const target = event.target as HTMLInputElement;
  if (target.files && target.files[0]) {
    const file = target.files[0];
    if (file.size > 25 * 1024 * 1024) {
      uploadForm.file = null;
      target.value = '';
      toast.add({ title: 'Fichier trop volumineux', description: 'Choisissez un fichier de 25 Mo maximum.', color: 'error' });
      return;
    }
    uploadForm.file = file;
  }
};

const uploadDocument = async () => {
  if (!uploadForm.file) {
    toast.add({ title: 'Erreur', description: 'Sélectionnez un fichier', color: 'error' });
    return;
  }

  uploading.value = true;
  try {
    const formData = new FormData();
    formData.append('file', uploadForm.file);
    formData.append('document_type', uploadForm.document_type);
    if (uploadForm.description) {
      formData.append('description', uploadForm.description);
    }

    const result = await apiFetch('/medical-documents', { method: 'POST', body: formData });

    if (result.success) {
      toast.add({ title: 'Document ajouté', color: 'green' });
      showUploadModal.value = false;
      uploadForm.file = null;
      uploadForm.description = '';
      await fetchDocuments();
    } else {
      throw new Error(result.error || 'Erreur upload');
    }
  } catch (error: any) {
    toast.add({ title: 'Erreur', description: error.message, color: 'error' });
  } finally {
    uploading.value = false;
  }
};

const downloadDocument = async (doc: any) => {
  try {
    await downloadMedicalDocument(doc.id, doc.file_name);
  } catch (error: any) {
    toast.add({ title: 'Erreur', description: error.message, color: 'error' });
  }
};

const deleteDocument = async (doc: any) => {
  if (!doc?.id || deletingId.value) return;
  deletingId.value = doc.id;

  try {
    const result = await apiFetch(`/medical-documents/${encodeURIComponent(doc.id)}`, {
      method: 'DELETE',
    });
    if (!result.success) throw new Error(result.error || 'Suppression impossible');
    documentToDelete.value = null;
    toast.add({ title: 'Document supprimé', color: 'green' });
    await fetchDocuments();
  } catch (error: any) {
    toast.add({ title: 'Erreur', description: error.message, color: 'error' });
  } finally {
    deletingId.value = null;
  }
};

const formatDate = (date: string) => {
  return new Date(date).toLocaleDateString('fr-FR', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  });
};
</script>
