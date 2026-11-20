import type { SeoEditorialArticle } from '../types'
import home from './home'
import infirmiers from './infirmiers'
import laboratoires from './laboratoires'
import pourLesInfirmiers from './pour-les-infirmiers'
import pourLesInfirmiersTarifs from './pour-les-infirmiers-tarifs'
import pourLesLaboratoires from './pour-les-laboratoires'
import pourLesLaboratoiresTarifs from './pour-les-laboratoires-tarifs'
import pourLesPatients from './pour-les-patients'
import pourLesProfessionnels from './pour-les-professionnels'
import priseDeSangADomicile from './prise-de-sang-a-domicile'
import soinsInfirmiersADomicile from './soins-infirmiers-a-domicile'

/**
 * Registre des articles marketing rédigés.
 * Chaque page importe son module et s’enregistre ici une fois le fichier créé.
 */
// Imports explicites : import.meta.glob n'existe que dans Vite, pas dans le serveur Nitro (sitemap).
export const seoStaticPages: SeoEditorialArticle[] = [
  home,
  infirmiers,
  laboratoires,
  pourLesInfirmiers,
  pourLesInfirmiersTarifs,
  pourLesLaboratoires,
  pourLesLaboratoiresTarifs,
  pourLesPatients,
  pourLesProfessionnels,
  priseDeSangADomicile,
  soinsInfirmiersADomicile,
]

export function getSeoStaticPage(path: string): SeoEditorialArticle | null {
  const normalized = path.startsWith('/') ? path : `/${path}`
  return seoStaticPages.find((page) => page.path === normalized) ?? null
}

export function listSeoStaticPaths(): string[] {
  return seoStaticPages.map((page) => page.path)
}
