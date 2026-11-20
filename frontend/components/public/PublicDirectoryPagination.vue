<template>
  <!-- Vrais liens (?page=n) : Google suit la pagination et découvre toutes les fiches. -->
  <nav v-if="pages > 1" class="mt-12 flex flex-wrap items-center justify-center gap-2" aria-label="Pagination">
    <NuxtLink
      v-if="page > 1"
      :to="linkTo(page - 1)"
      rel="prev"
      class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-mist px-4 text-sm font-semibold text-ink transition-colors hover:bg-line"
    >
      <UIcon name="i-lucide-chevron-left" class="size-4" aria-hidden="true" />Précédent
    </NuxtLink>
    <template v-for="(item, i) in items" :key="i">
      <span v-if="item === null" class="px-1 text-sm text-ink-faint" aria-hidden="true">…</span>
      <NuxtLink
        v-else
        :to="linkTo(item)"
        class="inline-flex size-10 items-center justify-center rounded-full text-sm font-semibold transition-colors"
        :class="item === page ? 'bg-ink text-white' : 'bg-mist text-ink hover:bg-line'"
        :aria-current="item === page ? 'page' : undefined"
        :aria-label="`Page ${item}`"
      >
        {{ item }}
      </NuxtLink>
    </template>
    <NuxtLink
      v-if="page < pages"
      :to="linkTo(page + 1)"
      rel="next"
      class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-mist px-4 text-sm font-semibold text-ink transition-colors hover:bg-line"
    >
      Suivant<UIcon name="i-lucide-chevron-right" class="size-4" aria-hidden="true" />
    </NuxtLink>
  </nav>
</template>

<script setup lang="ts">
const props = defineProps<{ page: number; pages: number }>();
const route = useRoute();

function linkTo(n: number) {
  const query = { ...route.query };
  if (n > 1) query.page = String(n);
  else delete query.page;
  return { path: route.path, query };
}

/** Première, dernière et deux pages autour de la page courante ; « … » pour les trous. */
const items = computed<(number | null)[]>(() => {
  const keep = new Set([1, props.pages, props.page - 1, props.page, props.page + 1, props.page - 2, props.page + 2]);
  const list: (number | null)[] = [];
  for (let n = 1; n <= props.pages; n++) {
    if (!keep.has(n)) continue;
    const prev = list[list.length - 1];
    if (typeof prev === 'number' && n - prev > 1) list.push(null);
    list.push(n);
  }
  return list;
});
</script>
