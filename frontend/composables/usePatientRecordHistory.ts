import { apiFetch } from '~/utils/api'
import type { RecordAppointment } from '~/utils/patient-record'

/**
 * Rendez-vous d'un dossier (GET /patient-history), chargés une fois pour les onglets
 * « Rendez-vous » et « Ordonnances et résultats » de la fiche.
 */
export function usePatientRecordHistory(patientId: Ref<string>, relativeId: Ref<string | null>, enabled: Ref<boolean>) {
  const appointments = ref<RecordAppointment[]>([])
  const total = ref(0)
  const loading = ref(false)
  const error = ref<string | null>(null)
  let request = 0

  async function load() {
    if (!enabled.value || !patientId.value) return
    const current = ++request
    loading.value = true
    error.value = null
    try {
      const query = new URLSearchParams({ patient_id: patientId.value, page: '1', limit: '100' })
      if (relativeId.value) query.set('relative_id', relativeId.value)
      const res = await apiFetch<{ success: boolean; data?: RecordAppointment[]; pagination?: { total?: number }; error?: string }>(
        `/patient-history?${query.toString()}`,
      )
      if (current !== request) return
      if (!res.success) throw new Error(res.error || 'Historique indisponible')
      appointments.value = Array.isArray(res.data) ? res.data : []
      total.value = res.pagination?.total ?? appointments.value.length
    } catch {
      if (current !== request) return
      appointments.value = []
      error.value = 'Les rendez-vous n’ont pas pu être chargés.'
    } finally {
      if (current === request) loading.value = false
    }
  }

  const documentsCount = computed(() =>
    appointments.value.reduce((n, a) => n + (a.resultats?.length ?? 0) + (a.ordonnances?.length ?? 0), 0),
  )

  watch([patientId, relativeId, enabled], () => { void load() }, { immediate: true })

  return { appointments, total, loading, error, documentsCount, reload: load }
}
