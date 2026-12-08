<script setup lang="ts">
useHead({ title: 'Bienvenue – Cary' });

definePageMeta({
  layout: false,
  middleware: ['auth', 'role'],
  role: 'nurse',
})
</script>

<template>
  <TutorialCarousel role="nurse" />
</template>
