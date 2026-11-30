import { apiFetch } from '~/utils/api';

type BellNotification = { id?: string | number; read_at?: string | null };

/**
 * Cloche (layouts dashboard / patient, header landing) : la liste n'affiche que les 10 dernières,
 * mais le badge et « tout lire » portent sur toutes les notifications non lues (même API que le mobile).
 */
export function useBellUnread() {
  const notifications = useState<BellNotification[]>('notifications.list', () => []);
  /** Total serveur (null tant qu'il n'est pas connu : repli sur la liste chargée). */
  const serverUnread = useState<number | null>('notifications.unreadTotal', () => null);

  const unreadCount = computed(() => {
    const local = notifications.value.filter((n) => !n.read_at).length;
    return serverUnread.value === null ? local : Math.max(serverUnread.value, local);
  });

  /** Rafraîchit le total non lu ; renvoie le nouveau total (null si indisponible). */
  async function refreshUnreadCount(): Promise<number | null> {
    try {
      const res = await apiFetch<{ success: boolean; data?: { count?: number } }>('/notifications/unread?count=1', {
        method: 'GET',
      });
      if (res?.success && typeof res.data?.count === 'number') {
        serverUnread.value = res.data.count;
        return res.data.count;
      }
    } catch {
      // Badge sur la liste chargée en attendant le prochain passage.
    }
    return null;
  }

  /**
   * Passage de polling léger : on lit d'abord le total non lu (requête minuscule) et on ne recharge
   * la liste que si ce total a changé ou si elle n'a jamais été chargée.
   */
  async function unreadChangedSinceLastPoll(): Promise<boolean> {
    const before = serverUnread.value;
    const after = await refreshUnreadCount();
    return before === null || after === null || after !== before || notifications.value.length === 0;
  }

  /** Marque toutes les notifications comme lues, y compris celles hors des 10 affichées. */
  async function markAllRead(): Promise<void> {
    if (unreadCount.value === 0) return;
    const now = new Date().toISOString();
    const previous = notifications.value;
    const previousTotal = serverUnread.value;
    notifications.value = previous.map((n) => (n.read_at ? n : { ...n, read_at: now }));
    serverUnread.value = 0;
    try {
      const res = await apiFetch<{ success: boolean }>('/notifications/read-all', { method: 'PUT' });
      if (!res?.success) throw new Error('read-all');
    } catch {
      notifications.value = previous;
      serverUnread.value = previousTotal;
    }
  }

  return { unreadCount, refreshUnreadCount, unreadChangedSinceLastPoll, markAllRead };
}
