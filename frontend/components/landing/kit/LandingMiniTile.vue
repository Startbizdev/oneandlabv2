<template>
  <component
    :is="to ? NuxtLink : 'div'"
    :to="to"
    class="group flex min-h-[150px] flex-col rounded-[18px] p-4 transition-colors duration-200"
    :class="[toneClass, to ? 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-900' : '']"
  >
    <span class="flex size-10 items-center justify-center rounded-full bg-white text-ink" aria-hidden="true">
      <UIcon :name="icon" class="size-4" />
    </span>
    <span class="mt-auto pt-6">
      <span class="block text-sm font-semibold leading-snug text-ink">{{ title }}</span>
      <span v-if="description" class="mt-1 block text-xs leading-snug text-ink-soft">{{ description }}</span>
    </span>
  </component>
</template>

<script setup lang="ts">
import { NuxtLink } from '#components';

/** Petite tuile de grille (référence « bento ») : icône en rond blanc en haut, libellé en bas. */
const props = withDefaults(
  defineProps<{ icon: string; title: string; description?: string; to?: string; tone?: 'mist' | 'mint' | 'lilac' }>(),
  { tone: 'mist' },
);
const toneClass = computed(() => ({
  mist: 'bg-mist hover:bg-[#eaefed]',
  mint: 'bg-mint hover:bg-primary-100',
  lilac: 'bg-lilac hover:bg-[#dde2f5]',
}[props.tone]));
</script>
