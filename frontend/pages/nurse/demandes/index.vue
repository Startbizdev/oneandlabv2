<template>
  <AppPageShell class="space-y-3">
    <template #pageHeader>
    <AppPageHeader :edge-bleed="false" title="Mes demandes" description="Soins proposés, à accepter ou refuser." />
  </template>

    <AppointmentListPage
      ref="listRef"
      base-path="/nurse"
      hide-header
      title="Mes demandes"
      subtitle="Soins proposés"
      nurse-locked-segment="en_attente"
      nurse-compact-cards
      :status-filter-api="'pending'"
      @card-click="(a) => openAppointmentModal(a.id)"
    />
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'nurse',
});

useHead({ title: 'Demandes – Cary' });

const { openAppointmentModalById: openAppointmentModal } = useAppointmentModal();
const listRef = ref<{ fetchAppointments: () => void; loading?: boolean } | null>(null);
</script>
