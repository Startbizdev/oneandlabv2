/** Règles du formulaire de partage (miroir des contrôles serveur, pour activer le bouton d'envoi). */
export type ShareFormDraft = {
  kind: 'record' | 'opinion';
  /** Professionnel inscrit choisi dans la recherche : identité et profession viennent de son compte. */
  pickedRecipientId?: string | null;
  recipient: { first_name: string; last_name: string; profession: string; phone: string };
  message: string;
  reason: string;
  reasonDetail: string;
  patientInformed: boolean;
};

export function shareFormReady(d: ShareFormDraft): boolean {
  const r = d.recipient;
  const recipientOk =
    Boolean(d.pickedRecipientId) ||
    (r.first_name.trim() !== '' &&
    r.last_name.trim() !== '' &&
    r.profession !== '' &&
    r.phone.replace(/\D/g, '').length >= 10);
  if (!d.patientInformed || !recipientOk) return false;
  if (d.kind === 'record') return true;
  return d.message.trim().length >= 10 && (d.reason !== 'other' || d.reasonDetail.trim() !== '');
}

export function shareFormSubmitLabel(kind: 'record' | 'opinion', inApp: boolean): string {
  if (inApp) return 'Envoyer dans Cary';
  return kind === 'opinion' ? 'Créer la demande' : 'Créer le lien de partage';
}
