<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Rendez-vous"
        description="Les prises de sang qui vous sont confiées."
      />
    </template>
    <AppointmentListPage
      base-path="/preleveur"
      hide-header
      title="Mes missions assignées"
      subtitle="Prises de sang — rendez-vous qui vous sont assignés."
      :use-date-filter="false"
    />

    <AppointmentListAccessModals list-path="/preleveur/appointments" />
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'preleveur',
});

useHead({
  title: 'Rendez-vous – Cary',
});
</script>
