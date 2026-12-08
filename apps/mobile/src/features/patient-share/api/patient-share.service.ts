import type { PatientShareContent, PatientShareJournal, PatientShareSummary } from '@oneandlab/shared-constants';
import { api } from '@/api/client';
import { ApiRequestError } from '@/lib/errors/api-request-error';

export const patientSharesQueryKey = ['patient-shares'] as const;
export const patientShareQueryKey = (id: string) => ['patient-shares', id] as const;

function unwrap<T>(res: { success: boolean; data?: T; error?: string }, fallback: string): T {
  if (!res.success || res.data === undefined) throw new Error(res.error ?? fallback);
  return res.data;
}

export async function fetchPatientShares(): Promise<PatientShareSummary[]> {
  return unwrap(await api.get<PatientShareSummary[]>('/shares'), 'Partages indisponibles');
}

export async function fetchPatientShare(id: string): Promise<PatientShareContent> {
  return unwrap(await api.get<PatientShareContent>(`/shares/${encodeURIComponent(id)}`), 'Partage introuvable');
}

/** Le jeton du lien part dans le corps de la requête, jamais dans l'URL de l'API. */
export async function openPatientShareLink(token: string): Promise<PatientShareContent> {
  return unwrap(await api.post<PatientShareContent>('/shares/open', { token }), 'Lien invalide');
}

export async function revokePatientShare(id: string): Promise<PatientShareSummary> {
  return unwrap(await api.post<PatientShareSummary>(`/shares/${encodeURIComponent(id)}/revoke`), 'Révocation impossible');
}

export type ShareClosedReason = 'invalid' | 'expired' | 'revoked' | 'other' | 'patient';

const CODE_TO_REASON: Record<string, ShareClosedReason> = {
  SHARE_INVALID: 'invalid',
  SHARE_EXPIRED: 'expired',
  SHARE_REVOKED: 'revoked',
  SHARE_OTHER_RECIPIENT: 'other',
  FORBIDDEN: 'patient',
};

/** Erreur d'ouverture de lien → motif affichable ; `null` pour une erreur réseau (réessayer). */
export function shareClosedReason(error: unknown): ShareClosedReason | null {
  if (error instanceof ApiRequestError && error.code) return CODE_TO_REASON[error.code] ?? 'invalid';
  return null;
}

export const patientShareJournalQueryKey = (id: string) => ['patient-shares', id, 'journal'] as const;

export async function fetchPatientShareJournal(id: string): Promise<PatientShareJournal> {
  return unwrap(await api.get<PatientShareJournal>(`/shares/${encodeURIComponent(id)}/events`), 'Journal indisponible');
}
