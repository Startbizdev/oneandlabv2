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

  async function refreshUnreadCount(): Promise<void> {
    try {
      const res = await apiFetch<{ success: boolean; data?: { count?: number } }>('/notifications/unread?count=1', {
        method: 'GET',
      });
      if (res?.success && typeof res.data?.count === 'number') serverUnread.value = res.data.count;
    } catch {
      // Badge sur la liste chargée en attendant le prochain passage.
    }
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

  return { unreadCount, refreshUnreadCount, markAllRead };
}
