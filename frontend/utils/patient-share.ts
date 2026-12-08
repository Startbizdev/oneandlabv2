import type { PatientShareSummary } from '@oneandlab/shared-constants';

const DATE_FMT: Intl.DateTimeFormatOptions = { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' };

/** Date MySQL « YYYY-MM-DD HH:MM:SS » (heure de Paris) → texte court. */
export function shareDate(value: string | null | undefined): string {
  if (!value) return '';
  const d = new Date(value.replace(' ', 'T'));
  return Number.isNaN(d.getTime()) ? '' : d.toLocaleString('fr-FR', DATE_FMT);
}

export function recipientName(share: PatientShareSummary): string {
  const r = share.recipient;
  const name = `${r.first_name} ${r.last_name}`.trim();
  return r.profession_label ? `${name} (${r.profession_label})` : name;
}

export function shareChannelLabel(share: PatientShareSummary): string {
  return share.channel === 'in_app' ? 'dans Cary' : 'WhatsApp';
}

export function shareDateLine(share: PatientShareSummary): string {
  const parts = [`Envoyé le ${shareDate(share.created_at)}`];
  if (share.last_opened_at) parts.push(`consulté le ${shareDate(share.last_opened_at)}`);
  if (share.revoked_at) parts.push(`révoqué le ${shareDate(share.revoked_at)}`);
  else if (share.state !== 'expired') parts.push(`expire le ${shareDate(share.expires_at)}`);
  return parts.join(' · ');
}
