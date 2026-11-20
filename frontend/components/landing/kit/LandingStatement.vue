<template>
  <component :is="as" class="mx-auto max-w-[24ch] text-center text-[clamp(1.75rem,3.3vw,2.875rem)] font-normal leading-[1.22] tracking-[-0.025em] sm:max-w-[26ch]">
    <template v-for="(part, i) in parts" :key="i">
      <span
        v-if="part.icon"
        class="mx-[0.2em] inline-flex size-[1.15em] translate-y-[-0.06em] items-center justify-center rounded-full align-middle"
        :class="part.tone === 'lilac' ? 'bg-lilac' : part.tone === 'sun' ? 'bg-[#fdf3c4]' : 'bg-mint'"
        aria-hidden="true"
      ><UIcon :name="part.icon" class="size-[0.55em] text-ink" /></span>
      <span :class="part.strong ? 'whitespace-nowrap text-ink' : 'text-[#c4cbc9]'">{{ part.text }}</span>
    </template>
  </component>
</template>

<script setup lang="ts">
/** Phrase d'introduction de section : mots gris clair, mots-clés en encre, petites icônes dans le texte. */
withDefaults(
  defineProps<{
    parts: Array<{ text: string; strong?: boolean; icon?: string; tone?: 'mint' | 'lilac' | 'sun' }>;
    as?: 'h2' | 'p';
  }>(),
  { as: 'h2' },
);
</script>
