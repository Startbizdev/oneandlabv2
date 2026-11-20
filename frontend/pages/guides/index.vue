<template>
  <div>
    <section class="mx-auto max-w-[1600px] px-4 pb-8 pt-8 sm:px-6 lg:px-10 lg:pt-14">
      <h1 class="text-[clamp(2rem,4vw,3.25rem)] font-medium leading-[1.08] tracking-[-0.035em] text-ink">Guides pratiques : prise de sang et soins à domicile</h1>
      <p class="mt-5 max-w-[60ch] text-base leading-relaxed text-ink-soft sm:text-lg">Prix et remboursement, ordonnance, jeûne, résultats : les réponses aux questions qu’on se pose avant un soin à domicile, avec leurs sources.</p>
    </section>

    <section class="mx-auto max-w-[1600px] px-4 pb-20 sm:px-6 lg:px-10">
      <ul v-if="seoGuides.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <li v-for="(guide, i) in seoGuides" :key="guide.path" class="flex">
          <NuxtLink :to="guide.path" class="group flex w-full flex-col justify-between gap-6 rounded-[20px] p-5 transition-colors" :class="tones[i % tones.length]">
            <span class="flex size-10 items-center justify-center rounded-full bg-white text-ink" aria-hidden="true"><UIcon name="i-lucide-book-open" class="size-4" /></span>
            <span>
              <span class="block text-base font-semibold leading-snug text-ink">{{ guideHeading(guide) }}</span>
              <span class="mt-1.5 block text-sm leading-snug text-ink-soft">{{ guide.description }}</span>
              <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-ink">Lire le guide<UIcon name="i-lucide-arrow-right" class="size-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" /></span>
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

const tones = ['bg-mint hover:bg-primary-100', 'bg-mist hover:bg-line', 'bg-lilac hover:bg-[#dde2f5]', 'bg-mist hover:bg-line']

useLandingSeo({
  title: 'Guides : prise de sang et soins à domicile | Cary',
  description: 'Prix et remboursement, ordonnance, jeûne, délai des résultats : nos guides sourcés pour préparer une prise de sang ou un soin à domicile.',
  path: '/guides',
  breadcrumbs: [{ name: 'Accueil', path: '/' }],
})
</script>
