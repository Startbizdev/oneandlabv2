<template>
  <!--
    Chiffres clés : tuiles menthe-grise, libellé discret puis valeur. La grille s'adapte à la largeur disponible ;
    sur mobile, une dernière tuile seule prend toute la ligne.
    Avec « selectable », chaque tuile devient un filtre (aria-pressed) : la tuile choisie est cerclée d'encre.
  -->
  <div
    v-if="selectable"
    class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,8.5rem),1fr))] gap-3 max-sm:[&>button:last-child:nth-child(odd)]:col-span-full"
    role="group"
    :aria-label="label"
    :aria-busy="loading ? 'true' : undefined"
  >
    <button
      v-for="item in items"
      :key="item.key"
      type="button"
      :disabled="loading"
      :aria-pressed="model === item.key"
      class="flex flex-col justify-between rounded-[18px] bg-mist p-4 text-left ring-inset transition-shadow hover:ring-1 hover:ring-[#c9d3d0] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink disabled:cursor-default dark:bg-gray-900"
      :class="model === item.key && item.key !== neutralKey ? 'bg-white ring-[1.5px] ring-ink hover:ring-[1.5px] hover:ring-ink dark:bg-gray-950 dark:ring-white' : ''"
      @click="model = model === item.key && neutralKey ? neutralKey : item.key"
    >
      <span class="text-[13px] text-ink-soft">{{ item.label }}</span>
      <span class="mt-1 font-display text-2xl font-bold tabular-nums text-ink dark:text-white">
        <span v-if="loading" class="inline-block h-7 w-12 animate-pulse rounded-md bg-line align-middle" aria-hidden="true" />
        <template v-else>{{ item.value }}</template>
      </span>
    </button>
  </div>
  <dl v-else class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,8.5rem),1fr))] gap-3 max-sm:[&>div:last-child:nth-child(odd)]:col-span-full" :aria-busy="loading ? 'true' : undefined">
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
/** Rangée de chiffres clés commune aux espaces (commandes, QR code, statistiques, abonnements). */
defineProps<{
  items: { key: string; label: string; value: string | number }[];
  loading?: boolean;
  /** Tuiles cliquables qui filtrent la liste dessous (v-model = clé choisie). */
  selectable?: boolean;
  label?: string;
  /** Tuile « tout afficher » : choisie par défaut, donc sans cercle d'encre (rien n'est filtré). */
  neutralKey?: string;
}>();
const model = defineModel<string>();
</script>
