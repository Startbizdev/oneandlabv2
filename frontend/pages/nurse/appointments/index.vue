<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
    <AppPageHeader :edge-bleed="false" title="Rendez-vous" description="Vos soins à domicile, à venir et passés.">
      <template #actions>
        <UButton
          to="/nurse/appointments/new"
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
      base-path="/nurse"
      hide-header
      title="Mes rendez-vous"
      subtitle="Gérez vos rendez-vous"
      nurse-locked-segment="tous"
      nurse-compact-cards
      :status-filter-api="'pending,confirmed,inProgress,planned,completed,canceled,refused'"
      @card-click="(a) => openAppointmentModal(a.id)"
    />

  <AppointmentListAccessModals list-path="/nurse/appointments" />
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'nurse',
});

useHead({ title: 'Rendez-vous – Cary' });

const { openAppointmentModalById: openAppointmentModal } = useAppointmentModal();
const listRef = ref<{ fetchAppointments: () => void; loading?: boolean } | null>(null);

</script>
