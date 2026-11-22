import * as Notifications from 'expo-notifications';
import { router, useSegments } from 'expo-router';
import { useEffect, useRef } from 'react';
import { canShowReceiveTab } from '@oneandlab/shared-utils';
import { pharmacyModuleFlagsQueryOptions } from '@/features/pharmacy-orders/hooks/pharmacy-module-flags-query';
import { queryClient } from '@/lib/query-client';
import { useAuthStore } from '@/store/auth-store';
import { markNotificationRead } from '../api/notifications.service';
import { refreshNotificationTarget } from '../lib/notification-target-cache';
import { resolveNotificationNavigation } from '../utils/notification-navigation';
import { pushDataToAppNotification } from '../utils/push-notification-data';

async function pharmacyCanReceiveFor(userId: string): Promise<boolean> {
  try {
    const flags = await queryClient.fetchQuery(pharmacyModuleFlagsQueryOptions(userId));
    return canShowReceiveTab(flags);
  } catch (error: unknown) {
    console.warn('[notifications] droits pharmacie indisponibles', error);
    return false;
  }
}

/**
 * Appui sur une notification push (appli ouverte, en arrière-plan ou fermée).
 * `useLastNotificationResponse` couvre aussi le lancement à froid, où l'appui arrive avant les écouteurs.
 * On attend la session restaurée et l'arrivée dans l'espace du rôle (sinon la redirection d'accueil
 * remplacerait l'écran ouvert), puis on rafraîchit la cible avant d'y aller.
 */
export function useNotificationTapNavigation() {
  const response = Notifications.useLastNotificationResponse();
  const isHydrated = useAuthStore((s) => s.isHydrated);
  const user = useAuthStore((s) => s.user);
  const segments = useSegments();
  const inRoleArea = segments.length > 0 && segments[0] !== '(auth)' && String(segments[0]).startsWith('(');
  const handled = useRef<Set<string>>(new Set());

  useEffect(() => {
    if (!response || !isHydrated || !user || !inRoleArea) return;
    if (response.actionIdentifier !== Notifications.DEFAULT_ACTION_IDENTIFIER) return;
    const key = response.notification.request.identifier;
    if (handled.current.has(key)) return;
    handled.current.add(key);
    // Une même réponse ne doit pas rouvrir l'écran au prochain lancement.
    try {
      Notifications.clearLastNotificationResponse();
    } catch {
      // API absente sur certaines plateformes : la déduplication par identifiant suffit.
    }

    const data = (response.notification.request.content.data ?? {}) as Record<string, unknown>;
    const notif = pushDataToAppNotification(data);
    refreshNotificationTarget(queryClient, notif.type, data);
    if (notif.id) void markNotificationRead(notif.id).catch(() => undefined);

    void (async () => {
      const pharmacyCanReceive = user.role === 'pro' ? await pharmacyCanReceiveFor(user.id) : false;
      const href = resolveNotificationNavigation(notif, user.role, { pharmacyCanReceive });
      if (href) router.push(href);
    })();
  }, [response, isHydrated, user, inRoleArea]);
}
