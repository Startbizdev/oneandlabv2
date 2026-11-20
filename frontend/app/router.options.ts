import type { RouterConfig } from '@nuxt/schema'

/**
 * Changement de page : on arrive directement en haut (pas d'animation de remontée).
 * Ancre (#tarifs, #faq…) : défilement fluide sur la même page, sous l'en-tête collant.
 * Retour arrière : position précédente restaurée une fois la page affichée (sinon la page est trop courte).
 */
export default <RouterConfig>{
  scrollBehavior(to, from, savedPosition) {
    const nuxtApp = useNuxtApp()
    const afterRender = <T>(position: T) =>
      new Promise<T>((resolve) => {
        nuxtApp.hooks.hookOnce('page:finish', () => {
          requestAnimationFrame(() => resolve(position))
        })
      })

    if (savedPosition) return afterRender(savedPosition)
    if (to.hash) {
      const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
      const position = { el: to.hash, top: 96, behavior: (reduceMotion || to.path !== from.path ? 'auto' : 'smooth') as ScrollBehavior }
      return to.path === from.path ? position : afterRender(position)
    }
    if (to.path === from.path) return false
    return { top: 0, left: 0 }
  },
}
