<template>
  <div>
    <div v-if="loading && !rows.length" class="flex justify-center py-10">
      <UIcon name="i-lucide-loader-2" class="size-6 animate-spin text-primary" />
    </div>
    <p v-else-if="!rows.length && compactEmpty" class="px-4 py-3.5 text-sm text-ink-soft md:px-5">
      Aucune ordonnance ni aucun résultat joint aux rendez-vous.
    </p>
    <UEmpty
      v-else-if="!rows.length"
      icon="i-lucide-file-search"
      title="Aucune ordonnance ni aucun résultat"
      description="Les ordonnances et résultats joints aux rendez-vous apparaîtront ici."
      variant="naked"
      class="py-10"
    />
    <ul v-else class="divide-y divide-gray-100 text-sm dark:divide-gray-800" aria-label="Ordonnances et résultats">
      <li v-for="row in rows" :key="row.doc.id" class="flex items-start gap-3 px-4 py-3 md:px-5 md:py-3.5">
        <UIcon :name="row.doc.document_type === 'resultats' ? 'i-lucide-flask-conical' : 'i-lucide-file-text'" class="mt-0.5 size-4 shrink-0 text-ink-soft" />
        <div class="min-w-0 flex-1">
          <p class="font-medium text-ink dark:text-white">
            {{ row.doc.document_type === 'resultats' ? 'Résultats' : 'Ordonnance' }} · {{ row.care }}
          </p>
          <p class="truncate text-[13px] text-ink-soft tabular-nums">
            {{ recordShortDate(row.doc.created_at) }}<template v-if="row.doc.file_name"> · {{ row.doc.file_name }}</template>
          </p>
        </div>
        <UButton
          variant="link"
          color="neutral"
          size="sm"
          class="shrink-0 font-medium"
          :loading="downloading === row.doc.id"
          :aria-label="`Ouvrir ${row.doc.file_name || 'le document'}`"
          @click="open(row.doc)"
        >
          Ouvrir
        </UButton>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { downloadMedicalDocument } from '~/utils/download-medical-document'
import { recordCareLabel, recordDate, recordShortDate, type RecordAppointment, type RecordDocument } from '~/utils/patient-record'

/** Ordonnances et résultats joints aux rendez-vous du dossier, du plus récent au plus ancien. */
const props = defineProps<{
  appointments: RecordAppointment[]
  loading: boolean
  /** Une autre section suit (prescriptions) : état vide sur une ligne. */
  compactEmpty?: boolean
}>()

const toast = useAppToast()
const downloading = ref<string | null>(null)

const rows = computed(() =>
  props.appointments
    .flatMap((apt) => [...(apt.resultats ?? []), ...(apt.ordonnances ?? [])].map((doc) => ({ doc, care: recordCareLabel(apt) })))
    .sort((a, b) => (recordDate(b.doc.created_at)?.getTime() ?? 0) - (recordDate(a.doc.created_at)?.getTime() ?? 0)),
)

async function open(doc: RecordDocument) {
  downloading.value = doc.id
  try {
    await downloadMedicalDocument(doc.id, doc.file_name)
  } catch {
    toast.add({ title: 'Document indisponible', description: 'Le téléchargement a échoué. Réessayez.', color: 'error' })
  } finally {
    downloading.value = null
  }
}
</script>
