<template>
  <!-- Recherche de liste commune à tous les espaces : champ arrondi (comme les listes), loupe, bouton d'effacement. -->
  <UInput
    v-model="model"
    :placeholder="placeholder"
    :aria-label="label"
    icon="i-lucide-search"
    class="min-w-0"
    :ui="{ base: 'rounded-xl' }"
    clearable
  />
</template>

<script setup lang="ts">
const model = defineModel<string>({ default: '' });
defineProps<{ placeholder: string; label: string }>();
</script>
