<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Calendrier"
        description="Vos rendez-vous, mois par mois."
      />
    </template>

    <SegmentedTabs v-model="nurseListTab" label="Rendez-vous affichés" :options="nurseTabOptions" />

    <CalendarPage
      base-path="/nurse"
      :show-new-appointment-button="false"
      :nurse-tab="nurseListTab"
    />
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'nurse',
});

useHead({
  title: 'Calendrier – Cary',
});

const nurseTabOptions = [
  { label: 'Mes soins', value: 'soins' as const },
  { label: 'Bilans sanguins', value: 'demandes' as const },
];
const nurseListTab = ref<'soins' | 'demandes'>('soins');

</script>
