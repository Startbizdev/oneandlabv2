import type { PatientShareContent, PatientShareSummary } from '@oneandlab/shared-constants';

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
  else if (share.declined_at) parts.push(`refusé le ${shareDate(share.declined_at)}`);
  else if (share.linked_at && share.kind === 'record') parts.push(`dans ses patients depuis le ${shareDate(share.linked_at)}`);
  else if (share.linked_at) parts.push(`reçue dans Cary le ${shareDate(share.linked_at)}`);
  else if (share.state !== 'expired') parts.push(`lien valable jusqu’au ${shareDate(share.expires_at)}`);
  return parts.join(' · ');
}

/** Partage encore en cours (révocable) : lien en attente ou ouvert, ou patient dans la liste du destinataire. */
export function shareIsLive(share: PatientShareSummary): boolean {
  return share.state === 'pending' || share.state === 'opened' || share.state === 'active';
}

/** Fiche web d'un patient pour un soignant. */
export function staffPatientFilePath(patientId: string): string {
  return `/profile?userId=${encodeURIComponent(patientId)}`;
}

/**
 * Fiche partagée active vue par son destinataire infirmier ou médecin : arrivée directe sur la fiche du patient.
 * Null sinon (partageur, demande d'avis, partage clos).
 */
export function sharedPatientFileId(content: PatientShareContent, role: string | undefined): string | null {
  if (role !== 'pro' && role !== 'nurse') return null;
  if (content.is_sharer || content.kind !== 'record' || content.share.state !== 'active') return null;
  return content.patient_dossier_id ?? null;
}

/** État d'une demande d'avis : la réponse se fait dans la discussion entre les deux professionnels. */
export function opinionStatusLine(opinion: { answered_at: string | null; closed_at: string | null }, isSharer: boolean): string {
  if (opinion.closed_at) return `Demande close le ${shareDate(opinion.closed_at)}. La discussion reste lisible.`;
  if (opinion.answered_at) return `Réponse reçue le ${shareDate(opinion.answered_at)}, dans la discussion.`;
  return isSharer ? 'En attente de réponse dans la discussion.' : 'Répondez dans la discussion.';
}
