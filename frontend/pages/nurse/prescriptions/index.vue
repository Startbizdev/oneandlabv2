<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'nurse',
});

useHead({ title: 'Ordonnances – Cary' });
</script>

<template>
  <PrescriptionsToolPage role-base="/nurse" prescription-kind="nursing" />
</template>
