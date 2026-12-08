<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Rendez-vous"
        description="Les prises de sang qui vous sont confiées."
      >
        <template #actions>
          <UButton color="primary" icon="i-lucide-plus" to="/preleveur/appointments/new">Nouveau rendez-vous</UButton>
        </template>
      </AppPageHeader>
    </template>

    <AppointmentListPage
      base-path="/preleveur"
      hide-header
      title="Mes rendez-vous"
      subtitle="Liste complète de vos missions (toutes dates confondues)."
      :use-date-filter="false"
      :card-href="(a) => (pendingIncoming(a) ? null : `/preleveur/appointments/${a.id}`)"
      @card-click="(a) => openAppointmentModal(a.id)"
    />

    <AppointmentListAccessModals list-path="/preleveur" />
  </AppPageShell>
</template>

<script setup lang="ts">
import { isPendingIncomingOffer } from '~/utils/appointment-offer';

definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'preleveur',
});

const { user } = useAuth();
const { openAppointmentModalById: openAppointmentModal } = useAppointmentModal();

function pendingIncoming(appointment: { status?: string; created_by?: string | null }) {
  return isPendingIncomingOffer(appointment, user.value?.id);
}

useHead({
  title: 'Rendez-vous – Cary',
});
</script>
