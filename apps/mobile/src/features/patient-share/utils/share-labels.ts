import type { PatientShareState, PatientShareSummary } from '@oneandlab/shared-constants';
import type { ShareClosedReason } from '../api/patient-share.service';

export const SHARE_STATE_BADGE: Record<PatientShareState, 'warning' | 'success' | 'neutral' | 'error'> = {
  pending: 'warning',
  opened: 'success',
  expired: 'neutral',
  revoked: 'error',
};

export const SHARE_CLOSED_COPY: Record<ShareClosedReason, { title: string; description: string }> = {
  invalid: { title: 'Lien non valide', description: 'Demandez un nouveau lien à la personne qui vous l’a envoyé.' },
  expired: { title: 'Lien expiré', description: 'Demandez un nouveau lien à la personne qui vous l’a envoyé.' },
  revoked: { title: 'Partage révoqué', description: 'Demandez un nouveau lien à la personne qui vous l’a envoyé.' },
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

export function shareRecipientName(share: PatientShareSummary): string {
  const r = share.recipient;
  const name = `${r.first_name} ${r.last_name}`.trim();
  return r.profession_label ? `${name} (${r.profession_label})` : name;
}

export function shareKindLabel(kind: 'record' | 'opinion'): string {
  return kind === 'opinion' ? 'Demande d’avis' : 'Fiche patient';
}

export function shareDateLine(share: PatientShareSummary): string {
  const parts = [`Envoyé le ${shareDate(share.created_at)}`];
  if (share.last_opened_at) parts.push(`consulté le ${shareDate(share.last_opened_at)}`);
  if (share.revoked_at) parts.push(`révoqué le ${shareDate(share.revoked_at)}`);
  else if (share.state !== 'expired') parts.push(`expire le ${shareDate(share.expires_at)}`);
  return parts.join(' · ');
}
