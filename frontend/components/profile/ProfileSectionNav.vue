<template>
  <nav
    v-if="visible.length > 1"
    class="sticky -top-4 z-10 -mx-4 mb-6 md:-top-6 border-b border-line bg-white/95 px-2 backdrop-blur md:-mx-6 md:px-4 dark:bg-gray-900/95"
    aria-label="Sections du profil"
  >
    <ul ref="listRef" class="flex items-stretch gap-1 overflow-x-auto [scrollbar-width:none]">
      <li v-for="item in visible" :key="item.id" class="shrink-0">
        <a
          :href="`#${item.id}`"
          :aria-current="active === item.id ? 'location' : undefined"
          :class="[
            'inline-flex whitespace-nowrap border-b-2 px-2 pb-3 pt-3.5 font-display text-sm font-semibold transition-colors',
            'focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary-900',
            active === item.id
              ? 'border-ink text-ink dark:border-white dark:text-white'
              : 'border-transparent text-ink-soft hover:text-ink dark:text-gray-400 dark:hover:text-white',
          ]"
          @click.prevent="go(item.id)"
        >
          {{ item.label }}
        </a>
      </li>
    </ul>
  </nav>
</template>

<script setup lang="ts">
/**
 * Navigation par sections d'une longue page de réglages : n'affiche que les sections présentes
 * dans la page, surligne celle en cours de lecture et y défile au clic.
 */
const props = defineProps<{ items: { id: string; label: string }[] }>()

const visible = ref<{ id: string; label: string }[]>([])
const active = ref<string | null>(null)
let observer: IntersectionObserver | null = null
let timer: ReturnType<typeof setTimeout> | null = null
/** Après un clic, la section choisie reste surlignée pendant le défilement (et en bas de page). */
let lockUntil = 0

function refresh() {
  // Sections réellement affichées, dans l'ordre de la page.
  const found = props.items
    .map((item) => ({ item, el: document.getElementById(item.id) }))
    .filter((x): x is { item: { id: string; label: string }; el: HTMLElement } => !!x.el && x.el.offsetHeight > 0)
  found.sort((a, b) => (a.el.compareDocumentPosition(b.el) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1))
  visible.value = found.map((x) => x.item)
  observer?.disconnect()
  observer = new IntersectionObserver(
    (entries) => {
      const shown = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)
      if (Date.now() < lockUntil) return
      if (shown[0]) active.value = shown[0].target.id
    },
    { rootMargin: '-15% 0px -70% 0px' },
  )
  for (const item of visible.value) {
    const el = document.getElementById(item.id)
    if (el) observer.observe(el)
  }
  if (!active.value) active.value = visible.value[0]?.id ?? null
}

function go(id: string) {
  active.value = id
  // Verrou levé à la fin du défilement (scrollend), avec une limite de sécurité.
  lockUntil = Date.now() + 3000
  document.addEventListener('scrollend', () => { lockUntil = Date.now() + 150 }, { capture: true, once: true })
  document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

const listRef = ref<HTMLElement | null>(null)
/** Sur mobile, garde l'entrée active visible dans la barre qui défile horizontalement. */
watch(active, (id) => {
  const list = listRef.value
  const link = id ? list?.querySelector<HTMLElement>(`a[href="#${id}"]`) : null
  if (!list || !link) return
  const target = link.offsetLeft - (list.clientWidth - link.offsetWidth) / 2
  list.scrollTo({ left: Math.max(0, target), behavior: 'smooth' })
})

onMounted(() => {
  // Les sections dépendent du profil chargé : on relit la page quand elle s'est remplie.
  void nextTick(refresh)
  timer = setTimeout(refresh, 1200)
})
watch(() => props.items.map((i) => i.id).join(), () => { void nextTick(refresh) })
onBeforeUnmount(() => {
  observer?.disconnect()
  if (timer) clearTimeout(timer)
})
defineExpose({ refresh })
</script>
