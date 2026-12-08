<template>
  <AppPageShell class="space-y-4">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Patients"
        description="Les patients que vous avez créés ou que votre laboratoire vous a confiés."
      >
        <template #actions>
          <UButton color="neutral" variant="outline" icon="i-lucide-user-plus" to="/profile?newPatient=1">
            Ajouter un patient
          </UButton>
          <UButton color="primary" icon="i-lucide-plus" to="/preleveur/appointments/new" data-testid="preleveur-new-rdv">
            Nouveau rendez-vous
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
        v-else-if="patients.length === 0"
        icon="i-lucide-users"
        title="Aucun patient"
        description="Ajoutez un patient ou demandez à votre laboratoire de vous en assigner."
        data-testid="preleveur-patients-empty"
      >
        <template #actions>
          <UButton to="/profile?newPatient=1" color="primary" icon="i-lucide-user-plus">Ajouter un patient</UButton>
        </template>
      </UEmpty>

      <PatientListCompactGrid
        v-else
        :patients="patients"
        base-path="/preleveur"
        :current-user-id="user?.id ?? null"
        data-testid="preleveur-patients-list"
      />
    </div>
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'preleveur',
});

useHead({ title: 'Patients – Cary' });

const { user } = useAuth();
const { searchQuery, patients, loading, loadError, fetchPatients } = usePaginatedPatientsDashboard();
</script>
