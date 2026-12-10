import type { OpinionHistoryItem, PatientShareContent, PatientShareSummary } from '@oneandlab/shared-constants';
import { QueryClient } from '@tanstack/react-query';
import { ApiRequestError } from '@/lib/errors/api-request-error';
import * as cache from '../utils/share-cache';
import { shareClosedReason } from '../api/patient-share.service';
import { opinionPatientName, opinionStatus, personShortName, receivedOpinionsToShow, shareDateLine, shareRecipientLine, shareRecipientName } from '../utils/share-labels';
import { shareFormMissing, shareFormReady, shareFormSubmitLabel } from '../utils/share-form';
import { sharedPatientFileId } from '../utils/share-navigation';
import { patientShareLinkHref, pendingPatientShareToken } from '@/features/navigation/store/pending-deep-link-store';

jest.mock('@/api/client', () => ({ api: {} }));

const share: PatientShareSummary = {
  id: 's1',
  kind: 'record',
  channel: 'whatsapp',
  state: 'pending',
  appointment_id: 'a1',
  patient_dossier_id: 'p1',
  opinion_request_id: null,
  recipient: { first_name: 'Paul', last_name: 'Martin', profession: 'medecin', profession_label: 'Médecin généraliste', registered: false },
  created_at: '2026-12-08 10:00:00',
  expires_at: '2026-12-15 10:00:00',
  revoked_at: null,
  first_opened_at: null,
  last_opened_at: null,
  linked_at: null,
  declined_at: null,
};

