import type { OpinionHistoryItem, OpinionHistoryStatus, OpinionRequestView, PatientShareState, PatientShareSummary } from '@oneandlab/shared-constants';
import type { ShareClosedReason } from '../api/patient-share.service';

export const SHARE_STATE_BADGE: Record<PatientShareState, 'warning' | 'success' | 'neutral' | 'error'> = {
  pending: 'warning',
  opened: 'success',
  active: 'success',
  expired: 'neutral',
  revoked: 'error',
  declined: 'error',
};

export const SHARE_CLOSED_COPY: Record<ShareClosedReason, { title: string; description: string }> = {
  invalid: { title: 'Lien non valide', description: 'Demandez un nouveau lien à la personne qui vous l’a envoyé.' },
  expired: { title: 'Lien expiré', description: 'Demandez un nouveau lien à la personne qui vous l’a envoyé.' },
  revoked: { title: 'Partage révoqué', description: 'Demandez un nouveau lien à la personne qui vous l’a envoyé.' },
  declined: { title: 'Partage refusé', description: 'Vous avez refusé ce partage. Le patient n’est plus dans votre liste.' },
  other: {
    title: 'Lien réservé à un autre professionnel',
    description: 'Il a déjà été ouvert avec un autre compte. Demandez un nouveau lien.',
  },
  patient: { title: 'Réservé aux professionnels', description: 'Connectez-vous avec votre compte professionnel.' },
};

/** Date MySQL « YYYY-MM-DD HH:MM:SS » → « 8 déc. 14:05 ». */
export function shareDate(value: string | null | undefined): string {
  if (!value) return '';
  const d = new Date(value.replace(' ', 'T'));
  if (Number.isNaN(d.getTime())) return '';
  return d.toLocaleString('fr-FR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
}

/** Nom du destinataire, pour les phrases (« Paul Martin a reçu une notification »). */
export function shareRecipientName(share: PatientShareSummary): string {
  const r = share.recipient;
  return `${r.first_name} ${r.last_name}`.trim();
}

/** Nom et métier du destinataire, pour une ligne de liste (« Paul Martin · Médecin généraliste »). */
export function shareRecipientLine(share: PatientShareSummary): string {
  const name = shareRecipientName(share);
  return share.recipient.profession_label ? `${name} · ${share.recipient.profession_label}` : name;
}

/** Jour seul (« 8 déc. ») : listes, où l'heure surcharge la ligne. */
export function shareDay(value: string | null | undefined): string {
  if (!value) return '';
  const d = new Date(value.replace(' ', 'T'));
  if (Number.isNaN(d.getTime())) return '';
  return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
}

/** Couleur de l'état d'une demande d'avis : orange en attente, vert une fois l'avis donné. */
export const OPINION_BADGE: Record<OpinionHistoryStatus, 'warning' | 'success' | 'neutral'> = {
  waiting: 'warning',
  answered: 'success',
  closed: 'neutral',
  revoked: 'neutral',
  declined: 'neutral',
  expired: 'neutral',
};

/** État d'une demande d'avis tel que le comprend un soignant (et non l'état technique du partage). */
export function opinionStatus(opinion: Pick<OpinionRequestView, 'answered_at' | 'closed_at'>, state: PatientShareState): OpinionHistoryStatus {
  if (opinion.closed_at) return 'closed';
  if (opinion.answered_at) return 'answered';
  if (state === 'revoked' || state === 'declined' || state === 'expired') return state;
  return 'waiting';
}

/** Minuscules sans accents, comme la recherche des patients côté serveur. */
function plain(value: string): string {
  return value.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

/** Patient d'une demande reçue : « Prénom Nom », ou « Patient » si l'identité manque. */
export function opinionPatientName(o: Pick<OpinionHistoryItem, 'patient'>): string {
  return [o.patient?.first_name, o.patient?.last_name].filter(Boolean).join(' ').trim() || 'Patient';
}

/**
 * Demandes d'avis reçues à montrer en tête de la liste des patients : sans recherche, celles encore
 * ouvertes (en attente ou avis donné) ; avec recherche, toutes celles dont le patient, l'expéditeur ou le
 * motif correspond.
 */
export function receivedOpinionsToShow(list: OpinionHistoryItem[], query: string): OpinionHistoryItem[] {
  const q = plain(query);
  if (!q) return list.filter((o) => o.status === 'waiting' || o.status === 'answered');
  return list.filter((o) => plain([opinionPatientName(o), o.counterpart, o.reason_label].join(' ')).includes(q));
}

/** « Pierre M., professionnel de santé » → « Pierre M. ». */
export function personShortName(label: string): string {
  return label.split(',')[0]?.trim() || label;
}

/** Jour et heure lisibles : « 9 déc. à 07:50 ». */
export function shareDayTime(value: string | null | undefined): string {
  if (!value) return '';
  const d = new Date(value.replace(' ', 'T'));
  if (Number.isNaN(d.getTime())) return '';
  const day = d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
  const time = d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
  return `${day} à ${time}`;
}

export function shareKindLabel(kind: 'record' | 'opinion'): string {
  return kind === 'opinion' ? 'Demande d’avis' : 'Fiche patient';
}

export function shareDateLine(share: PatientShareSummary, opts: { short?: boolean } = {}): string {
  const at = opts.short ? shareDay : shareDate;
  const parts = [`Envoyé le ${at(share.created_at)}`];
  if (share.last_opened_at) parts.push(`consulté le ${at(share.last_opened_at)}`);
  if (share.revoked_at) parts.push(`révoqué le ${at(share.revoked_at)}`);
  else if (share.declined_at) parts.push(`refusé le ${at(share.declined_at)}`);
  // Envoi dans Cary : la réception a lieu à l'envoi, inutile de répéter la même date.
  else if (share.linked_at && shareDate(share.linked_at) === shareDate(share.created_at)) {
    /* rien à ajouter */
  } else if (share.linked_at && share.kind === 'record') parts.push(`dans ses patients depuis le ${at(share.linked_at)}`);
  else if (share.linked_at) parts.push(`reçue dans Cary le ${at(share.linked_at)}`);
  else if (share.state !== 'expired') parts.push(opts.short ? `expire le ${at(share.expires_at)}` : `lien valable jusqu’au ${at(share.expires_at)}`);
  return parts.join(' · ');
}
