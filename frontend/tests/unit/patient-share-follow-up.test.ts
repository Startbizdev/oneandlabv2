import { describe, expect, it } from 'vitest';
import type { PatientShareContent, PatientShareSummary } from '@oneandlab/shared-constants';
import { opinionStatusLine, shareDateLine, sharedPatientFileId, shareIsLive, staffPatientFilePath } from '~/utils/patient-share';

const share: PatientShareSummary = {
  id: 's1',
  kind: 'record',
  channel: 'in_app',
  state: 'active',
  appointment_id: null,
  patient_dossier_id: 'p1',
  opinion_request_id: null,
  recipient: { first_name: 'Claire', last_name: 'Benoit', profession: 'medecin', profession_label: 'Médecin généraliste', registered: true },
  created_at: '2026-12-08 10:00:00',
  expires_at: '2026-12-15 10:00:00',
  revoked_at: null,
  first_opened_at: null,
  last_opened_at: null,
  linked_at: '2026-12-08 10:00:00',
  declined_at: null,
};

describe('suivi partagé d’une fiche patient', () => {
  it('mène le destinataire d’une fiche active directement sur la fiche du patient', () => {
    const content = { share, kind: 'record', is_sharer: false, patient_dossier_id: 'p1' } as PatientShareContent;
    expect(sharedPatientFileId(content, 'pro')).toBe('p1');
    expect(sharedPatientFileId(content, 'nurse')).toBe('p1');
    expect(sharedPatientFileId({ ...content, is_sharer: true }, 'pro')).toBeNull();
    expect(sharedPatientFileId({ ...content, kind: 'opinion' }, 'pro')).toBeNull();
    expect(sharedPatientFileId({ ...content, share: { ...share, state: 'declined' } }, 'pro')).toBeNull();
    expect(staffPatientFilePath('p1')).toBe('/profile?userId=p1');
  });

  it('garde un partage actif révocable et décrit son état', () => {
    expect(shareIsLive(share)).toBe(true);
    expect(shareIsLive({ ...share, state: 'revoked' })).toBe(false);
    expect(shareDateLine(share)).toMatch(/dans ses patients depuis le/);
    expect(shareDateLine({ ...share, state: 'declined', declined_at: '2026-12-09 10:00:00' })).toMatch(/refusé le/);
    expect(shareDateLine({ ...share, state: 'pending', linked_at: null })).toMatch(/lien valable jusqu’au/);
  });

  it('dit où en est une demande d’avis', () => {
    expect(opinionStatusLine({ answered_at: null, closed_at: null }, true)).toBe('En attente de réponse dans la discussion.');
    expect(opinionStatusLine({ answered_at: null, closed_at: null }, false)).toBe('Répondez dans la discussion.');
    expect(opinionStatusLine({ answered_at: '2026-12-08 11:00:00', closed_at: '2026-12-09 09:00:00' }, true)).toMatch(/^Demande close le /);
  });
});
