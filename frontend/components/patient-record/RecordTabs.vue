<template>
  <div
    ref="strip"
    class="flex items-stretch gap-1 overflow-x-auto border-b border-line px-2 [scrollbar-width:none] sm:px-3"
    :style="fadeStyle"
    role="tablist"
    :aria-label="label"
    @scroll.passive="measure"
  >
    <button
      v-for="tab in mainTabs"
      :key="tab.id"
      :data-tab="tab.id"
      type="button"
      role="tab"
      :aria-selected="active === tab.id"
      :class="tabClass(active === tab.id)"
      @click="select(tab.id)"
    >
      {{ tab.label }}
      <span v-if="tab.count != null" :class="countClass(active === tab.id)">{{ tab.count }}</span>
    </button>

    <UDropdownMenu v-if="moreTabs.length" :items="moreItems" :content="{ align: 'start' }">
      <button type="button" role="tab" :aria-selected="activeIsMore" :class="tabClass(activeIsMore)">
        {{ activeIsMore ? activeMoreLabel : 'Plus' }}
        <UIcon name="i-lucide-chevron-down" class="size-4" />
      </button>
    </UDropdownMenu>
  </div>
</template>

<script setup lang="ts">
import type { RecordTab } from '~/utils/patient-record'

/** Onglets d'une fiche : les principaux sur la barre, les autres dans « Plus ». Défile sur petit écran. */

const props = defineProps<{ tabs: RecordTab[]; label?: string }>()
const active = defineModel<string>({ required: true })

const mainTabs = computed(() => props.tabs.filter((t) => !t.more))
const moreTabs = computed(() => props.tabs.filter((t) => t.more))
const activeIsMore = computed(() => moreTabs.value.some((t) => t.id === active.value))
const activeMoreLabel = computed(() => moreTabs.value.find((t) => t.id === active.value)?.label ?? 'Plus')
const moreItems = computed(() =>
  moreTabs.value.map((t) => ({
    label: t.count != null ? `${t.label} (${t.count})` : t.label,
    onSelect: () => select(t.id),
  })),
)

function select(id: string) {
  active.value = id
}

// Petit écran : fondu sur le bord qui cache des onglets, et onglet actif ramené dans la vue.
const strip = ref<HTMLElement | null>(null)
const hiddenLeft = ref(false)
const hiddenRight = ref(false)

function measure() {
  const el = strip.value
  if (!el) return
  hiddenLeft.value = el.scrollLeft > 2
  hiddenRight.value = el.scrollLeft + el.clientWidth < el.scrollWidth - 2
}

const fadeStyle = computed(() => {
  if (!hiddenLeft.value && !hiddenRight.value) return undefined
  const left = hiddenLeft.value ? 'transparent 0, #000 32px' : '#000 0'
  const right = hiddenRight.value ? '#000 calc(100% - 40px), transparent 100%' : '#000 100%'
  const mask = `linear-gradient(to right, ${left}, ${right})`
  return { maskImage: mask, WebkitMaskImage: mask }
})

let observer: ResizeObserver | null = null
onMounted(() => {
  measure()
  if (strip.value && typeof ResizeObserver !== 'undefined') {
    observer = new ResizeObserver(measure)
    observer.observe(strip.value)
  }
})
onBeforeUnmount(() => observer?.disconnect())

watch(active, async (id) => {
  await nextTick()
  const tab = strip.value?.querySelector<HTMLElement>(`[data-tab="${CSS.escape(id)}"]`)
  tab?.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' })
})

function tabClass(selected: boolean) {
  return [
    'inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 px-2 pb-3 pt-3.5 text-sm font-medium transition-colors',
    'focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary-700',
    selected
      ? 'border-primary-500 text-primary-800 dark:text-primary-300'
      : 'border-transparent text-ink-soft hover:text-gray-900 dark:text-gray-400 dark:hover:text-white',
  ]
}

function countClass(selected: boolean) {
  return [
    'rounded-md px-1.5 text-xs leading-[18px] tabular-nums',
    selected ? 'bg-primary-50 text-primary-800 dark:bg-primary-950 dark:text-primary-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300',
  ]
}
</script>
