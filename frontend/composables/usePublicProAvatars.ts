/**
 * Photos de vrais professionnels Cary (annuaire public, profils avec photo) pour la preuve sociale du site public.
 * Chargées côté navigateur après affichage : aucun impact sur le rendu serveur. Aucune photo → liste vide (pas d'image fictive).
 */
export function usePublicProAvatars(max = 4) {
  const avatars = useState<string[]>('public-pro-avatars', () => []);
  const config = useRuntimeConfig();

  onMounted(async () => {
    if (avatars.value.length) return;
    try {
      const base = String(config.public.apiBase || '/api').replace(/\/$/, '');
      const res = await $fetch<{ success: boolean; data?: Array<{ profile_image_url?: string | null }> }>(`${base}/public/nurses`, {
        query: { limit: 24, page: 1 },
        timeout: 8000,
      });
      const urls = (res.data ?? [])
        .map((p) => (typeof p.profile_image_url === 'string' ? p.profile_image_url.trim() : ''))
        .filter((u) => u !== '');
      avatars.value = [...new Set(urls)].slice(0, max);
    } catch {
      avatars.value = [];
    }
  });

  return avatars;
}
