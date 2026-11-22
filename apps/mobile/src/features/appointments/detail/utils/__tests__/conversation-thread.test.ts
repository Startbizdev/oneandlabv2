import type { AppointmentConversationMessage } from '@oneandlab/shared-types';
import {
  isConversationMessage,
  mergeConversationMessages,
  withConversationMessage,
} from '../conversation-thread';

function message(id: string, created_at = '2026-11-22 10:00:00'): AppointmentConversationMessage {
  return { id, appointment_id: 'apt-1', author_id: 'nurse-1', body: `Message ${id}`, created_at };
}

describe('conversation-thread', () => {
  it('garde le message envoyé quand la relecture ne le contient pas encore', () => {
    const server = [message('a')];
    expect(mergeConversationMessages(server, [message('b')]).map((m) => m.id)).toEqual(['a', 'b']);
  });

  it('ne duplique pas un message déjà relu', () => {
    const server = [message('a'), message('b')];
    expect(mergeConversationMessages(server, [message('b')])).toBe(server);
  });

  it('ajoute le message envoyé au cache du fil une seule fois', () => {
    const payload = { messages: [message('a')], can_post: true };
    const next = withConversationMessage(payload, message('b'));
    expect(next?.messages.map((m) => m.id)).toEqual(['a', 'b']);
    expect(withConversationMessage(next, message('b'))).toBe(next);
    expect(withConversationMessage(undefined, message('b'))).toBeUndefined();
  });

  it('reconnaît uniquement un message serveur identifié', () => {
    expect(isConversationMessage(message('a'))).toBe(true);
    expect(isConversationMessage({ id: '', created_at: 'x' })).toBe(false);
    expect(isConversationMessage(undefined)).toBe(false);
  });
});
