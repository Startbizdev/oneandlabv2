<template>
  <!-- Bouton « Filtres » commun : ouvre le panneau des filtres secondaires, affiche combien sont actifs. -->
  <UButton
    color="neutral"
    variant="outline"
    icon="i-lucide-sliders-horizontal"
    class="shrink-0"
    label="Filtres"
    :ui="{ label: compact ? 'max-sm:sr-only' : '' }"
    :aria-label="count ? `Filtres, ${count} actif${count > 1 ? 's' : ''}` : 'Filtres'"
    @click="emit('click')"
  >
    <template v-if="count" #trailing>
      <span
        class="inline-flex min-w-5 items-center justify-center rounded-full bg-ink px-1.5 text-[11px] font-bold leading-5 tabular-nums text-white dark:bg-white dark:text-ink"
        aria-hidden="true"
      >{{ count }}</span>
    </template>
  </UButton>
</template>

<script setup lang="ts">
/** compact : libellé masqué sur téléphone quand la ligne est chargée (icône seule). */
defineProps<{ count?: number; compact?: boolean }>();
const emit = defineEmits<{ click: [] }>();
</script>
