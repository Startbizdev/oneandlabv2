<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader><AppPageHeader :edge-bleed="false" title="Préleveurs" description="Votre équipe et les rendez-vous de chacun." /></template>
    <ListLoadError v-if="loadError" title="Préleveurs indisponibles" description="La liste des préleveurs n’a pas pu être chargée." :loading="loading" @retry="fetchPreleveurs" />
    <TeamMemberListPage
      v-else
      count-noun="préleveur"
      :items="preleveurs"
      :loading="loading"
      search-placeholder="Nom, prénom ou e-mail"
      :search-fields="['email', 'first_name', 'last_name']"
      empty-title="Aucun préleveur"
      empty-description="Aucun préleveur n’est associé à votre équipe pour le moment."
      empty-icon="i-lucide-user-check"
    >
      <template #cardContent="{ item }">
        <TeamMemberCard
          :display-name="memberName(item)"
          :email="item.email"
          :phone="item.phone"
          :extra-text="`${item.stats?.totalAppointments ?? 0} rendez-vous · ${item.stats?.todayAppointments ?? 0} aujourd’hui`"
          icon="i-lucide-user-check"
        />
      </template>
      <template #cardActions="{ item }">
        <UButton size="xs" variant="ghost" color="neutral" icon="i-lucide-calendar-days" label="Calendrier" :aria-label="`Calendrier de ${memberName(item)}`" :to="`/subaccount/calendar?assigned_to=${encodeURIComponent(item.id)}`" />
        <UButton size="xs" variant="ghost" color="neutral" icon="i-lucide-users" label="Patients" :aria-label="`Patients de ${memberName(item)}`" @click="openPatients(item)" />
      </template>
    </TeamMemberListPage>
    <PreleveurAssignedPatientsModal
      v-if="patientsPreleveur"
      v-model:open="patientsModalOpen"
      :preleveur-id="patientsPreleveur.id"
      :preleveur-name="[patientsPreleveur.first_name, patientsPreleveur.last_name].filter(Boolean).join(' ') || 'Préleveur'"
    />
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'subaccount',
});

useHead({ title: 'Préleveurs – Cary' });

import { apiFetch } from '~/utils/api';

const preleveurs = ref<any[]>([]);
const loading = ref(true);
const loadError = ref(false);
const patientsPreleveur = ref<any>(null);
const patientsModalOpen = ref(false);
function openPatients(member: any) {
  patientsPreleveur.value = member;
  patientsModalOpen.value = true;
}


onMounted(async () => {
  await fetchPreleveurs();
});

function memberName(item: { first_name?: string | null; last_name?: string | null }): string {
  return [item.first_name, item.last_name].filter(Boolean).join(' ') || 'Préleveur';
}

const fetchPreleveurs = async () => {
  loading.value = true;
  loadError.value = false;
  try {
    const response = await apiFetch('/lab/preleveurs?limit=100', {
      method: 'GET',
    });
    if (!response.success || !Array.isArray(response.data)) throw new Error('Chargement impossible');
    preleveurs.value = response.data;
  } catch (error) {
    loadError.value = true;
  } finally {
    loading.value = false;
  }
};

</script>

