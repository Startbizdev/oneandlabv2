<script setup lang="ts">
useHead({ title: 'Bienvenue – Cary' });

definePageMeta({
  layout: false,
  middleware: ['auth', 'role'],
  role: 'preleveur',
})
</script>

<template>
  <TutorialCarousel role="preleveur" />
</template>
