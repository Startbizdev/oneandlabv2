<template>
  <AppPageShell class="space-y-4">
    <template #pageHeader>
    <AppPageHeader :edge-bleed="false" 
      title="Patients"
      description="Les patients suivis par votre équipe."
    >
      <template #actions>
        <UButton color="primary" icon="i-lucide-plus" to="/subaccount/patients/new">
          Ajouter un patient
        </UButton>
      </template>
    </AppPageHeader>
  </template>

    <div class="flex flex-col gap-6">
      <ListSearchInput
        v-model="searchQuery"
        placeholder="Nom, email, téléphone"
        label="Rechercher un patient"
        class="w-full lg:max-w-md"
      />

      <ListSkeleton v-if="loading" label="Chargement des patients" />

      <UAlert v-else-if="loadError" color="error" variant="subtle" title="Impossible de charger vos patients">
        <template #actions><UButton color="neutral" variant="outline" @click="fetchPatients">Réessayer</UButton></template>
      </UAlert>
      <UEmpty
        v-else-if="!loading && patients.length === 0"
        icon="i-lucide-users"
        title="Aucun patient trouvé"
        description="Aucun résultat pour votre recherche ou ajoutez votre premier patient."
      >
        <template #actions>
          <UButton to="/subaccount/patients/new" color="primary" icon="i-lucide-plus">Ajouter un patient</UButton>
        </template>
      </UEmpty>

      <PatientListCompactGrid
        v-else
        :patients="patients"
        base-path="/subaccount"
        show-delete
        :current-user-id="user?.id ?? null"
        @delete="onDeletePatient"
      />
    </div>
  </AppPageShell>
</template>

<script setup lang="ts">
const toast = useAppToast();
const { user } = useAuth();
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'subaccount',
});

useHead({ title: 'Patients – Cary' });

import { apiFetch } from '~/utils/api';

const { searchQuery, patients, loading, loadError, fetchPatients } = usePaginatedPatientsDashboard();

async function onDeletePatient(patient: any) {
  const name =
    [patient?.first_name, patient?.last_name].filter(Boolean).join(' ').trim() || 'ce patient';
  if (
    !confirm(
      `Supprimer ${name} de votre liste ? Cette action est définitive (si aucun rendez-vous actif n’est lié à ce patient).`,
    )
  ) {
    return;
  }
  try {
    const res = await apiFetch(`/patients/${patient.id}`, { method: 'DELETE' });
    if (res?.success) {
      toast.add({ title: 'Patient supprimé', color: 'success' });
      await fetchPatients();
    } else {
      toast.add({
        title: 'Suppression impossible',
        description: typeof res?.error === 'string' ? res.error : undefined,
        color: 'error',
      });
    }
  } catch (e: any) {
    toast.add({
      title: 'Suppression impossible',
      description: e?.message || undefined,
      color: 'error',
    });
  }
}
</script>
