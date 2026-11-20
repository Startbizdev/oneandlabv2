/**
 * v-reveal : fondu léger à l'entrée dans l'écran (site public).
 * `v-reveal` ou `v-reveal="120"` (délai en ms).
 * Un élément s'affiche dès qu'il est dans l'écran OU déjà dépassé (saut d'ancre, retour, défilement rapide) :
 * rien ne peut rester masqué. En SSR et sans JS, rien n'est masqué.
 */
export default defineNuxtPlugin((nuxtApp) => {
  const pending = new Set<HTMLElement>();
  let scheduled = false;

  function revealVisible() {
    scheduled = false;
    const limit = window.innerHeight * 0.92;
    for (const el of pending) {
      if (el.getBoundingClientRect().top < limit) {
        el.classList.add('reveal-in');
        pending.delete(el);
      }
    }
    if (!pending.size) stopListening();
  }

  // Minuteur et non requestAnimationFrame : rAF est suspendu dans un onglet caché ou certains robots,
  // ce qui laissait des sections invisibles.
  function schedule() {
    if (scheduled) return;
    scheduled = true;
    window.setTimeout(revealVisible, 50);
  }

  let listening = false;
  function startListening() {
    if (listening) return;
    listening = true;
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
  }
  function stopListening() {
    if (!listening) return;
    listening = false;
    window.removeEventListener('scroll', schedule);
    window.removeEventListener('resize', schedule);
  }

  nuxtApp.vueApp.directive<HTMLElement, number | undefined>('reveal', {
    getSSRProps: () => ({}),
    mounted(el, binding) {
      // Déjà visible au chargement : pas d'animation (pas de flash du haut de page).
      if (el.getBoundingClientRect().top < window.innerHeight * 0.92) return;
      if (binding.value) el.style.setProperty('--reveal-delay', `${binding.value}ms`);
      el.classList.add('reveal-armed');
      pending.add(el);
      startListening();
    },
    unmounted(el) {
      pending.delete(el);
    },
  });
});
