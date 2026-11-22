import * as Notifications from 'expo-notifications';
import { queryClient } from '@/lib/query-client';
import { refreshNotificationTarget } from '../lib/notification-target-cache';

Notifications.setNotificationHandler({
  handleNotification: async () => ({
    shouldShowAlert: true,
    shouldPlaySound: true,
    shouldSetBadge: true,
    shouldShowBanner: true,
    shouldShowList: true,
  }),
});

/**
 * Notification reçue appli ouverte : on rafraîchit ce qu'elle concerne (fil de messages, RDV, commande).
 * L'appui sur une notification est géré par `useNotificationTapNavigation` (monté à la racine),
 * qui couvre aussi le lancement de l'appli depuis la notification.
 */
export function registerNotificationHandlers() {
  Notifications.addNotificationReceivedListener((notification) => {
    const data = (notification.request.content.data ?? {}) as Record<string, unknown>;
    const type = typeof data.type === 'string' ? data.type : undefined;
    refreshNotificationTarget(queryClient, type, data);
  });
}
