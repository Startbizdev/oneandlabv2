<template>
  <ListSearchInput v-model="searchQuery" placeholder="Soin, date, intervenant" label="Rechercher un rendez-vous" class="w-full" />
</template>

<script setup lang="ts">
/** Recherche de la liste patient (barre mobile sous l'en-tête) : même champ que toutes les listes. */
const { searchQuery } = usePatientRdvListSearch();
</script>
