<template>
  <AppPageShell>
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="QR code"
        description="Votre affiche à imprimer, son message et ses résultats."
      />
    </template>
    <QrCodeDashboard />
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'dashboard', middleware: 'auth' });
useHead({ title: 'QR code – Cary' });
</script>
