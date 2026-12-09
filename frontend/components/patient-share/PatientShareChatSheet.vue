<template>
  <USlideover
    v-model:open="open"
    :title="`Discussion avec ${peer}`"
    :description="`À propos de ${patientShortName}, non visible par le patient`"
    :ui="{
      content: 'w-full sm:max-w-md',
      header: 'flex items-center gap-3 border-b border-default px-4 py-3 sm:px-5',
      body: 'flex min-h-0 flex-1 flex-col p-0 sm:p-0',
    }"
  >
    <template #header>
      <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-100 text-sm font-semibold text-primary-950">
        {{ initials }}
      </span>
      <div class="min-w-0 flex-1">
        <p class="truncate font-medium text-gray-900 dark:text-white">{{ peerName }}</p>
        <p v-if="peerRole" class="truncate text-sm text-gray-500">{{ peerRole }}</p>
      </div>
      <UButton color="neutral" variant="ghost" icon="i-lucide-x" aria-label="Fermer la discussion" @click="() => { open = false }" />
    </template>
    <template #body>
      <p class="flex items-center gap-2 border-b border-default bg-gray-50 px-4 py-2.5 text-sm text-gray-600 sm:px-5 dark:bg-gray-900 dark:text-gray-300">
        <UIcon name="i-lucide-lock" class="size-4 shrink-0" />
        <span class="min-w-0 truncate">À propos de {{ patientShortName }} · non visible par le patient</span>
      </p>
      <AppointmentConversationPanel v-if="shareId" class="min-h-0 flex-1" :share-id="shareId" embedded />
    </template>
  </USlideover>
</template>

<script setup lang="ts">
/** Discussion d'un partage de fiche, ouverte dans un panneau latéral sans quitter le dossier. */
const props = defineProps<{ shareId: string | null; peer: string; patientShortName: string }>();
const open = defineModel<boolean>('open', { default: false });

/** « Nina I., infirmier(ère) » → nom « Nina I. », rôle « Infirmier(ère) ». */
const peerName = computed(() => props.peer.split(',')[0]?.trim() || props.peer);
const peerRole = computed(() => {
  const role = props.peer.split(',').slice(1).join(',').trim();
  return role ? role.charAt(0).toUpperCase() + role.slice(1) : '';
});
const initials = computed(() =>
  peerName.value
    .split(/\s+/)
    .map((part) => part.charAt(0))
    .join('')
    .replace(/[^A-Za-zÀ-ÿ]/g, '')
    .slice(0, 2)
    .toUpperCase(),
);
</script>
