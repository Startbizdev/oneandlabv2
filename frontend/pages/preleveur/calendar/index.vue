<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Calendrier"
        description="Vos rendez-vous, mois par mois."
      />
    </template>
    <CalendarPage base-path="/preleveur" :show-new-appointment-button="false" />
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'preleveur',
});

useHead({
  title: 'Calendrier – Cary',
});
</script>
