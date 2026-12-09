import { describe, expect, it } from 'vitest'
import {
  recordAssignee,
  recordCareLabel,
  recordDate,
  recordIsUpcoming,
  recordSlotLabel,
  recordStatus,
} from '../../utils/patient-record'

describe('fiche patient : mise en forme des rendez-vous', () => {
  it('lit les dates MySQL et ISO, refuse les dates invalides', () => {
    expect(recordDate('2026-12-08 17:00:00')?.getHours()).toBe(17)
    expect(recordDate('2026-12-08T09:30:00')?.getMinutes()).toBe(30)
    expect(recordDate('pas une date')).toBeNull()
    expect(recordDate(null)).toBeNull()
  })

  it('affiche le créneau demandé, sinon l’heure du rendez-vous', () => {
    expect(recordSlotLabel({ id: '1', form_data: { availability: { type: 'custom', range: [8, 12] } } })).toBe('08:00 – 12:00')
    expect(recordSlotLabel({ id: '2', form_data: { availability: '{"type":"all_day"}' } })).toBe('Toute la journée')
    expect(recordSlotLabel({ id: '3', form_data: { availability: '{illisible' }, scheduled_at: '2026-12-08 17:00:00' })).toBe('17:00')
    expect(recordSlotLabel({ id: '4' })).toBe('')
  })

  it('nomme l’acte et l’intervenant', () => {
    expect(recordCareLabel({ id: '1', category_name: 'Pansement' })).toBe('Pansement')
    expect(recordCareLabel({ id: '2', type: 'blood_test' })).toBe('Prise de sang')
    expect(recordAssignee({ id: '1', assigned_nurse_display_name: 'Nina I.' })).toBe('Nina I.')
    expect(recordAssignee({ id: '2' })).toBeNull()
  })

  it('traduit les statuts, avec un repli neutre', () => {
    expect(recordStatus('confirmed')).toEqual({ label: 'Confirmé', color: 'success' })
    expect(recordStatus('inconnu').label).toBe('À traiter')
  })

  it('classe « À venir » ou « Passés »', () => {
    const now = new Date('2026-12-08T12:00:00')
    expect(recordIsUpcoming({ id: '1', status: 'confirmed', scheduled_at: '2026-12-10 08:00:00' }, now)).toBe(true)
    expect(recordIsUpcoming({ id: '2', status: 'confirmed', scheduled_at: '2026-12-01 08:00:00' }, now)).toBe(false)
    expect(recordIsUpcoming({ id: '3', status: 'completed', scheduled_at: '2026-12-10 08:00:00' }, now)).toBe(false)
    expect(recordIsUpcoming({ id: '4', status: 'pending', scheduled_at: null }, now)).toBe(true)
  })
})
