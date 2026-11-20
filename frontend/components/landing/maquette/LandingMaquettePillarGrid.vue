<template>
  <section class="px-4 py-20 sm:px-6 lg:px-10 lg:py-28" :class="sectionClass">
    <div class="mx-auto max-w-[1600px]">
      <div v-reveal>
        <LandingStatement :parts="statementParts(title, items[0]?.icon)" />
        <p v-if="subtitle" class="mx-auto mt-5 max-w-[46ch] text-center text-xs leading-relaxed text-ink-faint">{{ subtitle }}</p>
      </div>
      <div class="mt-14 grid grid-flow-dense grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-4">
        <div
          v-if="images[0]"
          v-reveal
          class="relative col-span-2 min-h-[240px] overflow-hidden rounded-[18px] sm:min-h-[300px] lg:row-span-2"
        >
          <img :src="images[0]" alt="" class="absolute inset-0 size-full object-cover" loading="lazy" width="900" height="900" />
          <span v-if="eyebrow" class="absolute left-3 top-3 inline-flex items-center gap-2 rounded-full bg-white/95 px-3 py-1.5 text-xs font-medium text-ink backdrop-blur">
            <span class="size-1.5 rounded-full bg-primary-500" aria-hidden="true" />{{ eyebrow }}
          </span>
        </div>
        <LandingMiniTile
          v-for="(item, i) in items"
          :key="i"
          v-reveal="(i % 4) * 70"
          class="min-h-[150px] sm:min-h-[190px]"
          :icon="item.icon"
          :title="item.title"
          :description="item.description"
          :tone="i === 1 ? 'mint' : i === 4 ? 'lilac' : 'mist'"
        />
        <div v-if="images[1] && secondImageFillsRow" v-reveal class="relative min-h-[150px] overflow-hidden rounded-[18px] sm:min-h-[190px]">
          <img :src="images[1]" alt="" class="absolute inset-0 size-full object-cover" loading="lazy" width="700" height="700" />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { statementParts } from '~/composables/useStatementParts';

const props = withDefaults(
  defineProps<{
    eyebrow?: string;
    title: string;
    subtitle?: string;
    items: { icon: string; title: string; description: string }[];
    /** Photos de la grille (0 = grande tuile, 1 = petite tuile en fin de grille). */
    images?: string[];
    columns?: 2 | 3 | 4;
    sectionClass?: string;
  }>(),
  {
    images: () => [],
    columns: 3,
    sectionClass: '',
  },
);

/**
 * Grande photo = 4 cases (2×2) sur 4 colonnes : la petite photo n'est ajoutée que si elle termine
 * la dernière ligne (sinon elle resterait seule sur une ligne à moitié vide).
 */
const secondImageFillsRow = computed(() => {
  const used = (props.images[0] ? 4 : 0) + props.items.length;
  return (used + 1) % 4 === 0;
});
</script>
