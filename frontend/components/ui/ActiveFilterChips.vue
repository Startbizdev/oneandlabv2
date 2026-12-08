<template>
  <!-- Filtres actifs sous la barre : chacun se retire d'un clic, « Tout effacer » dès qu'il y en a deux. -->
  <ul v-if="items.length" class="flex flex-wrap items-center gap-2" aria-label="Filtres actifs">
    <li v-for="item in items" :key="item.key">
      <span class="inline-flex h-8 items-center gap-1 rounded-full bg-mist pl-3 pr-1 text-[13px] text-ink dark:bg-gray-800 dark:text-white">
        {{ item.label }}
        <button
          type="button"
          class="flex size-6 items-center justify-center rounded-full text-ink-soft transition-colors hover:bg-white hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink dark:hover:bg-gray-700"
          :aria-label="`Retirer le filtre ${item.label}`"
          @click="emit('remove', item.key)"
        >
          <UIcon name="i-lucide-x" class="size-3.5" aria-hidden="true" />
        </button>
      </span>
    </li>
    <li v-if="items.length > 1">
      <UButton color="neutral" variant="link" size="xs" class="min-h-8 px-1 text-ink-soft hover:text-ink" @click="emit('clear')">Tout effacer</UButton>
    </li>
  </ul>
</template>

<script setup lang="ts">
defineProps<{ items: { key: string; label: string }[] }>();
const emit = defineEmits<{ remove: [key: string]; clear: [] }>();
</script>
