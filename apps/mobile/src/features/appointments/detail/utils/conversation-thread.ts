import type {
  AppointmentConversationMessage,
  AppointmentConversationPayload,
} from '@oneandlab/shared-types';

/** Message renvoyé par le POST : exploitable seulement s'il porte un identifiant serveur. */
export function isConversationMessage(value: unknown): value is AppointmentConversationMessage {
  if (!value || typeof value !== 'object') return false;
  const v = value as Partial<AppointmentConversationMessage>;
  return typeof v.id === 'string' && v.id !== '' && typeof v.created_at === 'string';
}

/**
 * Fil serveur + messages confirmés par le POST mais pas encore relus (lecture en vol ou plus ancienne
 * que l'envoi) : l'auteur ne perd jamais son message, sans doublon une fois relu.
 */
export function mergeConversationMessages(
  server: AppointmentConversationMessage[],
  confirmed: AppointmentConversationMessage[],
): AppointmentConversationMessage[] {
  if (!confirmed.length) return server;
  const known = new Set(server.map((m) => m.id));
  const pending = confirmed.filter((m) => !known.has(m.id));
  return pending.length ? [...server, ...pending] : server;
}

/** Ajoute le message envoyé au cache du fil (sans doublon). */
export function withConversationMessage(
  payload: AppointmentConversationPayload | undefined,
  message: AppointmentConversationMessage,
): AppointmentConversationPayload | undefined {
  if (!payload) return payload;
  if (payload.messages.some((m) => m.id === message.id)) return payload;
  return { ...payload, messages: [...payload.messages, message] };
}
