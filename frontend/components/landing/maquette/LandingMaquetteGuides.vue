<template>
  <section v-if="guides.length" id="guides" class="scroll-mt-24 px-4 py-20 sm:px-6 lg:px-10 lg:py-28">
    <div class="mx-auto max-w-[1600px]">
      <div v-reveal class="flex flex-col items-center gap-6">
        <LandingStatement
          :parts="[
            { text: 'Nos guides : ' },
            { text: '', icon: 'i-lucide-book-open', tone: 'lilac' },
            { text: 'tout savoir avant la visite', strong: true },
            { text: '.' },
          ]"
        />
        <p class="max-w-[48ch] text-center text-xs leading-relaxed text-ink-faint">Prix et remboursement, ordonnance, jeûne, résultats : des réponses claires, avec leurs sources officielles.</p>
      </div>

      <ul class="mt-14 grid gap-3 sm:grid-cols-2" :class="guides.length === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-4'">
        <li v-for="(guide, i) in guides" :key="guide.path" v-reveal="(i % 4) * 70" class="flex">
          <NuxtLink :to="guide.path" class="group flex w-full flex-col overflow-hidden rounded-[20px] bg-mist transition-colors hover:bg-line">
            <span class="relative block aspect-[4/3] overflow-hidden">
              <img v-if="guide.image" :src="guide.image" :alt="''" class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03]" loading="lazy" width="600" height="450" />
              <span v-if="guide.category" class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-medium text-ink">{{ guide.category }}</span>
            </span>
            <span class="flex flex-1 flex-col p-5">
              <span class="text-base font-semibold leading-snug text-ink">{{ guideHeading(guide) }}</span>
              <span class="mt-2 line-clamp-3 text-sm leading-snug text-ink-soft">{{ guide.description }}</span>
              <span class="mt-auto inline-flex items-center gap-1.5 pt-5 text-sm font-semibold text-ink">Lire le guide<UIcon name="i-lucide-arrow-right" class="size-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" /></span>
            </span>
          </NuxtLink>
        </li>
      </ul>

      <div v-if="showAllLink" class="mt-8 flex justify-center">
        <NuxtLink to="/guides" class="inline-flex min-h-11 items-center gap-2 rounded-full bg-ink px-5 text-[13px] font-semibold text-white hover:bg-ink/85">
          Tous les guides<UIcon name="i-lucide-arrow-right" class="size-4" aria-hidden="true" />
        </NuxtLink>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { guideHeading, seoGuides } from '~/seo/guides'

/** Section « blog » : les guides pratiques, en cartes avec photo. `exclude` retire le guide en cours de lecture. */
const props = withDefaults(defineProps<{ limit?: number; exclude?: string; showAllLink?: boolean }>(), {
  limit: 4,
  exclude: '',
  showAllLink: true,
})

const guides = computed(() => seoGuides.filter((g) => g.path !== props.exclude).slice(0, props.limit))
</script>
