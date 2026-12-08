<template>
  <StaffPatientHubPatientsPage base-path="/pro" page-title="Patients – Cary" />
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'pro',
});

useHead({ title: 'Patients – Cary' });
</script>
