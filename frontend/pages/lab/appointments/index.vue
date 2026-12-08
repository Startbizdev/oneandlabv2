<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
    <AppPageHeader :edge-bleed="false" 
      title="Rendez-vous"
      :description="assignedToSubtitle"
    >
      <template #actions>
        <UButton to="/lab/appointments/new" color="primary" icon="i-lucide-plus">
          Nouveau rendez-vous
        </UButton>
      </template>
    </AppPageHeader>
  </template>
    <!-- Filtre actif (préleveur ou sous-compte) : une pastille qu'on retire d'un clic. -->
    <div v-if="hasFilterByAssignee">
      <button
        type="button"
        class="inline-flex items-center gap-2 rounded-full bg-mist px-3 py-1.5 text-[13px] text-ink transition-colors hover:bg-[#eaefed] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900 dark:bg-gray-800 dark:text-white"
        :aria-label="`Retirer le filtre ${filterByPreleveur ? 'préleveur' : 'sous-compte'}`"
        @click="clearAssigneeFilter"
      >
        <span>{{ filterByPreleveur ? 'Préleveur' : 'Sous-compte' }}<template v-if="assigneeLabel"> : {{ assigneeLabel }}</template></span>
        <UIcon name="i-lucide-x" class="size-4 shrink-0" aria-hidden="true" />
      </button>
    </div>
    <AppointmentListPage
      base-path="/lab"
      hide-header
      title="Rendez-vous"
      :subtitle="assignedToSubtitle"
      :use-date-filter="false"
      :assigned-to-preleveur-id="(route.query.assigned_to as string) || ''"
      :assigned-to-lab-id="(route.query.assigned_lab_id as string) || ''"
      :card-href="(a) => (pendingIncoming(a) ? null : `/lab/appointments/${a.id}`)"
      @card-click="(a) => openAppointmentModal(a.id)"
    />

  <AppointmentListAccessModals list-path="/lab/appointments" />
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'lab',
});

import { apiFetch } from '~/utils/api';
import { isPendingIncomingOffer } from '~/utils/appointment-offer';

const route = useRoute();
const { user } = useAuth();
const { openAppointmentModalById: openAppointmentModal } = useAppointmentModal();

function pendingIncoming(appointment: { status?: string; created_by?: string | null }) {
  return isPendingIncomingOffer(appointment, user.value?.id);
}

const filterByPreleveur = computed(() => !!(route.query.assigned_to as string)?.trim());
const filterBySubaccount = computed(() => !!(route.query.assigned_lab_id as string)?.trim());
const hasFilterByAssignee = computed(() => filterByPreleveur.value || filterBySubaccount.value);

const assigneeLabel = ref<string>('');

const assignedToSubtitle = computed(() => {
  if (route.query.assigned_to) return 'Les prises de sang confiées à ce préleveur.';
  if (route.query.assigned_lab_id) return 'Les prises de sang confiées à ce sous-compte.';
  return 'Les prises de sang du laboratoire et de ses sous-comptes.';
});

async function fetchAssigneeLabel() {
  const id = (route.query.assigned_to || route.query.assigned_lab_id) as string;
  if (!id?.trim()) {
    assigneeLabel.value = '';
    return;
  }
  try {
    const res = await apiFetch(`/users/${id}`, { method: 'GET' });
    if (res?.success && res?.data) {
      const u = res.data;
      if (route.query.assigned_to) {
        const name = [String(u.first_name ?? '').trim(), String(u.last_name ?? '').trim()].filter(Boolean).join(' ');
        assigneeLabel.value = name || u.email || '';
      } else {
        assigneeLabel.value = (u.company_name && String(u.company_name).trim()) || [String(u.first_name ?? '').trim(), String(u.last_name ?? '').trim()].filter(Boolean).join(' ') || u.email || '';
      }
    } else {
      assigneeLabel.value = '';
    }
  } catch {
    assigneeLabel.value = '';
  }
}

watch(
  () => [route.query.assigned_to, route.query.assigned_lab_id],
  () => { fetchAssigneeLabel(); },
  { immediate: true },
);

function clearAssigneeFilter() {
  navigateTo('/lab/appointments');
}

useHead({
  title: 'Rendez-vous – Cary',
});
</script>
