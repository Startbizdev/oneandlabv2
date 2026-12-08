<template>
  <!-- Recherche de liste commune à tous les espaces : pilule, loupe, bouton d'effacement. -->
  <UInput
    v-model="model"
    :placeholder="placeholder"
    :aria-label="label"
    icon="i-lucide-search"
    class="min-w-0"
    :ui="{ base: 'rounded-full' }"
    clearable
  />
</template>

<script setup lang="ts">
const model = defineModel<string>({ default: '' });
defineProps<{ placeholder: string; label: string }>();
</script>
