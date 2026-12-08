<template>
  <PharmacyOrderListPage
    role-base="/patient/traitements"
    scope="patient"
    title="Commandes pharmacie"
    description="Commandez en pharmacie et suivez vos commandes."
    empty-description="Vos commandes pharmacie apparaîtront ici."
    show-new-button
  />
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'patient',
  middleware: ['auth', 'role'],
  role: 'patient',
});

useHead({ title: 'Commandes pharmacie – Cary' });
</script>
