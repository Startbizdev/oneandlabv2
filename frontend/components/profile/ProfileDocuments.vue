<template>
  <UCard class="overflow-hidden min-w-0" :ui="embedded ? EMBEDDED_CARD_UI : undefined">
    <template v-if="!embedded" #header>
      <CardHeader
        icon="i-lucide-file-text"
        title="Documents médicaux"
        :description="readOnly ? 'Documents de couverture santé du patient, en consultation.' : 'Déposez ou téléchargez vos documents de couverture santé.'"
      />
    </template>

    <LoadingState
      v-if="isLoading"
      message="Chargement des documents..."
      :compact="true"
    />

    <ul v-if="pendingDocuments.length" class="mb-4 space-y-2" aria-label="Documents prêts à envoyer">
      <li v-for="doc in pendingDocuments" :key="doc.type" class="rounded-lg border border-default/50 p-3 text-sm">
        <p class="font-medium">{{ doc.label }}</p>
        <p class="mt-1 break-words text-muted">{{ doc.fileName }}</p>
        <p class="mt-1 text-xs text-muted">À envoyer lors de l’enregistrement</p>
      </li>
    </ul>

    <UAlert
      v-if="!isLoading && loadError"
      color="error"
      title="Documents indisponibles"
      :description="loadError"
      :actions="[{ label: 'Réessayer', onClick: () => emit('retry') }]"
    />

    <AppointmentDocumentsSection
      v-if="!isLoading && !loadError"
      :documents="documentsList"
      :loading="false"
      empty-description="Aucun document de couverture enregistré."
      :flush="!embedded"
      :show-upload-area="!readOnly"
      :upload-types="readOnly ? [] : [...profileUploadTypes]"
      :can-replace="!readOnly"
      :downloading-ids="downloadingIdsSet"
      :uploading-types="uploadingTypesSet"
      @download="onSectionDownload"
      @upload="onSectionUpload"
    />

    <UAlert
      v-if="error"
      color="error"
      variant="soft"
      :title="error"
      class="mt-4"
      :closable="true"
      @close="$emit('update:error', null)"
    />
  </UCard>
</template>

<script setup lang="ts">
import type { PatientDocument, DocumentType } from '~/types/profile'
import AppointmentDocumentsSection from '~/components/dashboard/AppointmentDocumentsSection.vue'
import { EMBEDDED_CARD_UI } from '~/utils/embedded-card'

interface Props {
  documents: Record<string, PatientDocument>
  isLoading: boolean
  uploadingType: string | null
  error: string | null
  loadError?: string | null
  /** Optionnel : id du document médical en cours de téléchargement (pour le spinner) */
  downloadingDocumentId?: string | null
  /** Consultation seule (pharmacie destinataire d'une commande) : ni ajout, ni remplacement. */
  readOnly?: boolean
  /** Dans un onglet de fiche : sans cadre ni titre. */
  embedded?: boolean
}

interface Emits {
  (e: 'upload', type: DocumentType, file: File): void
  (e: 'download', id: string, fileName: string): void
  (e: 'update:error', value: string | null): void
  (e: 'retry'): void
}

const props = withDefaults(defineProps<Props>(), {
  downloadingDocumentId: null,
  readOnly: false,
  embedded: false,
})

const emit = defineEmits<Emits>()

const DOCUMENT_TYPES: DocumentType[] = ['carte_vitale', 'carte_mutuelle', 'attestation_droits_ame', 'autres_assurances']

/** Même grille que le détail RDV lab (sans résultats d'analyses) */
const profileUploadTypes = [
  {
    value: 'carte_vitale',
    label: 'Carte Vitale',
    icon: 'i-lucide-credit-card',
    color: 'green',
    accept: 'image/*,.pdf',
    hint: 'JPG, PNG, PDF • max 5 Mo',
  },
  {
    value: 'carte_mutuelle',
    label: 'Carte Mutuelle',
    icon: 'i-lucide-shield',
    color: 'blue',
    accept: 'image/*,.pdf',
    hint: 'JPG, PNG, PDF • max 5 Mo',
  },
  {
    value: 'attestation_droits_ame',
    label: 'Attestation de droits / AME',
    icon: 'i-lucide-file-badge',
    color: 'teal',
    accept: 'image/*,.pdf',
    hint: 'JPG, PNG, PDF • max 5 Mo',
  },
  {
    value: 'autres_assurances',
    label: 'Autre prescription',
    icon: 'i-lucide-briefcase',
    color: 'purple',
    accept: 'image/*,.pdf',
    hint: 'JPG, PNG, PDF • max 25 Mo',
  },
] as const

const pendingDocuments = computed(() => profileUploadTypes.flatMap(type => {
  const doc = props.documents[type.value]
  return doc?.file_name && !doc.medical_document_id
    ? [{ type: type.value, label: type.label, fileName: doc.file_name }]
    : []
}))

const documentsList = computed(() => {
  const list: Array<{
    id: string
    document_type: string
    file_name: string
    source?: string
  }> = []
  for (const t of DOCUMENT_TYPES) {
    const d = props.documents[t]
    if (d?.medical_document_id) {
      list.push({
        id: d.medical_document_id,
        document_type: d.document_type || t,
        file_name: d.file_name,
        source: 'patient_profile',
      })
    }
  }
  return list
})

const uploadingTypesSet = computed(() => {
  const u = props.uploadingType
  return u ? new Set<string>([u]) : new Set<string>()
})

const downloadingIdsSet = computed(() => {
  const id = props.downloadingDocumentId
  return id ? new Set<string>([id]) : new Set<string>()
})

function onSectionDownload(doc: { id: string; file_name: string }) {
  emit('download', doc.id, doc.file_name)
}

function onSectionUpload(docType: string, file: File) {
  emit('upload', docType as DocumentType, file)
}
</script>
