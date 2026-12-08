import type { PatientShareSummary } from '@oneandlab/shared-constants';
import { ApiRequestError } from '@/lib/errors/api-request-error';
import { shareClosedReason } from '../api/patient-share.service';
import { shareDateLine, shareRecipientName } from '../utils/share-labels';
import { shareFormReady, shareFormSubmitLabel } from '../utils/share-form';
import { patientShareLinkHref, pendingPatientShareToken } from '@/features/navigation/store/pending-deep-link-store';

jest.mock('@/api/client', () => ({ api: {} }));

const share: PatientShareSummary = {
  id: 's1',
  kind: 'record',
  channel: 'whatsapp',
  state: 'pending',
  appointment_id: 'a1',
  opinion_request_id: null,
  recipient: { first_name: 'Paul', last_name: 'Martin', profession: 'medecin', profession_label: 'Médecin généraliste', registered: false },
  created_at: '2026-12-08 10:00:00',
  expires_at: '2026-12-15 10:00:00',
  revoked_at: null,
  first_opened_at: null,
  last_opened_at: null,
};

describe('partage patient', () => {
  it('traduit les refus du serveur en motif affichable', () => {
    expect(shareClosedReason(new ApiRequestError('x', 410, 'SHARE_EXPIRED'))).toBe('expired');
    expect(shareClosedReason(new ApiRequestError('x', 410, 'SHARE_REVOKED'))).toBe('revoked');
    expect(shareClosedReason(new ApiRequestError('x', 403, 'SHARE_OTHER_RECIPIENT'))).toBe('other');
    expect(shareClosedReason(new ApiRequestError('x', 403, 'FORBIDDEN'))).toBe('patient');
    expect(shareClosedReason(new ApiRequestError('x', 404, 'SHARE_INVALID'))).toBe('invalid');
    expect(shareClosedReason(new Error('réseau'))).toBeNull();
  });

  it('affiche le destinataire et l’échéance du lien', () => {
    expect(shareRecipientName(share)).toBe('Paul Martin (Médecin généraliste)');
    expect(shareDateLine(share)).toMatch(/^Envoyé le .* · expire le /);
    expect(shareDateLine({ ...share, state: 'revoked', revoked_at: '2026-12-09 10:00:00' })).toMatch(/révoqué le/);
  });

  it('rejoue le bon lien après connexion', () => {
    expect(patientShareLinkHref('record', 'abc')).toBe('/p/fiche/abc');
    expect(patientShareLinkHref('opinion', 'a-b_c')).toBe('/p/avis/a-b_c');
  });
});

describe('formulaire de demande d’avis', () => {
  const base = {
    kind: 'opinion' as const,
    recipient: { first_name: 'Paul', last_name: 'Martin', profession: 'medecin', phone: '06 12 34 56 78' },
    message: 'Plaie qui ne cicatrise pas',
    reason: 'wound',
    reasonDetail: '',
    patientInformed: true,
  };

  it('exige que le patient soit informé', () => {
    expect(shareFormReady(base)).toBe(true);
    expect(shareFormReady({ ...base, patientInformed: false })).toBe(false);
  });

  it('exige un destinataire complet avec un numéro à 10 chiffres', () => {
    expect(shareFormReady({ ...base, recipient: { ...base.recipient, phone: '06 12' } })).toBe(false);
    expect(shareFormReady({ ...base, recipient: { ...base.recipient, profession: '' } })).toBe(false);
  });

  it('exige un message de 10 caractères et une précision pour « Autre »', () => {
    expect(shareFormReady({ ...base, message: 'court' })).toBe(false);
    expect(shareFormReady({ ...base, reason: 'other' })).toBe(false);
    expect(shareFormReady({ ...base, reason: 'other', reasonDetail: 'Escarre' })).toBe(true);
    expect(shareFormReady({ ...base, kind: 'record', message: '' })).toBe(true);
  });

  it('nomme le bouton selon le canal', () => {
    expect(shareFormSubmitLabel('opinion', true)).toBe('Envoyer dans Cary');
    expect(shareFormSubmitLabel('opinion', false)).toBe('Créer la demande');
    expect(shareFormSubmitLabel('record', false)).toBe('Créer le lien de partage');
  });
});

describe('inscription lancée depuis un lien de partage', () => {
  const token = 'R1wHVwDudZMcIdvRihnmD9TSzBhInj39Vyy5Ep-_DFA';

  it('retrouve le jeton du lien mémorisé, et seulement pour une fiche ou une demande d’avis', () => {
    expect(pendingPatientShareToken(patientShareLinkHref('record', token))).toBe(token);
    expect(pendingPatientShareToken(patientShareLinkHref('opinion', token))).toBe(token);
    expect(pendingPatientShareToken(`/p/rdv/${token}`)).toBeNull();
    expect(pendingPatientShareToken(null)).toBeNull();
  });
});
