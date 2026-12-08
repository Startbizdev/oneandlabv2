import { describe, expect, it } from 'vitest';
import { resolvePostLoginPath } from '~/utils/postLoginRedirect';
import { resolvePostLoginPathWithOnboarding } from '~/utils/onboarding-redirect';
import { isPatientShareDestination, shareInvitationFromReturnTo, shareReturnQuery } from '~/utils/share-invitation';

const TOKEN = 'R1wHVwDudZMcIdvRihnmD9TSzBhInj39Vyy5Ep-_DFA';
const SHARE_ID = '3f2b8c1e-9a4d-4e6f-8b7a-1c2d3e4f5a6b';

describe('arrivée directe sur un partage après connexion ou inscription', () => {
  it('reconnaît le lien personnel et en extrait le jeton', () => {
    expect(shareInvitationFromReturnTo(`/p/fiche/${TOKEN}`)).toEqual({ returnTo: `/p/fiche/${TOKEN}`, token: TOKEN, kind: 'record' });
    expect(shareInvitationFromReturnTo(`/p/avis/${TOKEN}`)?.kind).toBe('opinion');
    expect(shareInvitationFromReturnTo(`/p/rdv/${TOKEN}`)).toBeNull();
    expect(shareInvitationFromReturnTo('https://evil.example/p/fiche/' + TOKEN)).toBeNull();
    expect(shareReturnQuery('/nurse/appointments')).toEqual({});
  });

  it('ouvre la fiche ou la demande pour un professionnel de santé, jamais pour un patient', () => {
    for (const role of ['nurse', 'pro', 'preleveur']) {
      expect(resolvePostLoginPath(`/p/fiche/${TOKEN}`, role)).toBe(`/p/fiche/${TOKEN}`);
      expect(resolvePostLoginPath(`/p/avis/${TOKEN}`, role)).toBe(`/p/avis/${TOKEN}`);
    }
    expect(resolvePostLoginPath(`/p/fiche/${TOKEN}`, 'patient')).toBe('/patient');
    expect(resolvePostLoginPath(`/p/fiche/${TOKEN}`, 'lab')).toBe('/lab');
  });

  it('passe avant le tutoriel de démarrage d’un nouveau compte', () => {
    expect(resolvePostLoginPathWithOnboarding(`/p/fiche/${TOKEN}`, 'pro')).toBe(`/p/fiche/${TOKEN}`);
    expect(resolvePostLoginPathWithOnboarding(`/partages/${SHARE_ID}`, 'nurse')).toBe(`/partages/${SHARE_ID}`);
    expect(resolvePostLoginPathWithOnboarding('/nurse/appointments', 'nurse')).toBe('/nurse/onboarding');
  });

  it('garde les pages de partage lors d’une redirection vers la connexion', () => {
    expect(isPatientShareDestination(`/partages/${SHARE_ID}`)).toBe(true);
    expect(isPatientShareDestination(`/p/avis/${TOKEN}`)).toBe(true);
    expect(isPatientShareDestination('/partages')).toBe(false);
  });
});
