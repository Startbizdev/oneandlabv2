import { IOS_APP_STORE_ID, IOS_APP_STORE_URL } from '../../utils/app-banner'

type AppStoreEntry = {
  'im:rating'?: { label: string }
  author?: { name?: { label: string } }
  title?: { label: string }
  content?: { label: string }
  updated?: { label: string }
}

/**
 * Avis réels pour le site vitrine : avis patients Cary (backend, avis visibles) + avis App Store (flux public Apple).
 * Mis en cache 6 h ; une source indisponible renvoie simplement une liste vide pour elle.
 */
/** Un appel Apple peut échouer ponctuellement : une seconde tentative avant d'abandonner. */
async function withRetry<T>(fn: () => Promise<T>): Promise<T | null> {
  try {
    return await fn()
  } catch {
    try {
      return await fn()
    } catch {
      return null
    }
  }
}

type AvisPayload = {
  cary: { stats: { average: number; total: number }; items: unknown[] }
  appStore: { url: string; average: number; total: number; items: unknown[] }
}

const CACHE_MS = 6 * 60 * 60 * 1000
/** Dernière réponse contenant des avis (resservie si une source est momentanément indisponible). */
let lastGood: { at: number; value: AvisPayload } | null = null

export default defineEventHandler(async (): Promise<AvisPayload> => {
  if (lastGood && Date.now() - lastGood.at < CACHE_MS) return lastGood.value
  const fresh = await loadAvis()
  if (fresh.cary.items.length > 0 || fresh.appStore.items.length > 0) {
    lastGood = { at: Date.now(), value: fresh }
    return fresh
  }
  return lastGood?.value ?? fresh
})

async function loadAvis(): Promise<AvisPayload> {
  const config = useRuntimeConfig()
  const base = String(config.apiInternalBase || 'http://127.0.0.1:8888/api').replace(/\/$/, '')

  const [cary, rss, lookup] = await Promise.all([
    $fetch<{ success?: boolean; data?: { stats: { average: number; total: number }; items: Array<Record<string, unknown>> } }>(
      `${base}/public/reviews`, { query: { limit: 12 }, timeout: 8000 },
    ).catch(() => null),
    withRetry(() => $fetch<{ feed?: { entry?: AppStoreEntry | AppStoreEntry[] } }>(
      `https://itunes.apple.com/fr/rss/customerreviews/id=${IOS_APP_STORE_ID}/sortBy=mostRecent/json`, { timeout: 8000, parseResponse: (txt: string) => JSON.parse(txt) },
    )),
    $fetch<{ results?: Array<{ averageUserRating?: number; userRatingCount?: number }> }>(
      'https://itunes.apple.com/lookup', { query: { id: IOS_APP_STORE_ID, country: 'fr' }, timeout: 8000, parseResponse: (txt: string) => JSON.parse(txt) },
    ).catch(() => null),
  ])

  const rawEntries = rss?.feed?.entry
  const entries = (Array.isArray(rawEntries) ? rawEntries : rawEntries ? [rawEntries] : []).filter((e) => e['im:rating'])

  return {
    cary: cary?.success && cary.data ? cary.data : { stats: { average: 0, total: 0 }, items: [] },
    appStore: {
      url: IOS_APP_STORE_URL,
      average: Math.round((lookup?.results?.[0]?.averageUserRating ?? 0) * 10) / 10,
      total: lookup?.results?.[0]?.userRatingCount ?? 0,
      items: entries.slice(0, 8).map((e) => ({
        rating: Number(e['im:rating']?.label ?? 0),
        name: e.author?.name?.label ?? '',
        title: e.title?.label ?? '',
        comment: (e.content?.label ?? '').trim(),
        date: (e.updated?.label ?? '').slice(0, 10),
      })).filter((e) => e.rating >= 4 && e.comment !== ''),
    },
  }
}
