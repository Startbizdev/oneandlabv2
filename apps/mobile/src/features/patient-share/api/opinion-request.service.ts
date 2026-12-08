import * as FileSystem from 'expo-file-system/legacy';
import type { PatientShareContent, PatientShareSummary } from '@oneandlab/shared-constants';
import { api } from '@/api/client';
import { getApiBase } from '@/config/env';
import { getAuthToken } from '@/lib/auth-token';
import { pickCarePhotoFromSource, type CarePhotoPickResult } from '@/lib/uploads/pick-care-photo';
import { showActionSheet } from '@/components/ui/ActionSheet';
import { Camera, ImageIcon } from 'lucide-react-native';

function unwrap<T>(res: { success: boolean; data?: T; error?: string }, fallback: string): T {
  if (!res.success || res.data === undefined) throw new Error(res.error ?? fallback);
  return res.data;
}

export type OpinionRequestInput = {
  appointment_id: string;
  reason: string;
  reason_detail?: string;
  urgency: string;
  message: string;
  include_full_identity: boolean;
};

export type ShareRecipientInput = {
  first_name: string;
  last_name: string;
  profession: string;
  phone: string;
};

export type CreatedShare = {
  share: PatientShareSummary;
  token: string | null;
  path: string | null;
};

/** Professionnel inscrit sur Cary avec ce numéro (signature « Prénom N., profession »). */
export type RecipientLookup = { id: string; label: string } | null;

function photoPart(photo: CarePhotoPickResult) {
  return { uri: photo.uri, name: photo.fileName, type: photo.mimeType } as unknown as Blob;
}

export async function createOpinionRequest(input: OpinionRequestInput): Promise<string> {
  return unwrap(await api.post<{ id: string }>('/opinion-requests', input), 'Demande non créée').id;
}

export async function addOpinionRequestPhoto(requestId: string, photo: CarePhotoPickResult): Promise<void> {
  const fd = new FormData();
  fd.append('photo', photoPart(photo));
  unwrap(await api.postForm<unknown>(`/opinion-requests/${encodeURIComponent(requestId)}/photos`, fd), 'Photo non envoyée');
}

export async function createPatientShare(body: {
  kind: 'record' | 'opinion';
  appointment_id?: string;
  opinion_request_id?: string;
  patient_informed: boolean;
  recipient_profile_id: string | null;
  recipient: ShareRecipientInput;
}): Promise<CreatedShare> {
  return unwrap(await api.post<CreatedShare>('/shares', body), 'Partage non créé');
}

/** Le numéro part dans le corps de la requête, jamais dans l'URL. */
export async function lookupShareRecipient(phone: string): Promise<RecipientLookup> {
  const res = await api.post<RecipientLookup>('/shares/lookup', { phone });
  return res.success ? (res.data ?? null) : null;
}

export async function answerOpinionRequest(
  shareId: string,
  text: string,
  photo: CarePhotoPickResult | null,
): Promise<PatientShareContent> {
  const fd = new FormData();
  fd.append('text', text);
  if (photo) fd.append('photo', photoPart(photo));
  return unwrap(
    await api.postForm<PatientShareContent>(`/shares/${encodeURIComponent(shareId)}/answer`, fd),
    'Réponse non envoyée',
  );
}

/** Photo seulement (pas de PDF) : appareil photo ou galerie. */
export async function pickOpinionPhoto(): Promise<CarePhotoPickResult | null> {
  const index = await showActionSheet('Ajouter une photo', [
    { label: 'Prendre une photo', icon: Camera },
    { label: 'Choisir dans la galerie', icon: ImageIcon },
  ]);
  if (index === null) return null;
  return pickCarePhotoFromSource(index === 0 ? 'camera' : 'library');
}

/**
 * Photo d'une demande d'avis : téléchargée avec le jeton de session dans le cache de l'app.
 * Toujours retéléchargée : un partage révoqué ou expiré n'affiche plus rien.
 */
export async function loadOpinionPhotoUri(photoId: string): Promise<string | null> {
  const dir = FileSystem.cacheDirectory;
  if (!dir) return null;
  const dest = `${dir}opinion-photo-${photoId}`;
  const token = getAuthToken();
  try {
    await FileSystem.deleteAsync(dest, { idempotent: true });
    const result = await FileSystem.downloadAsync(
      `${getApiBase()}/opinion-requests/photos/${encodeURIComponent(photoId)}`,
      dest,
      { headers: token ? { Authorization: `Bearer ${token}` } : {} },
    );
    if (result.status >= 200 && result.status < 300) return dest;
  } catch (error) {
    console.warn('[opinion-photo] téléchargement impossible', error instanceof Error ? error.message : 'erreur');
  }
  await FileSystem.deleteAsync(dest, { idempotent: true }).catch(() => undefined);
  return null;
}
