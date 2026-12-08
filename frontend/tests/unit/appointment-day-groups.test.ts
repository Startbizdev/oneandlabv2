import { describe, expect, it } from 'vitest'
import { groupRowsByDay } from '../../utils/appointment-day-groups'

const one = (id: string, scheduled_at: string | null) => ({ kind: 'single', appointment: { id, scheduled_at } }) as any

describe('liste RDV groupée par jour', () => {
  const now = new Date('2026-12-08T10:00:00+01:00')

  it('met le prochain passage en premier et nomme les jours proches', () => {
    const groups = groupRowsByDay([
      one('c', '2026-12-22 19:00:00'),
      one('a', '2026-12-08 17:00:00'),
      one('b', '2026-12-09 08:00:00'),
      one('a2', '2026-12-08 08:00:00'),
    ], 'asc', now)
    expect(groups.map((g) => g.label)).toEqual(['Aujourd’hui', 'Demain', 'Mardi 22 décembre'])
    expect(groups[0]!.rows.map((r: any) => r.appointment.id)).toEqual(['a2', 'a'])
    expect(groups[0]!.count).toBe(2)
  })

  it('ordre inverse pour les passés, sans date à la fin', () => {
    const groups = groupRowsByDay([one('x', null), one('old', '2026-12-01 08:00:00'), one('y', '2026-12-07 09:00:00')], 'desc', now)
    expect(groups.map((g) => g.label)).toEqual(['Hier', 'Mardi 1 décembre', 'Date à définir'])
  })

  it('compte chaque RDV d’un lot', () => {
    const batch = { kind: 'batch', key: 'k', appointments: [{ id: '1', scheduled_at: '2026-12-08 09:00:00' }, { id: '2', scheduled_at: '2026-12-08 10:00:00' }] } as any
    expect(groupRowsByDay([batch], 'asc', now)[0]!.count).toBe(2)
  })
})
