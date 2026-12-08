import { describe, expect, it } from 'vitest'
import { normalizeSlotLabelFr } from '../../utils/appointment-datetime-fr'

describe('créneau court des cartes RDV', () => {
  it('met toutes les variantes au même format', () => {
    expect(normalizeSlotLabelFr('Créneau 12:30 – 13:30')).toBe('12:30–13:30')
    expect(normalizeSlotLabelFr('19h00 - 20h00')).toBe('19:00–20:00')
    expect(normalizeSlotLabelFr('8h à 10h')).toBe('08:00–10:00')
    expect(normalizeSlotLabelFr('11h00 — 13h00')).toBe('11:00–13:00')
    expect(normalizeSlotLabelFr('17h30')).toBe('17:30')
    expect(normalizeSlotLabelFr('09:05')).toBe('09:05')
  })

  it('laisse intacts les libellés en toutes lettres', () => {
    expect(normalizeSlotLabelFr('Toute la journée')).toBe('Toute la journée')
    expect(normalizeSlotLabelFr('')).toBe('')
  })
})
