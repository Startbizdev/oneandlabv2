<template>
  <!-- Chargement commun : la forme du contenu attendu (lignes ou cartes), sans saut de mise en page. -->
  <div role="status" :aria-label="label">
    <div v-if="variant === 'rows'" class="divide-y divide-line rounded-[18px] ring-1 ring-line">
      <div v-for="i in count" :key="i" class="flex items-center gap-3 px-4 py-3.5" aria-hidden="true">
        <div class="size-9 shrink-0 animate-pulse rounded-full bg-mist" />
        <div class="flex flex-1 flex-col gap-2">
          <div class="h-3.5 w-40 animate-pulse rounded-full bg-mist" />
          <div class="h-3 w-56 max-w-full animate-pulse rounded-full bg-mist" />
        </div>
      </div>
    </div>
    <div v-else class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,17.5rem),1fr))] gap-3">
      <div v-for="i in count" :key="i" class="flex h-[9.5rem] flex-col gap-3 rounded-[18px] p-4 ring-1 ring-line" aria-hidden="true">
        <div class="h-3 w-32 animate-pulse rounded-full bg-mist" />
        <div class="h-4 w-40 animate-pulse rounded-full bg-mist" />
        <div class="h-3 w-52 max-w-full animate-pulse rounded-full bg-mist" />
        <div class="mt-auto h-3 w-36 animate-pulse rounded-full bg-mist" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
withDefaults(defineProps<{ variant?: 'rows' | 'cards'; count?: number; label?: string }>(), {
  variant: 'rows',
  count: 5,
  label: 'Chargement',
});
</script>
