import { QueryClient } from '@tanstack/react-query';
import { refreshNotificationTarget } from '../lib/notification-target-cache';
import { resolveNotificationNavigation } from '../utils/notification-navigation';
import { pushDataToAppNotification } from '../utils/push-notification-data';

jest.mock('@/features/pharmacy-orders/hooks/pharmacy-order-cache', () => ({
  invalidatePharmacyOrders: jest.fn(),
}));

describe('appui sur une notification de message', () => {
  const push = { type: 'conversation_message', appointment_id: 'apt-1', message_id: 'm-9', notification_id: 'n-3' };

  it('ouvre le fil du rendez-vous pour chaque participant', () => {
    const notif = pushDataToAppNotification(push);
    expect(notif.id).toBe('n-3');
    for (const role of ['nurse', 'pro', 'patient', 'preleveur'] as const) {
      expect(resolveNotificationNavigation(notif, role)).toEqual({
        pathname: `/(${role})/appointment/[id]/conversation`,
        params: { id: 'apt-1', fromNotification: '1', messageId: 'm-9' },
      });
    }
  });

  it('relit le fil concerné au lieu d’afficher le cache', () => {
    const qc = new QueryClient();
    const spy = jest.spyOn(qc, 'invalidateQueries');
    refreshNotificationTarget(qc, 'conversation_message', JSON.stringify(push));
    const keys = spy.mock.calls.map(([filters]) => JSON.stringify(filters?.queryKey));
    expect(keys).toContain(JSON.stringify(['appointments', 'conversation', 'apt-1']));
    expect(keys).toContain(JSON.stringify(['notifications', 'unread']));
  });

  it('ouvre un partage reçu ou la réponse à une demande d’avis', () => {
    const notif = { type: 'opinion_request_answered', data: JSON.stringify({ share_id: 's1' }) } as never;
    expect(resolveNotificationNavigation(notif, 'preleveur')).toEqual({ pathname: '/profile/partages/[id]', params: { id: 's1' } });
    expect(resolveNotificationNavigation(notif, 'patient')).toBeNull();
  });

  it('ouvre la discussion du partage sur un nouveau message', () => {
    const notif = { type: 'patient_share_message', data: JSON.stringify({ share_id: 's1', message_id: 'm1' }) } as never;
    expect(resolveNotificationNavigation(notif, 'pro')).toEqual({ pathname: '/profile/partages/[id]/discussion', params: { id: 's1' } });
    const declined = { type: 'patient_share_declined', data: JSON.stringify({ share_id: 's1' }) } as never;
    expect(resolveNotificationNavigation(declined, 'nurse')).toEqual({ pathname: '/profile/partages/[id]', params: { id: 's1' } });
  });
});
