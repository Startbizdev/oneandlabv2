<template>
  <div v-if="biography">
    <h2 class="text-xl font-medium tracking-[-0.02em] text-ink">{{ aboutTitle || 'À propos' }}</h2>
    <p class="mt-4 max-w-[68ch] whitespace-pre-line text-[15px] leading-relaxed text-ink-soft">{{ biography }}</p>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  biography?: string | null;
  /** Titre de section : "À propos de l'infirmier(e) à domicile Marie Dupont" ou "À propos du laboratoire Labo XYZ" */
  aboutTitle?: string | null;
}>();
</script>
