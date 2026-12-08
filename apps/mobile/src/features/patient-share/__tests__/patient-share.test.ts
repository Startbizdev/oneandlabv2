import type { PatientShareSummary } from '@oneandlab/shared-constants';
import { ApiRequestError } from '@/lib/errors/api-request-error';
import { shareClosedReason } from '../api/patient-share.service';
import { shareDateLine, shareRecipientName } from '../utils/share-labels';
import { patientShareLinkHref } from '@/features/navigation/store/pending-deep-link-store';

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
