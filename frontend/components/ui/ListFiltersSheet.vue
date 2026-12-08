<template>
  <!--
    Panneau de filtres commun (à droite sur ordinateur, plein écran sur téléphone).
    Les filtres s'appliquent tout de suite ; le bouton du bas ferme en annonçant le nombre de résultats.
  -->
  <USlideover
    v-model:open="open"
    title="Filtres"
    :description="description"
    :ui="{
      content: 'w-full max-w-md',
      body: 'flex flex-col gap-6 overflow-y-auto p-4 sm:p-6',
      footer: 'border-t border-line p-4 sm:px-6 dark:border-gray-800',
    }"
  >
    <template #body>
      <slot />
    </template>
    <template #footer>
      <div class="flex w-full items-center gap-2">
        <UButton color="neutral" variant="ghost" :disabled="!activeCount" @click="emit('reset')">Tout effacer</UButton>
        <UButton class="ml-auto" :loading="loading" @click="close">{{ resultLabel }}</UButton>
      </div>
    </template>
  </USlideover>
</template>

<script setup lang="ts">
const open = defineModel<boolean>('open', { default: false });
const props = defineProps<{
  activeCount?: number;
  /** Nombre de résultats avec les filtres actuels ; absent = libellé neutre. */
  resultCount?: number | null;
  loading?: boolean;
  description?: string;
}>();
const emit = defineEmits<{ reset: [] }>();
function close() {
  open.value = false;
}

const resultLabel = computed(() => {
  const n = props.resultCount;
  if (n == null || props.loading) return 'Voir les résultats';
  if (n === 0) return 'Aucun résultat';
  return `Voir ${n} résultat${n > 1 ? 's' : ''}`;
});
</script>
