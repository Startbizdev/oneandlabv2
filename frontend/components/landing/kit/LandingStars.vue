<template>
  <span class="inline-flex gap-0.5" role="img" :aria-label="`${value} sur 5`">
    <svg v-for="i in 5" :key="i" viewBox="0 0 20 20" class="size-4" :class="i <= Math.round(value) ? 'text-amber-400' : 'text-current opacity-25'" fill="currentColor" aria-hidden="true">
      <path d="M10 1.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8L1.5 7.7l5.9-.9L10 1.5z" />
    </svg>
  </span>
</template>

<script setup lang="ts">
/** Étoiles pleines (les icônes Lucide sont en contour et ne se remplissent pas). */
defineProps<{ value: number }>();
</script>
