<template>
  <section
    v-if="article"
    class="seo-editorial border-t border-line py-14 lg:py-16"
    aria-label="Informations complémentaires"
  >
    <div class="px-5 sm:px-6 lg:px-10">
      <article>
        <header v-if="showIntro" class="mb-8">
          <LandingEyebrow class="mb-5">À propos</LandingEyebrow>
          <h2 class="text-2xl font-medium leading-tight tracking-[-0.02em] text-ink">
            {{ introTitle }}
          </h2>
        </header>
        <div class="space-y-8">
          <div v-for="(section, index) in article.sections" :key="index">
            <h2
              class="mb-2 text-base font-semibold leading-snug text-ink"
            >
              {{ section.title }}
            </h2>
            <p
              v-for="(paragraph, pIndex) in section.paragraphs"
              :key="pIndex"
              class="mb-2 text-[13px] leading-relaxed text-ink-soft last:mb-0"
            >
              {{ paragraph }}
            </p>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { SeoEditorialArticle } from '~/seo/types'

const props = withDefaults(
  defineProps<{
    article: SeoEditorialArticle | null
    showIntro?: boolean
    introTitle?: string
  }>(),
  {
    showIntro: false,
    introTitle: 'Tout savoir avant de réserver',
  },
)
</script>
