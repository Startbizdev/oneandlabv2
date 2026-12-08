<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
    <AppPageHeader :edge-bleed="false" 
      title="Calendrier"
      description="Vos rendez-vous, mois par mois."
    >
      <template #actions>
        <UButton
          to="/pro/appointments/new"
          color="primary"
          icon="i-lucide-plus"
        >
          Nouveau rendez-vous
        </UButton>
      </template>
    </AppPageHeader>
  </template>
    <CalendarPage
      base-path="/pro"
      hide-header-actions
    />
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'pro',
});

useHead({
  title: 'Calendrier – Cary',
});

const { loading, fetchAppointments } = useAppointments();
</script>
