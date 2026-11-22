import type {
  AppointmentConversationMessage,
  AppointmentConversationPayload,
} from '@oneandlab/shared-types';
import { apiRequest, api } from '@/api/client';

/** `no-cache` : le cache d'URL iOS ne doit jamais rejouer un fil périmé. */
export async function fetchAppointmentConversation(appointmentId: string) {
  return apiRequest<AppointmentConversationPayload>(`/appointments/${appointmentId}/conversation`, {
    method: 'GET',
    headers: { 'Cache-Control': 'no-cache', Pragma: 'no-cache' },
  });
}

export async function postAppointmentConversationMessage(appointmentId: string, body: string) {
  return api.post<AppointmentConversationMessage>(`/appointments/${appointmentId}/conversation`, { body });
}

export async function postAppointmentConversationAttachment(
  appointmentId: string,
  file: { uri: string; name: string; type: string },
  body?: string,
) {
  const fd = new FormData();
  fd.append('file', { uri: file.uri, name: file.name, type: file.type });
  if (body?.trim()) fd.append('body', body.trim());
  // Multipart explicite : `api.post` enverrait le FormData en JSON et le serveur ne verrait ni fichier ni texte.
  return api.postForm<AppointmentConversationMessage>(`/appointments/${appointmentId}/conversation`, fd);
}
