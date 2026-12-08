/** Lien personnel de partage (/p/fiche/<jeton> ou /p/avis/<jeton>) gardé pendant la connexion ou l'inscription. */
export type ShareInvitation = { returnTo: string; token: string; kind: 'record' | 'opinion' };

const SHARE_PATH = /^\/p\/(fiche|avis)\/([A-Za-z0-9_-]{40,64})$/;

export function isPatientShareLinkPath(pathname: string): boolean {
  return SHARE_PATH.test(pathname);
}

/** Partage reçu ouvert depuis l'appli, un e-mail ou une notification (/partages/<id>). */
const SHARE_PAGE_PATH = /^\/partages\/[0-9a-f-]{36}$/;

/** Pages de partage à rouvrir après connexion (et avant le tutoriel de démarrage). */
export function isPatientShareDestination(pathname: string): boolean {
  return SHARE_PATH.test(pathname) || SHARE_PAGE_PATH.test(pathname);
}

export function shareInvitationFromReturnTo(raw: unknown): ShareInvitation | null {
  if (typeof raw !== 'string') return null;
  const match = SHARE_PATH.exec(raw.trim());
  if (!match) return null;
  return { returnTo: match[0], token: match[2], kind: match[1] === 'avis' ? 'opinion' : 'record' };
}

/** Query à reporter sur les liens connexion / inscription / confirmation. */
export function shareReturnQuery(raw: unknown): { returnTo: string } | Record<string, never> {
  const invitation = shareInvitationFromReturnTo(raw);
  return invitation ? { returnTo: invitation.returnTo } : {};
}
