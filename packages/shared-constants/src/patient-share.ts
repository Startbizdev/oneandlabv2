/**
 * Partage de fiche patient et demande d'avis entre professionnels (miroir de
 * backend/lib/patient-share/PatientShareProfiles.php et OpinionRequestService.php).
 */

export const PATIENT_SHARE_PROFESSIONS = [
  { value: 'medecin', label: 'Médecin généraliste' },
  { value: 'medecin_specialiste', label: 'Médecin spécialiste' },
  { value: 'infirmier', label: 'Infirmier' },
  { value: 'ipa', label: 'Infirmier en pratique avancée (IPA)' },
  { value: 'kine', label: 'Kinésithérapeute' },
  { value: 'pharmacien', label: 'Pharmacien' },
  { value: 'sage_femme', label: 'Sage-femme' },
  { value: 'autre', label: 'Autre professionnel de santé' },
] as const;

export type PatientShareProfession = (typeof PATIENT_SHARE_PROFESSIONS)[number]['value'];

export const OPINION_REASONS = [
  { value: 'wound', label: 'Plaie / cicatrisation' },
  { value: 'dermatology', label: 'Dermatologie' },
  { value: 'treatment', label: 'Traitement / médicament' },
  { value: 'pain', label: 'Douleur' },
  { value: 'diabetes', label: 'Diabète / glycémie' },
  { value: 'lab_results', label: 'Résultats biologiques' },
  { value: 'referral', label: 'Orientation vers un spécialiste' },
  { value: 'other', label: 'Autre' },
] as const;

export type OpinionReason = (typeof OPINION_REASONS)[number]['value'];

export const OPINION_URGENCIES = [
  { value: 'none', label: 'Non urgent' },
  { value: '48h', label: 'Sous 48 h' },
  { value: 'urgent', label: 'Urgent' },
] as const;

export type OpinionUrgency = (typeof OPINION_URGENCIES)[number]['value'];

export type PatientShareState = 'pending' | 'opened' | 'expired' | 'revoked';

export const PATIENT_SHARE_STATE_LABELS: Record<PatientShareState, string> = {
  pending: 'En attente',
  opened: 'Ouvert',
  expired: 'Expiré',
  revoked: 'Révoqué',
};

export const PATIENT_SHARE_EVENT_LABELS: Record<string, string> = {
  created: 'Partage créé',
  link_viewed: 'Lien affiché (sans connexion)',
  opened: 'Consulté',
  refused: 'Accès refusé à un autre compte',
  revoked: 'Partage révoqué',
  opinion_answered: 'Réponse à la demande d’avis',
  signup_linked: 'Rattaché au compte créé (inscription validée)',
};

export const OPINION_PHOTO_MAX = 3;

export function professionLabel(value: string): string {
  return PATIENT_SHARE_PROFESSIONS.find((p) => p.value === value)?.label ?? '';
}

export function opinionReasonLabel(value: string): string {
  return OPINION_REASONS.find((r) => r.value === value)?.label ?? '';
}

export function opinionUrgencyLabel(value: string): string {
  return OPINION_URGENCIES.find((u) => u.value === value)?.label ?? '';
}

export interface PatientShareSummary {
  id: string;
  kind: 'record' | 'opinion';
  channel: 'whatsapp' | 'in_app';
  state: PatientShareState;
  appointment_id: string;
  opinion_request_id: string | null;
  recipient: { first_name: string; last_name: string; profession: string; profession_label: string; registered: boolean };
  created_at: string;
  expires_at: string;
  revoked_at: string | null;
  first_opened_at: string | null;
  last_opened_at: string | null;
  /** Demande d'avis : date de la réponse, null tant qu'elle attend. */
  answered_at?: string | null;
  patient?: { first_name: string; last_name: string };
}

export interface PatientShareRecord {
  first_name: string;
  last_name: string;
  age: number | null;
  gender: string | null;
  address: string;
  current_care: { label: string; next_at: string | null; count: number }[];
}

export interface OpinionRequestView {
  id: string;
  reason: string;
  reason_label: string;
  reason_detail: string;
  urgency: string;
  urgency_label: string;
  message: string;
  include_full_identity: boolean;
  created_at: string;
  patient: { first_name: string; last_name: string | null; age: number | null; gender: string | null; sector: string };
  photos: { id: string; side: 'request' | 'answer' }[];
  answer: { text: string; answered_at: string; answered_by: string } | null;
  can_answer: boolean;
}

export interface PatientShareContent {
  share: PatientShareSummary;
  kind: 'record' | 'opinion';
  sharer: string;
  is_sharer: boolean;
  record?: PatientShareRecord;
  opinion?: OpinionRequestView;
}

export interface PatientShareJournalEvent {
  event: string;
  /** « Prénom N., profession » ; null quand le lien a été affiché sans connexion. */
  actor: string | null;
  is_sharer: boolean;
  created_at: string;
}

export interface PatientShareJournal {
  share: PatientShareSummary;
  sharer: string;
  events: PatientShareJournalEvent[];
}

export interface PatientSharePublicView {
  state: 'valid' | 'expired' | 'revoked' | 'invalid';
  kind?: 'record' | 'opinion';
  sharer?: string;
  salutation?: string;
}

/** Réponse à la création d'un partage. `whatsapp` : message pré-rempli et lien wa.me, rendus une seule fois. */
export interface PatientShareCreated {
  share: PatientShareSummary;
  token: string | null;
  path: string | null;
  whatsapp: { text: string; url: string } | null;
}
