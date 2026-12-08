<template>
  <!-- Erreur de chargement commune aux listes : sobre (pas de bandeau rouge), titre lisible, bouton Réessayer. -->
  <section role="alert" class="flex flex-col items-center gap-3 rounded-[18px] px-6 py-10 text-center ring-1 ring-line dark:ring-gray-800">
    <span class="flex size-10 items-center justify-center rounded-full bg-mist dark:bg-gray-800" aria-hidden="true">
      <UIcon name="i-lucide-cloud-off" class="size-5 text-ink-soft" />
    </span>
    <div class="space-y-1">
      <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">{{ title }}</h2>
      <p v-if="description" class="max-w-md text-[13px] text-ink-soft">{{ description }}</p>
    </div>
    <UButton color="neutral" variant="outline" size="sm" icon="i-lucide-rotate-cw" :loading="loading" @click="emit('retry')">Réessayer</UButton>
  </section>
</template>

<script setup lang="ts">
defineProps<{ title: string; description?: string; loading?: boolean }>();
const emit = defineEmits<{ retry: [] }>();
</script>
