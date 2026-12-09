<template>
  <UBadge :color="color" variant="subtle" size="sm" :label="PATIENT_SHARE_STATE_LABELS[state]" />
</template>

<script setup lang="ts">
import { PATIENT_SHARE_STATE_LABELS, type PatientShareState } from '@oneandlab/shared-constants';

const props = defineProps<{ state: PatientShareState }>();
const color = computed(() =>
  ({ pending: 'warning', opened: 'success', active: 'success', expired: 'neutral', revoked: 'error', declined: 'error' } as const)[props.state],
);
</script>
