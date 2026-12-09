import type {
  AppointmentConversationMessage,
  AppointmentConversationPayload,
} from '@oneandlab/shared-types';
import { apiRequest, api } from '@/api/client';

/**
 * Fil de messagerie : celui d'un rendez-vous, ou celui d'un partage de fiche / demande d'avis
 * entre deux professionnels (même format, même écran ; le patient ne voit jamais le second).
 */
export type ConversationThread = { kind: 'appointment' | 'share'; id: string };

export function conversationPath(thread: ConversationThread): string {
  const id = encodeURIComponent(thread.id);
  return thread.kind === 'share' ? `/shares/${id}/conversation` : `/appointments/${id}/conversation`;
}

/** `no-cache` : le cache d'URL iOS ne doit jamais rejouer un fil périmé. */
export async function fetchConversation(thread: ConversationThread) {
  return apiRequest<AppointmentConversationPayload>(conversationPath(thread), {
    method: 'GET',
    headers: { 'Cache-Control': 'no-cache', Pragma: 'no-cache' },
  });
}

export async function postConversationMessage(thread: ConversationThread, body: string) {
  return api.post<AppointmentConversationMessage>(conversationPath(thread), { body });
}

export async function postConversationAttachment(
  thread: ConversationThread,
  file: { uri: string; name: string; type: string },
  body?: string,
) {
  const fd = new FormData();
  fd.append('file', { uri: file.uri, name: file.name, type: file.type });
  if (body?.trim()) fd.append('body', body.trim());
  // Multipart explicite : `api.post` enverrait le FormData en JSON et le serveur ne verrait ni fichier ni texte.
  return api.postForm<AppointmentConversationMessage>(conversationPath(thread), fd);
}

export async function fetchAppointmentConversation(appointmentId: string) {
  return fetchConversation({ kind: 'appointment', id: appointmentId });
}

export async function postAppointmentConversationMessage(appointmentId: string, body: string) {
  return postConversationMessage({ kind: 'appointment', id: appointmentId }, body);
}

export async function postAppointmentConversationAttachment(
  appointmentId: string,
  file: { uri: string; name: string; type: string },
  body?: string,
) {
  return postConversationAttachment({ kind: 'appointment', id: appointmentId }, file, body);
}
