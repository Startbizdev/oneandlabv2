<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Calendrier"
        description="Les rendez-vous du sous-compte, mois par mois."
      />
    </template>
    <CalendarPage base-path="/subaccount" :show-new-appointment-button="false" />
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'subaccount',
});

useHead({
  title: 'Calendrier – Cary',
});
</script>
