<script setup lang="ts">
useHead({ title: 'Bienvenue – Cary' });

definePageMeta({
  layout: false,
  middleware: ['auth', 'role'],
  role: 'patient',
})
</script>

<template>
  <TutorialCarousel role="patient" />
</template>
