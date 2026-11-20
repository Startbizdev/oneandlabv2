import type { SeoEditorialArticle } from '../types'
import ordonnance from './ordonnance-prise-de-sang-a-domicile'
import prixRemboursement from './prise-de-sang-a-domicile-prix-remboursement'
import aJeun from './prise-de-sang-a-jeun'
import resultats from './resultats-prise-de-sang-delai'

/**
 * Guides pratiques (contenus sourcés : Ameli, Légifrance, Service-public…).
 * Imports explicites : import.meta.glob n'existe pas côté serveur Nitro (sitemap).
 */
export const seoGuides: SeoEditorialArticle[] = [prixRemboursement, ordonnance, aJeun, resultats]

/** Libellé court d'un guide : son titre sans « | Cary ». */
export function guideHeading(article: SeoEditorialArticle): string {
  return article.title.replace(/\s*\|\s*Cary\s*$/, '')
}

export function getGuide(slug: string): SeoEditorialArticle | null {
  const path = `/guides/${slug.trim().toLowerCase()}`
  return seoGuides.find((article) => article.path === path) ?? null
}

export function listGuidePaths(): string[] {
  return seoGuides.map((article) => article.path)
}
