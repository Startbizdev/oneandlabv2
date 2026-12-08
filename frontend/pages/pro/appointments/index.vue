<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
    <AppPageHeader :edge-bleed="false" 
      title="Rendez-vous"
      description="Les rendez-vous de vos patients."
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

    <AppointmentListPage
      ref="listRef"
      base-path="/pro"
      :use-date-filter="false"
      hide-header
    />
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'pro',
});

useHead({ title: 'Rendez-vous – Cary' });

const listRef = ref<{ fetchAppointments: () => void; loading?: boolean } | null>(null);
</script>
