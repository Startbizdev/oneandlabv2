import { api } from '@/api/client';
import { pendingPatientShareToken } from '@/features/navigation/store/pending-deep-link-store';

export type RegisterRole = 'patient' | 'nurse' | 'pro';

export interface RegistrationRequestPayload {
  role: 'nurse' | 'pro';
  email: string;
  first_name: string;
  last_name: string;
  phone?: string;
  address?: { label: string; lat?: number; lng?: number } | string;
  rpps?: string;
  adeli?: string;
  gender?: string;
  emploi?: string;
}

/** Inscription lancée depuis un lien de partage : le serveur retient le partage (jamais le jeton). */
export async function submitRegistrationRequest(body: RegistrationRequestPayload) {
  const shareToken = pendingPatientShareToken();
  return api.post<{ id: string }>('/registration-requests', shareToken ? { ...body, share_token: shareToken } : body);
}

export interface GuestToUserPayload {
  email: string;
  first_name: string;
  last_name: string;
  phone?: string;
  birth_date?: string;
  gender?: string;
  address?: {
    label: string;
    lat?: number;
    lng?: number;
    street?: string;
    city?: string;
    postcode?: string;
  };
}

export async function guestToUser(body: GuestToUserPayload | { email: string }) {
  return api.post<{
    user_id: string;
    session_id?: string;
    action?: 'login' | 'create';
  }>('/auth/guest-to-user', body);
}
