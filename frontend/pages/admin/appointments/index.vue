<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
      <AppPageHeader :edge-bleed="false" title="Rendez-vous" description="Tous les rendez-vous de la plateforme.">
        <template #actions>
          <UButton to="/admin/appointments/new" color="primary" icon="i-lucide-plus">Nouveau rendez-vous</UButton>
        </template>
      </AppPageHeader>
    </template>

    <AppointmentListPage
      ref="listRef"
      base-path="/admin"
      :use-date-filter="false"
      hide-header
      :user-id-filter="(route.query.user_id as string) || ''"
    >
      <!-- Actions discrètes : modifier, puis supprimer en dernier. -->
      <template #cardActions="{ appointment, basePath }">
        <UButton
          color="neutral"
          variant="ghost"
          size="sm"
          icon="i-lucide-pencil"
          :to="`${basePath}/appointments/${appointment.id}/edit`"
        >
          Modifier
        </UButton>
        <UButton
          color="error"
          variant="ghost"
          size="sm"
          icon="i-lucide-trash-2"
          aria-label="Supprimer ce rendez-vous"
          @click="openDeleteModal(appointment)"
        />
      </template>
    </AppointmentListPage>

    <UModal
      v-model:open="isDeleteModalOpen"
      title="Supprimer ce rendez-vous ?"
      description="Le rendez-vous et ses données seront supprimés définitivement."
      :dismissible="!isDeleting"
    >
      <template #footer>
        <div class="flex w-full justify-end gap-2">
          <UButton color="neutral" variant="outline" :disabled="isDeleting" @click="() => { isDeleteModalOpen = false }">Conserver</UButton>
          <UButton color="error" :loading="isDeleting" @click="confirmDelete">Supprimer le rendez-vous</UButton>
        </div>
      </template>
    </UModal>
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: ['super_admin'],
});

useHead({ title: 'Rendez-vous – Cary' });

import { apiFetch } from '~/utils/api';

const route = useRoute();
const toast = useAppToast();
const listRef = ref<{ fetchAppointments: () => void | Promise<void>; invalidateAdminCardsCache?: () => void; loading?: boolean } | null>(null);
const isDeleteModalOpen = ref(false);
const selectedAppointment = ref<{ id: string } | null>(null);
const isDeleting = ref(false);

function openDeleteModal(appointment: { id: string }) {
  selectedAppointment.value = appointment;
  isDeleteModalOpen.value = true;
}

async function confirmDelete() {
  if (!selectedAppointment.value || !listRef.value) return;
  isDeleting.value = true;
  try {
    const response = await apiFetch(`/appointments/${selectedAppointment.value.id}`, {
      method: 'DELETE',
    });
    if (response?.success) {
      toast.add({
        title: 'Rendez-vous supprimé',
        color: 'success',
      });
      isDeleteModalOpen.value = false;
      selectedAppointment.value = null;
      listRef.value.invalidateAdminCardsCache?.();
      await listRef.value.fetchAppointments();
    } else {
      toast.add({
        title: 'Suppression impossible',
        description: (response as any)?.error || undefined,
        color: 'error',
      });
    }
  } catch (error: any) {
    toast.add({
      title: 'Erreur',
      description: error.message || 'Une erreur est survenue',
      color: 'error',
    });
  } finally {
    isDeleting.value = false;
  }
}
</script>
