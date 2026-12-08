<template>
  <!-- En-tête de section de réglages : titre puis phrase d'aide, sans pictogramme (même rythme que les titres de liste). -->
  <div>
    <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">
      {{ title }}
    </h2>
    <p v-if="description" class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">
      {{ description }}
    </p>
  </div>
</template>

<script setup lang="ts">
interface Props {
  /** Conservé pour compatibilité des appels ; l'en-tête n'affiche plus d'icône. */
  icon?: string
  title: string
  description?: string
}

defineProps<Props>()
</script>
