import type { SeoEditorialArticle } from '../../types'
import aixEnProvence from './aix-en-provence'
import aubagne from './aubagne'
import marseille from './marseille'
import martigues from './martigues'
import paris from './paris'

// Imports explicites : import.meta.glob n'existe que dans Vite, pas dans le serveur Nitro (sitemap).
export const labCityArticles: SeoEditorialArticle[] = [
  aixEnProvence,
  aubagne,
  marseille,
  martigues,
  paris,
]

export function getLabCityArticle(slug: string): SeoEditorialArticle | null {
  const needle = slug.trim().toLowerCase()
  return (
    labCityArticles.find((article) => {
      const match = article.path.match(/^\/laboratoire\/ville\/([^/]+)$/)
      return match?.[1]?.toLowerCase() === needle
    }) ?? null
  )
}

export function listLabCitySlugs(): string[] {
  return labCityArticles
    .map((article) => article.path.match(/^\/laboratoire\/ville\/([^/]+)$/)?.[1])
    .filter((slug): slug is string => Boolean(slug))
}
