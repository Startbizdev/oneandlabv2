<template>
  <div>
    <section class="mx-auto max-w-[1600px] px-4 pb-8 pt-8 sm:px-6 lg:px-10 lg:pt-14">
      <h1 class="text-[clamp(2rem,4vw,3.25rem)] font-medium leading-[1.08] tracking-[-0.035em] text-ink">Guides pratiques : prise de sang et soins à domicile</h1>
      <p class="mt-5 max-w-[60ch] text-base leading-relaxed text-ink-soft sm:text-lg">Prix et remboursement, ordonnance, jeûne, résultats : les réponses aux questions qu’on se pose avant un soin à domicile, avec leurs sources.</p>
    </section>

    <section class="mx-auto max-w-[1600px] px-4 pb-20 sm:px-6 lg:px-10">
      <ul v-if="seoGuides.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <li v-for="guide in seoGuides" :key="guide.path" class="flex">
          <NuxtLink :to="guide.path" class="group flex w-full flex-col overflow-hidden rounded-[20px] bg-mist transition-colors hover:bg-line">
            <span class="relative block aspect-[4/3] overflow-hidden">
              <img v-if="guide.image" :src="guide.image" alt="" class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03]" width="600" height="450" />
              <span v-if="guide.category" class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-medium text-ink">{{ guide.category }}</span>
            </span>
            <span class="flex flex-1 flex-col p-5">
              <h2 class="text-base font-semibold leading-snug text-ink">{{ guideHeading(guide) }}</h2>
              <span class="mt-2 line-clamp-3 text-sm leading-snug text-ink-soft">{{ guide.description }}</span>
              <span class="mt-auto inline-flex items-center gap-1.5 pt-5 text-sm font-semibold text-ink">Lire le guide<UIcon name="i-lucide-arrow-right" class="size-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" /></span>
            </span>
          </NuxtLink>
        </li>
      </ul>
    </section>
  </div>
</template>

<script setup lang="ts">
import { guideHeading, seoGuides } from '~/seo/guides'

definePageMeta({ layout: 'default' })


useLandingSeo({
  title: 'Guides : prise de sang et soins à domicile | Cary',
  description: 'Prix et remboursement, ordonnance, jeûne, délai des résultats : nos guides sourcés pour préparer une prise de sang ou un soin à domicile.',
  path: '/guides',
  breadcrumbs: [{ name: 'Accueil', path: '/' }],
})
</script>
