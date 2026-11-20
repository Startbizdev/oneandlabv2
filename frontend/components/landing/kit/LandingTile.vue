<template>
  <component
    :is="to ? NuxtLinkComp : 'article'"
    :to="to"
    class="group flex flex-col rounded-[22px] p-6 transition-[background-color,transform] duration-300 sm:p-7"
    :class="[toneClass, to ? 'hover:-translate-y-0.5' : '']"
  >
    <span v-if="icon" class="flex size-11 items-center justify-center rounded-full bg-white text-ink shadow-[0_1px_2px_rgb(15_31_29/0.06)]" aria-hidden="true">
      <UIcon :name="icon" class="size-5" />
    </span>
    <span v-if="index" class="text-sm font-medium tabular-nums text-ink-faint">{{ index }}</span>
    <h3 class="text-lg font-semibold leading-snug tracking-[-0.01em] text-ink" :class="icon || index ? 'mt-auto pt-10' : ''">{{ title }}</h3>
    <p v-if="description" class="mt-2 text-[0.9375rem] leading-relaxed text-ink-soft">{{ description }}</p>
    <span v-if="cta" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-ink">
      {{ cta }}<UIcon name="i-lucide-arrow-right" class="size-4 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
    </span>
    <slot />
  </component>
</template>

<script setup lang="ts">
import { NuxtLink } from '#components';

/** Tuile du site public (grille bento) : fond doux, icône dans un rond blanc, titre en bas. */
const props = withDefaults(
  defineProps<{
    title: string;
    description?: string;
    icon?: string;
    index?: string;
    cta?: string;
    to?: string;
    tone?: 'mist' | 'mint' | 'lilac' | 'white';
  }>(),
  { tone: 'mist' },
);

const NuxtLinkComp = NuxtLink;
const toneClass = computed(() => ({
  mist: 'bg-mist hover:bg-[#ebf0ee]',
  mint: 'bg-mint',
  lilac: 'bg-lilac',
  white: 'bg-white ring-1 ring-line',
}[props.tone]));
</script>
