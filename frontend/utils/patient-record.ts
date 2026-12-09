/** Mise en forme des rendez-vous et documents d'une fiche patient (onglets Rendez-vous, Ordonnances et résultats). */

export interface RecordDocument {
  id: string
  file_name?: string
  file_size?: number
  document_type: 'resultats' | 'ordonnance'
  created_at?: string
}

export interface RecordAppointment {
  id: string
  type?: string
  status?: string
  scheduled_at?: string | null
  created_at?: string | null
  category_name?: string | null
  form_data?: { availability?: unknown } | null
  assigned_lab_display_name?: string | null
  assigned_nurse_display_name?: string | null
  assigned_to_display_name?: string | null
  resultats?: RecordDocument[]
  ordonnances?: RecordDocument[]
}

/** Onglet de fiche ; `more` le range dans le menu « Plus ». */
export interface RecordTab {
  id: string
  label: string
  count?: number | null
  more?: boolean
}

export type BadgeColor = 'primary' | 'success' | 'warning' | 'error' | 'neutral' | 'info'

/** Date MySQL (heure de Paris) ou ISO → Date. */
export function recordDate(value?: string | null): Date | null {
  if (!value) return null
  const d = new Date(value.includes('T') ? value : value.replace(' ', 'T'))
  return Number.isNaN(d.getTime()) ? null : d
}

export function recordDayLabel(value?: string | null): string {
  const d = recordDate(value)
  if (!d) return 'Date à fixer'
  const label = d.toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })
  return label.charAt(0).toUpperCase() + label.slice(1)
}

export function recordShortDate(value?: string | null): string {
  const d = recordDate(value)
  return d ? d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : ''
}

/** Créneau : « 08:00 – 10:00 », « Toute la journée » ou l'heure du rendez-vous. */
export function recordSlotLabel(apt: RecordAppointment): string {
  const raw = apt.form_data?.availability
  if (raw != null) {
    try {
      const avail = typeof raw === 'string' ? JSON.parse(raw) : raw
      if (avail?.type === 'all_day') return 'Toute la journée'
      if (avail?.type === 'custom' && Array.isArray(avail.range) && avail.range.length >= 2) {
        const start = Math.floor(Number(avail.range[0]))
        const end = Math.floor(Number(avail.range[1]))
        if (!Number.isNaN(start) && !Number.isNaN(end)) {
          return `${String(start).padStart(2, '0')}:00 – ${String(end).padStart(2, '0')}:00`
        }
      }
    } catch {
      // créneau illisible : on retombe sur l'heure
    }
  }
  const d = recordDate(apt.scheduled_at)
  return d ? d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) : ''
}

export function recordCareLabel(apt: RecordAppointment): string {
  if (apt.category_name) return apt.category_name
  if (apt.type === 'blood_test') return 'Prise de sang'
  if (apt.type === 'nursing' || apt.type === 'nurse') return 'Soin infirmier'
  return 'Rendez-vous'
}

export function recordCareContext(apt: RecordAppointment): string {
  return apt.type === 'blood_test' ? 'Prélèvement à domicile' : 'À domicile'
}

/** Intervenant : infirmier, préleveur ou laboratoire ; null si personne n'est encore attribué. */
export function recordAssignee(apt: RecordAppointment): string | null {
  return apt.assigned_nurse_display_name || apt.assigned_to_display_name || apt.assigned_lab_display_name || null
}

const STATUS: Record<string, { label: string; color: BadgeColor }> = {
  pending: { label: 'En attente', color: 'warning' },
  planned: { label: 'Planifié', color: 'success' },
  confirmed: { label: 'Confirmé', color: 'success' },
  inProgress: { label: 'En cours', color: 'info' },
  completed: { label: 'Terminé', color: 'neutral' },
  canceled: { label: 'Annulé', color: 'neutral' },
  cancelled: { label: 'Annulé', color: 'neutral' },
}

export function recordStatus(status?: string): { label: string; color: BadgeColor } {
  return STATUS[status ?? ''] ?? { label: 'À traiter', color: 'neutral' }
}

/** À venir : date future ou rendez-vous pas encore terminé ni annulé sans date. */
export function recordIsUpcoming(apt: RecordAppointment, now = new Date()): boolean {
  if (apt.status === 'completed' || apt.status === 'canceled' || apt.status === 'cancelled') return false
  const d = recordDate(apt.scheduled_at)
  return d ? d.getTime() >= now.getTime() - 12 * 3600 * 1000 : true
}