describe('partage patient', () => {
  it('traduit les refus du serveur en motif affichable', () => {
    expect(shareClosedReason(new ApiRequestError('x', 410, 'SHARE_EXPIRED'))).toBe('expired');
    expect(shareClosedReason(new ApiRequestError('x', 410, 'SHARE_REVOKED'))).toBe('revoked');
    expect(shareClosedReason(new ApiRequestError('x', 410, 'SHARE_DECLINED'))).toBe('declined');
    expect(shareClosedReason(new ApiRequestError('x', 403, 'SHARE_OTHER_RECIPIENT'))).toBe('other');
    expect(shareClosedReason(new ApiRequestError('x', 403, 'FORBIDDEN'))).toBe('patient');
    expect(shareClosedReason(new ApiRequestError('x', 404, 'SHARE_INVALID'))).toBe('invalid');
    expect(shareClosedReason(new Error('réseau'))).toBeNull();
  });

  it('affiche le destinataire et l’échéance du lien', () => {
    expect(shareRecipientName(share)).toBe('Paul Martin');
    expect(shareRecipientLine(share)).toBe('Paul Martin · Médecin généraliste');
    expect(shareDateLine(share, { short: true })).toMatch(/^Envoyé le \d+ \S+ · expire le /);
    expect(shareDateLine(share)).toMatch(/^Envoyé le .* · lien valable jusqu’au /);
    expect(shareDateLine({ ...share, state: 'revoked', revoked_at: '2026-12-09 10:00:00' })).toMatch(/révoqué le/);
    expect(shareDateLine({ ...share, state: 'active', linked_at: '2026-12-08 10:05:00' })).toMatch(/dans ses patients depuis le/);
    expect(shareDateLine({ ...share, state: 'declined', declined_at: '2026-12-09 10:00:00' })).toMatch(/refusé le/);
  });

  it('mène le destinataire d’une fiche active directement sur la fiche du patient', () => {
    const content = { share: { ...share, state: 'active' }, kind: 'record', is_sharer: false, patient_dossier_id: 'p1' } as PatientShareContent;
    expect(sharedPatientFileId(content, 'pro')).toBe('p1');
    expect(sharedPatientFileId(content, 'nurse')).toBe('p1');
    expect(sharedPatientFileId({ ...content, is_sharer: true }, 'pro')).toBeNull();
    expect(sharedPatientFileId({ ...content, kind: 'opinion' }, 'pro')).toBeNull();
    expect(sharedPatientFileId({ ...content, share: { ...share, state: 'revoked' } }, 'pro')).toBeNull();
    expect(sharedPatientFileId(content, 'preleveur')).toBeNull();
  });

  it('dit où en est une demande d’avis', () => {
    const answered = '2026-12-08 11:00:00';
    expect(opinionStatus({ answered_at: null, closed_at: null }, 'active')).toBe('waiting');
    expect(opinionStatus({ answered_at: answered, closed_at: null }, 'active')).toBe('answered');
    expect(opinionStatus({ answered_at: answered, closed_at: '2026-12-09 09:00:00' }, 'active')).toBe('closed');
    expect(opinionStatus({ answered_at: null, closed_at: null }, 'revoked')).toBe('revoked');
    expect(personShortName('Pierre M., professionnel de santé')).toBe('Pierre M.');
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

  it('accepte un professionnel choisi dans la recherche sans numéro', () => {
    const empty = { first_name: '', last_name: '', profession: '', phone: '' };
    expect(shareFormReady({ ...base, recipient: empty })).toBe(false);
    expect(shareFormReady({ ...base, recipient: empty, pickedRecipientId: 'd1' })).toBe(true);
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

  it('dit ce qui manque, dans l’ordre du formulaire', () => {
    expect(shareFormMissing(base)).toEqual([]);
    const empty = { first_name: '', last_name: '', profession: '', phone: '' };
    const all = shareFormMissing({ ...base, message: '', patientInformed: false, searchMode: true, recipient: empty });
    expect(all.map((m) => m.field)).toEqual(['message', 'recipient', 'patientInformed']);
    expect(all[1].label).toContain('touchez son nom');
    const phone = shareFormMissing({ ...base, recipient: { ...base.recipient, profession: '', phone: '06' } });
    expect(phone).toEqual([{ field: 'recipient', label: 'Complétez le destinataire : profession, téléphone.' }]);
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

describe('refus de partage : liste Patients', () => {
  it('masque le patient refusé, demande un rechargement une seule fois puis oublie le masque', () => {
    const qc = new QueryClient();
    qc.setQueryData(['patients', 'hub-search', 'pages', ''], {
      pages: [{ items: [{ id: 'a', patient_id: 'p1' }, { id: 'b', patient_id: 'p2' }] }],
      pageParams: [0],
    });
    cache.dropPatientFromStaffList(qc, 'p1');
    const data = qc.getQueryData<{ pages: { items: { patient_id: string }[] }[] }>(['patients', 'hub-search', 'pages', '']);
    expect(data?.pages[0].items.map((i) => i.patient_id)).toEqual(['p2']);
    expect(cache.isDeclinedPatient('p1')).toBe(true);
    expect(cache.consumeStaffListRefresh()).toBe(true);
    expect(cache.consumeStaffListRefresh()).toBe(false);
    cache.clearDeclinedPatients();
    expect(cache.isDeclinedPatient('p1')).toBe(false);
    qc.clear();
  });
});

describe('demandes d’avis reçues (onglet Patients)', () => {
  const item = (status: OpinionHistoryItem['status'], first: string, last: string | null, reason = 'Plaie / cicatrisation'): OpinionHistoryItem => ({
    share_id: `${first}-${status}`,
    direction: 'received',
    counterpart: 'Nina N., infirmière',
    reason_label: reason,
    urgency: 'none',
    urgency_label: 'Non urgent',
    status,
    requested_at: '2026-12-10 09:00:00',
    answered_at: null,
    closed_at: null,
    patient: { first_name: first, last_name: last },
  });
  const list = [item('waiting', 'Paul', 'Durand'), item('answered', 'Élise', null), item('closed', 'Marc', 'Petit', 'Douleur')];

  it('sans recherche : seulement les demandes en attente ou avec avis donné', () => {
    expect(receivedOpinionsToShow(list, '').map((o) => o.patient?.first_name)).toEqual(['Paul', 'Élise']);
  });

  it('avec recherche : toutes, sans tenir compte des accents ni des majuscules', () => {
    expect(receivedOpinionsToShow(list, 'elise').map((o) => o.status)).toEqual(['answered']);
    expect(receivedOpinionsToShow(list, 'douleur').map((o) => o.status)).toEqual(['closed']);
    expect(receivedOpinionsToShow(list, 'nina')).toHaveLength(3);
  });

  it('nom du patient : prénom et nom, ou « Patient »', () => {
    expect(opinionPatientName(list[0])).toBe('Paul Durand');
    expect(opinionPatientName(list[1])).toBe('Élise');
    expect(opinionPatientName({ patient: undefined })).toBe('Patient');
  });
});
