<template>
  <!-- Carte « Documents » du détail RDV : grille libellé / valeur dans la colonne principale (pros),
       ou liste à pastilles dans la colonne latérale (portail patient, comme « Mon profil »). -->
  <UCard class="overflow-hidden" :ui="{ body: aside ? undefined : 'p-0 sm:p-0' }">
    <template #header>
      <CardHeader
        title="Documents"
        :description="aside ? 'Vos pièces et les documents de ce rendez-vous.' : 'Pièces du patient et documents liés à ce rendez-vous.'"
      />
    </template>
    <slot v-if="aside" />
    <RdvDocumentsEmbeddedProvide v-else>
      <slot />
    </RdvDocumentsEmbeddedProvide>
  </UCard>
</template>

<script setup lang="ts">
defineProps<{ aside?: boolean }>();
</script>
