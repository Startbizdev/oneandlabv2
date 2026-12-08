<template>
  <div class="space-y-6">
    <ListSearchInput v-model="searchQuery" :placeholder="searchPlaceholder" label="Rechercher dans l’équipe" class="w-full lg:max-w-md" />

    <ListSkeleton v-if="loading" label="Chargement de l’équipe" />

    <UEmpty
      v-else-if="filteredItems.length === 0"
      :icon="emptyIcon"
      :title="emptyTitle"
      :description="emptyDescription"
      :actions="emptyActions"
      variant="naked"
    />

    <!-- Une ligne par membre ; actions à droite (sous le contenu sur mobile). -->
    <section v-else aria-labelledby="team-list-count" class="space-y-3">
      <h2 id="team-list-count" class="text-[13px] text-ink-soft">{{ filteredItems.length }} {{ countNoun }}{{ filteredItems.length > 1 ? 's' : '' }}</h2>
      <ul class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
        <li
          v-for="item in filteredItems"
          :key="item.id"
          class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:gap-3"
        >
          <div class="min-w-0 flex-1">
            <slot name="cardContent" :item="item" />
          </div>
          <div class="-ml-2 flex flex-wrap items-center gap-1 sm:ml-0">
            <slot name="cardActions" :item="item" />
          </div>
        </li>
      </ul>
    </section>
  </div>
</template>

<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    items: any[]
    loading: boolean
    searchPlaceholder?: string
    /** Clés des champs sur lesquels filtrer la recherche (ex: ['email','first_name','last_name']) */
    searchFields?: string[]
    emptyTitle: string
    emptyDescription: string
    emptyIcon?: string
    /** Action principale état vide : { label, icon?, to? | onClick? } */
    emptyActions?: Array<{ label: string; icon?: string; to?: string; onClick?: () => void }>
    /** Nom compté au-dessus de la liste (« préleveur », « sous-compte »). */
    countNoun?: string
  }>(),
  {
    countNoun: 'membre',
    searchPlaceholder: 'Rechercher…',
    searchFields: () => ['email', 'first_name', 'last_name'],
    emptyIcon: 'i-lucide-users',
  }
);

const searchQuery = ref('');

const filteredItems = computed(() => {
  const list = props.items ?? [];
  const q = (searchQuery.value || '').trim().toLowerCase();
  if (!q) return list;
  const fields = props.searchFields || ['email', 'first_name', 'last_name'];
  return list.filter((item) => {
    return fields.some((key) => {
      const val = item[key];
      if (val == null) return false;
      return String(val).toLowerCase().includes(q);
    });
  });
});
</script>
