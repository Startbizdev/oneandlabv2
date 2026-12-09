/** Règles du formulaire de partage (miroir des contrôles serveur) : ce qui manque avant l'envoi. */
export type ShareFormDraft = {
  kind: 'record' | 'opinion';
  /** Destinataire cherché parmi les inscrits (sinon saisi avec son téléphone). */
  searchMode?: boolean;
  /** Professionnel inscrit choisi dans la recherche : identité et profession viennent de son compte. */
  pickedRecipientId?: string | null;
  recipient: { first_name: string; last_name: string; profession: string; phone: string };
  message: string;
  reason: string;
  reasonDetail: string;
  patientInformed: boolean;
};

export type ShareFormMissing = 'reasonDetail' | 'message' | 'recipient' | 'patientInformed';

/** Ce qui manque, dans l'ordre du formulaire, avec la phrase à afficher. */
export function shareFormMissing(d: ShareFormDraft): { field: ShareFormMissing; label: string }[] {
  const missing: { field: ShareFormMissing; label: string }[] = [];
  if (d.kind === 'opinion') {
    if (d.reason === 'other' && d.reasonDetail.trim() === '') {
      missing.push({ field: 'reasonDetail', label: 'Précisez le motif.' });
    }
    if (d.message.trim().length < 10) {
      missing.push({ field: 'message', label: 'Écrivez votre message (10 caractères au moins).' });
    }
  }
  if (d.searchMode || d.pickedRecipientId) {
    if (!d.pickedRecipientId) {
      missing.push({ field: 'recipient', label: 'Choisissez le destinataire : touchez son nom dans les résultats.' });
    }
  } else {
    const r = d.recipient;
    const absent = [
      r.first_name.trim() === '' ? 'prénom' : '',
      r.last_name.trim() === '' ? 'nom' : '',
      r.profession === '' ? 'profession' : '',
      r.phone.replace(/\D/g, '').length < 10 ? 'téléphone' : '',
    ].filter(Boolean);
    if (absent.length > 0) {
      missing.push({ field: 'recipient', label: `Complétez le destinataire : ${absent.join(', ')}.` });
    }
  }
  if (!d.patientInformed) {
    missing.push({ field: 'patientInformed', label: 'Cochez « J’ai informé le patient ».' });
  }
  return missing;
}

export function shareFormReady(d: ShareFormDraft): boolean {
  return shareFormMissing(d).length === 0;
}

/** Case à cocher : une information orale du patient suffit, la case en garde la trace. */
export function shareFormInformedLabel(kind: 'record' | 'opinion'): string {
  return kind === 'opinion' ? 'J’ai informé le patient de cette demande d’avis' : 'J’ai informé le patient de ce partage';
}

export function shareFormSubmitLabel(kind: 'record' | 'opinion', inApp: boolean): string {
  if (inApp) return 'Envoyer dans Cary';
  return kind === 'opinion' ? 'Créer la demande' : 'Créer le lien de partage';
}
