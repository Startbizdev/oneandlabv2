<template>
  <div v-if="visible" class="flex flex-col gap-2">
    <UButton
      :to="{ path: '/partages/nouveau', query: { appointment: appointmentId, kind: 'opinion' } }"
      color="neutral"
      variant="outline"
      size="md"
      leading-icon="i-lucide-message-circle-question"
      block
      class="justify-center"
      label="Demander un avis"
    />
    <UButton
      :to="{ path: '/partages/nouveau', query: { appointment: appointmentId, kind: 'record' } }"
      color="neutral"
      variant="outline"
      size="md"
      leading-icon="i-lucide-share-2"
      block
      class="justify-center"
      label="Partager la fiche patient"
    />
  </div>
</template>

<script setup lang="ts">
/** Actions de partage entre professionnels sur le détail d'un RDV (patient connu, RDV non annulé). */
const props = defineProps<{ appointment: { id: string | number; status?: string; patient_id?: string | null } | null }>();

const appointmentId = computed(() => String(props.appointment?.id ?? ''));
const visible = computed(
  () => !!props.appointment?.patient_id && !['cancelled', 'canceled'].includes(String(props.appointment?.status ?? '')),
);
</script>
