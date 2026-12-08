<template>
  <AppPageShell class="space-y-4">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Patients"
        description="Retrouvez un patient, ses documents et vos échanges."
      >
        <template #actions>
          <UButton color="primary" icon="i-lucide-plus" to="/profile?newPatient=1">
            Ajouter un patient
          </UButton>
        </template>
      </AppPageHeader>
    </template>

    <div class="flex flex-col gap-6">
      <ListSearchInput
        v-model="searchQuery"
        placeholder="Patient, document, échange"
        label="Rechercher un patient, un document ou un échange"
        class="w-full lg:max-w-md"
      />

      <ListSkeleton v-if="loading" label="Chargement des patients" />

      <UAlert v-else-if="error" color="error" variant="soft" :title="error" icon="i-lucide-wifi-off">
        <template #actions><UButton variant="outline" color="neutral" @click="reload">Réessayer</UButton></template>
      </UAlert>

      <UEmpty
        v-else-if="items.length === 0"
        icon="i-lucide-users"
        :title="searchQuery.trim() ? 'Aucun résultat' : 'Votre liste de patients est vide'"
        :description="
          searchQuery.trim()
            ? 'Essayez un autre nom, un type de document ou un mot-clé.'
            : 'Ajoutez votre premier patient pour gérer ses rendez-vous, documents et échanges.'
        "
      >
        <template #actions>
          <UButton v-if="searchQuery.trim()" variant="outline" color="neutral" @click="($event) => { searchQuery = '' }">Effacer la recherche</UButton>
          <UButton v-else to="/profile?newPatient=1" color="primary" icon="i-lucide-plus">
            Ajouter un patient
          </UButton>
        </template>
      </UEmpty>

      <section v-else class="flex flex-col gap-3" aria-labelledby="patients-list-title">
        <h2 id="patients-list-title" class="text-[13px] font-normal text-ink-soft">{{ listHeader }}</h2>
        <div class="overflow-hidden rounded-[18px] ring-1 ring-line dark:ring-gray-800">
          <StaffPatientHubList :items="items" @select="onSelect" />
        </div>
      </section>
    </div>
  </AppPageShell>
</template>

<script setup lang="ts">
import type { StaffHubSearchItem } from '@oneandlab/shared-types';
import { staffHubItemHref, staffHubListHeader } from '~/utils/staff-patient-hub-nav';

const props = defineProps<{
  basePath: '/nurse' | '/pro';
  pageTitle: string;
}>();

useHead({ title: props.pageTitle });

const { searchQuery, items, loading, error, reload } = useStaffPatientHubSearch();

const listHeader = computed(() => staffHubListHeader(searchQuery.value, items.value.length));

function onSelect(item: StaffHubSearchItem) {
  navigateTo(staffHubItemHref(item, props.basePath));
}
</script>
