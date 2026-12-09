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

/**
 * `active` : le destinataire a le patient dans sa liste (compte inscrit, lien ouvert ou inscription validée).
 * `declined` : le destinataire a refusé le partage.
 */
export type PatientShareState = 'pending' | 'opened' | 'active' | 'expired' | 'revoked' | 'declined';

export const PATIENT_SHARE_STATE_LABELS: Record<PatientShareState, string> = {
  pending: 'En attente',
  opened: 'Ouvert',
  active: 'Actif',
  expired: 'Expiré',
  revoked: 'Révoqué',
  declined: 'Refusé',
};

export const PATIENT_SHARE_EVENT_LABELS: Record<string, string> = {
  created: 'Partage créé',
  link_viewed: 'Lien affiché (sans connexion)',
  opened: 'Partage ouvert',
  refused: 'Accès refusé à un autre compte',
  revoked: 'Partage révoqué',
  opinion_answered: 'Réponse à la demande d’avis',
  signup_linked: 'Rattaché au compte créé (inscription validée)',
  added_to_list: 'Patient ajouté à la liste du destinataire',
  viewed: 'Fiche consultée',
  declined: 'Partage refusé par le destinataire',
  opinion_closed: 'Demande d’avis terminée',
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
  /** Null pour un partage fait depuis la fiche patient (sans rendez-vous). */
  appointment_id: string | null;
  /** Dossier patient partagé (titulaire ou proche) : `/patients/{id}` côté destinataire. */
  patient_dossier_id: string | null;
  opinion_request_id: string | null;
  recipient: {
    first_name: string;
    last_name: string;
    profession: string;
    profession_label: string;
    registered: boolean;
    /** « Prénom N., profession » du compte destinataire (listes du partageur). */
    label?: string;
  };
  created_at: string;
  expires_at: string;
  revoked_at: string | null;
  first_opened_at: string | null;
  last_opened_at: string | null;
  linked_at: string | null;
  declined_at: string | null;
  /** Demande d'avis : date de la réponse, null tant qu'elle attend. */
  answered_at?: string | null;
  /** Demande d'avis close par le demandeur (discussion en lecture seule). */
  closed_at?: string | null;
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
  /** Réponse écrite avec l'ancien formulaire (avant la discussion) ; null sinon. */
  answer: { text: string; answered_at: string; answered_by: string } | null;
  answered_at: string | null;
  closed_at: string | null;
  can_answer: boolean;
  /** Demandeur : peut clore la demande. */
  can_close: boolean;
}

export interface PatientShareContent {
  share: PatientShareSummary;
  kind: 'record' | 'opinion';
  sharer: string;
  is_sharer: boolean;
  patient_dossier_id: string | null;
  /** Destinataire d'un partage actif : peut le refuser. */
  can_decline: boolean;
  /** Accès à la discussion entre les deux professionnels. */
  can_chat: boolean;
  record?: PatientShareRecord;
  opinion?: OpinionRequestView;
}

/** Partage vu depuis la fiche patient (`patient_share` dans GET /users/{id}). */
export interface PatientFileShares {
  received: { share_id: string; shared_by: string; since: string }[];
  sent: { share_id: string; shared_with: string; since: string; last_viewed_at?: string | null }[];
  /** Destinataire d'un partage : ni modification, ni documents administratifs, ni carnet de santé. */
  restricted: boolean;
  /** Demandes d'avis sur cette fiche, envoyées ou reçues (absent avant la mise à jour du serveur). */
  opinions?: OpinionHistoryItem[];
}

export type OpinionHistoryStatus = 'waiting' | 'answered' | 'closed' | 'revoked' | 'declined' | 'expired';

export const OPINION_HISTORY_STATUS_LABELS: Record<OpinionHistoryStatus, string> = {
  waiting: 'En attente',
  answered: 'Avis donné',
  closed: 'Terminée',
  revoked: 'Révoquée',
  declined: 'Refusée',
  expired: 'Lien expiré',
};

/** Demande d'avis retrouvée après coup : fiche du patient, ou liste des demandes reçues (sans message ni réponse). */
export interface OpinionHistoryItem {
  share_id: string;
  direction: 'sent' | 'received';
  /** « Prénom N., profession » de l'autre professionnel. */
  counterpart: string;
  reason_label: string;
  urgency: 'none' | '48h' | 'urgent';
  urgency_label: string;
  status: OpinionHistoryStatus;
  requested_at: string;
  answered_at: string | null;
  closed_at: string | null;
  /** Demandes reçues : identité montrée par la demande (nom seulement si l'identité complète est jointe). */
  patient?: { first_name: string; last_name: string | null };
}

/** Professionnel inscrit proposé par la recherche de destinataire. */
export interface PatientShareRecipientResult {
  id: string;
  label: string;
  profession: string;
  profession_label: string;
  city: string | null;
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
  state: 'valid' | 'expired' | 'revoked' | 'declined' | 'invalid';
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
