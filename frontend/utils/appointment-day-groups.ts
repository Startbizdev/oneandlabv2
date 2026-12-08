/**
 * Listes de rendez-vous groupées par jour de passage (« Aujourd'hui », « Demain », « mar. 22 déc. »),
 * communes à tous les rôles. Une ligne de liste est un RDV seul ou un lot de RDV liés.
 */
import { parseAppointmentDateFrance } from '@oneandlab/shared-utils';
import type { AppointmentListRow } from './appointment-batch';

const PARIS_TZ = 'Europe/Paris';

export interface AppointmentDayGroup {
  key: string;
  label: string;
  rows: AppointmentListRow[];
  count: number;
}

function rowAppointments(row: AppointmentListRow): any[] {
  return row.kind === 'single' ? [row.appointment] : row.appointments;
}

/** Instant du premier passage de la ligne (ms), ou null si aucune date n'est fixée. */
export function rowScheduledMs(row: AppointmentListRow): number | null {
  let best: number | null = null;
  for (const apt of rowAppointments(row)) {
    const raw = apt?.scheduled_at;
    if (!raw) continue;
    const ms = parseAppointmentDateFrance(raw).getTime();
    if (Number.isNaN(ms)) continue;
    if (best === null || ms < best) best = ms;
  }
  return best;
}

/** Jour calendaire à Paris (AAAA-MM-JJ). */
export function parisDayKey(ms: number): string {
  return new Intl.DateTimeFormat('en-CA', { timeZone: PARIS_TZ, year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date(ms));
}

function dayLabel(key: string, now: Date): string {
  const today = parisDayKey(now.getTime());
  const shift = (days: number) => parisDayKey(now.getTime() + days * 86_400_000);
  if (key === today) return 'Aujourd’hui';
  if (key === shift(1)) return 'Demain';
  if (key === shift(-1)) return 'Hier';
  const [y, m, d] = key.split('-').map(Number);
  const label = new Date(Date.UTC(y!, m! - 1, d!, 12)).toLocaleDateString('fr-FR', {
    timeZone: PARIS_TZ,
    weekday: 'long',
    day: 'numeric',
    month: 'long',
  });
  return label.charAt(0).toUpperCase() + label.slice(1);
}

/**
 * Trie par passage (prochain d'abord pour « à venir », plus récent d'abord sinon) puis groupe par jour.
 * Les lignes sans date restent à la fin, dans « Date à définir ».
 */
export function groupRowsByDay(
  rows: AppointmentListRow[],
  direction: 'asc' | 'desc',
  now: Date = new Date(),
): AppointmentDayGroup[] {
  const dated = rows
    .map((row) => ({ row, ms: rowScheduledMs(row) }))
    .sort((a, b) => {
      if (a.ms === null && b.ms === null) return 0;
      if (a.ms === null) return 1;
      if (b.ms === null) return -1;
      return direction === 'asc' ? a.ms - b.ms : b.ms - a.ms;
    });
  const groups: AppointmentDayGroup[] = [];
  for (const { row, ms } of dated) {
    const key = ms === null ? 'none' : parisDayKey(ms);
    let group = groups[groups.length - 1];
    if (!group || group.key !== key) {
      group = { key, label: key === 'none' ? 'Date à définir' : dayLabel(key, now), rows: [], count: 0 };
      groups.push(group);
    }
    group.rows.push(row);
    group.count += rowAppointments(row).length;
  }
  return groups;
}
