<script setup lang="ts">
useHead({ title: 'Bienvenue – Cary' });

definePageMeta({
  layout: false,
  middleware: ['auth', 'role'],
  role: 'pro',
})
</script>

<template>
  <TutorialCarousel role="pro" />
</template>
