<template>
  <section :id="sectionId" class="scroll-mt-24 px-4 py-20 sm:px-6 lg:px-10 lg:py-28" :class="sectionClass">
    <div class="mx-auto max-w-[1600px]">
      <div v-reveal>
        <LandingStatement :parts="statementParts(headingLines.join(' '), cards[0]?.icon)" />
        <p class="mx-auto mt-5 max-w-[52ch] text-center text-xs leading-relaxed text-ink-faint">{{ intro }}</p>
      </div>
      <div class="mt-14 grid grid-cols-2 gap-2 sm:gap-3" :class="image ? 'lg:grid-cols-4' : 'lg:grid-cols-3'">
        <div v-if="image" v-reveal class="relative col-span-2 min-h-[220px] overflow-hidden rounded-[18px] sm:min-h-[260px] lg:col-span-1">
          <img :src="image" alt="" class="absolute inset-0 size-full object-cover" loading="lazy" width="700" height="900" />
          <span class="absolute left-3 top-3 inline-flex items-center gap-2 rounded-full bg-white/95 px-3 py-1.5 text-xs font-medium text-ink backdrop-blur">
            <span class="size-1.5 rounded-full bg-primary-500" aria-hidden="true" />{{ eyebrow }}
          </span>
        </div>
        <LandingMiniTile
          v-for="(card, i) in cards"
          :key="i"
          v-reveal="i * 80"
          class="min-h-[160px] sm:min-h-[260px]"
          :icon="card.icon"
          :title="card.title"
          :description="card.body"
          :tone="card.highlight ? 'mint' : 'mist'"
        />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { statementParts } from '~/composables/useStatementParts';

withDefaults(
  defineProps<{
    sectionId?: string;
    sectionClass?: string;
    eyebrow: string;
    headingLines: string[];
    intro: string;
    /** Photo en tête de la rangée d'étapes. */
    image?: string;
    cards: Array<{
      highlight?: boolean;
      icon: string;
      title: string;
      body: string;
    }>;
  }>(),
  {
    sectionClass: '',
  },
);
</script>
