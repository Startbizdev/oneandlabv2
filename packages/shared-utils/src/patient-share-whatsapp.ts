/**
 * « Prévenir aussi par WhatsApp » après un envoi dans Cary.
 *
 * Le soignant choisit lui-même le contact dans WhatsApp (lien wa.me sans numéro) : aucun numéro
 * de professionnel n'est exposé. Le message ne contient qu'un lien vers le partage, visible après
 * connexion : ni nom du patient, ni donnée médicale.
 */
export type PatientShareWhatsappKind = 'record' | 'opinion';

export function inAppShareWhatsappText(kind: PatientShareWhatsappKind, webBase: string, shareId: string): string {
  const url = `${webBase.replace(/\/+$/, '')}/partages/${encodeURIComponent(shareId)}`;
  const what =
    kind === 'opinion' ? 'je vous ai envoyé une demande d’avis sur Cary' : 'je vous ai partagé la fiche d’un patient sur Cary';

  return `Bonjour, ${what}. Elle est visible après connexion :\n${url}`;
}

export function inAppShareWhatsappUrl(kind: PatientShareWhatsappKind, webBase: string, shareId: string): string {
  return `https://wa.me/?text=${encodeURIComponent(inAppShareWhatsappText(kind, webBase, shareId))}`;
}
