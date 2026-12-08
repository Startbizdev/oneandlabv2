<template>
  <div class="min-w-0 space-y-6 sm:space-y-8">
    <AppPageHeader :title="title" :description="description">
      <template v-if="$slots.actions" #actions><slot name="actions" /></template>
    </AppPageHeader>

    <UAlert v-if="error" color="error" variant="subtle" :title="error" />

    <!-- Chiffres clés : tuiles du système commun ; une tuile cliquable mène à la liste filtrée. -->
    <section v-if="loading || statsCards.length" aria-label="Votre activité en chiffres" :aria-busy="loading">
      <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,8.5rem),1fr))] gap-3">
        <template v-if="loading">
          <div v-for="i in 4" :key="i" class="h-[84px] animate-pulse rounded-[18px] bg-mist dark:bg-gray-900" aria-hidden="true" />
          <span class="sr-only" role="status">Chargement des indicateurs</span>
        </template>
        <template v-else>
          <component
            :is="card.to ? NuxtLink : 'div'"
            v-for="card in statsCards"
            :key="card.title"
            v-bind="card.to ? { to: card.to } : {}"
            class="group flex min-w-0 flex-col justify-between rounded-[18px] bg-mist p-4 text-left transition-colors dark:bg-gray-900"
            :class="card.to ? 'hover:bg-[#eaefed] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900 dark:hover:bg-gray-800' : ''"
          >
            <span class="flex items-center justify-between gap-2 text-[13px] text-ink-soft dark:text-gray-400">
              {{ card.title }}
              <UIcon v-if="card.to" name="i-lucide-arrow-up-right" class="size-4 shrink-0 text-ink-faint opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100" aria-hidden="true" />
            </span>
            <span class="mt-1 block font-display text-2xl font-bold tabular-nums text-ink dark:text-white">{{ card.value }}</span>
          </component>
        </template>
      </div>
    </section>

    <div class="grid min-w-0 grid-cols-1 items-start gap-6" :class="$slots.sidebar ? 'xl:grid-cols-[minmax(0,1fr)_18rem]' : ''">
      <div class="min-w-0 space-y-10"><slot name="main" /></div>
      <aside v-if="$slots.sidebar" class="min-w-0 space-y-6" aria-label="Outils de votre espace"><slot name="sidebar" /></aside>
    </div>
  </div>
</template>

<script setup lang="ts">
import { NuxtLink } from '#components'
export interface StatsCard {
  value: string | number
  title: string
  to?: string | null
}

interface Props {
  title: string
  description: string
  loading?: boolean
  error?: string | null
  statsCards: StatsCard[]
}

withDefaults(defineProps<Props>(), {
  loading: false,
  error: null,
})
</script>
