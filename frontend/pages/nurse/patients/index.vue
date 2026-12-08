<template>
  <StaffPatientHubPatientsPage base-path="/nurse" page-title="Patients – Cary" />
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'nurse',
});

useHead({ title: 'Patients – Cary' });
</script>
