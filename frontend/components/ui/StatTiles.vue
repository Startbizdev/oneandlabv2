<template>
  <!-- Chiffres clés : tuiles menthe-grise, libellé discret puis valeur. La grille s'adapte à la largeur disponible ; sur mobile, une dernière tuile seule prend toute la ligne. -->
  <dl class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,8.5rem),1fr))] gap-3 max-sm:[&>div:last-child:nth-child(odd)]:col-span-full" :aria-busy="loading ? 'true' : undefined">
    <div v-for="item in items" :key="item.key" class="flex flex-col justify-between rounded-[18px] bg-mist p-4 dark:bg-gray-900">
      <dt class="text-[13px] text-ink-soft">{{ item.label }}</dt>
      <dd class="mt-1 font-display text-2xl font-bold tabular-nums text-ink dark:text-white">
        <span v-if="loading" class="inline-block h-7 w-12 animate-pulse rounded-md bg-line align-middle" aria-hidden="true" />
        <template v-else>{{ item.value }}</template>
      </dd>
    </div>
  </dl>
</template>

<script setup lang="ts">
/** Rangée de chiffres clés commune aux espaces (commandes, QR code, statistiques). */
defineProps<{
  items: { key: string; label: string; value: string | number }[];
  loading?: boolean;
}>();
</script>
