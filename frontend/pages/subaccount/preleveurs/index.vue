<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader><AppPageHeader :edge-bleed="false" title="Préleveurs" description="Votre équipe et les rendez-vous de chacun." /></template>
    <UAlert v-if="loadError" title="Impossible de charger les préleveurs" color="error" variant="subtle"><template #actions><UButton color="neutral" variant="outline" @click="fetchPreleveurs">Réessayer</UButton></template></UAlert>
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
          :display-name="[item.first_name, item.last_name].filter(Boolean).join(' ') || 'Préleveur'"
          :email="item.email"
          :phone="item.phone"
          :extra-text="`${item.stats?.totalAppointments ?? 0} rendez-vous · ${item.stats?.todayAppointments ?? 0} aujourd’hui`"
          icon="i-lucide-user-check"
        />
      </template>
      <template #cardActions="{ item }">
        <UButton size="xs" variant="ghost" color="neutral" icon="i-lucide-calendar-days" :to="`/subaccount/calendar?assigned_to=${encodeURIComponent(item.id)}`">Calendrier</UButton>
        <UButton size="xs" variant="ghost" color="neutral" icon="i-lucide-users" @click="openPatients(item)">Patients</UButton>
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

