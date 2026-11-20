<template>
  <section v-if="serviceRows.length > 0" aria-labelledby="profile-services-title">
    <h2 id="profile-services-title" class="text-xl font-medium tracking-[-0.02em] text-ink">{{ title }}</h2>
    <ul class="mt-5 grid gap-2" :class="narrowPanel ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2'">
      <li v-for="row in visibleRows" :key="row.id" class="flex min-w-0 items-center gap-3 rounded-2xl bg-mist p-2 pr-4">
        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white">
          <CareCategoryVisual :emoji="null" :image-src="row.imageSrc" :icon-name="row.iconName" icon-class="h-4 w-4 text-ink" img-class="h-8 w-8 object-contain" />
        </span>
        <span class="min-w-0">
          <span class="block break-words text-sm font-semibold leading-snug text-ink">{{ row.name }}</span>
          <span v-if="row.description" class="mt-0.5 block break-words text-xs leading-snug text-ink-soft">{{ row.description }}</span>
        </span>
      </li>
    </ul>
    <button
      v-if="serviceRows.length > VISIBLE_COUNT"
      type="button"
      class="mt-3 inline-flex min-h-11 items-center gap-2 rounded-full bg-mist px-5 text-sm font-semibold text-ink transition-colors hover:bg-line"
      :aria-expanded="showAll"
      @click="showAll = !showAll"
    >
      {{ showAll ? 'Voir moins' : `Voir les ${serviceRows.length - VISIBLE_COUNT} autres soins` }}
      <UIcon name="i-lucide-chevron-down" class="size-4 transition-transform" :class="showAll ? 'rotate-180' : ''" aria-hidden="true" />
    </button>
  </section>
</template>

<script setup lang="ts">
/** Longue liste repliée : les 10 premiers soins, le reste au clic. */
const VISIBLE_COUNT = 10;
const showAll = ref(false);

import { computed } from 'vue';

import { resolveCareIconFromCategory, resolveCareCategoryImageSrc } from '~/utils/care-icons';

interface Spec {
  id: string;
  name: string;
  description?: string;
  type?: string;
  icon?: string | null;
  image_url?: string | null;
}

interface Props {
  specializations?: Spec[];
  title?: string;
  /** @deprecated conservé pour compat ; le rendu est unifié (fiche publique + panneau). */
  icon?: string;
  /** Panneau latéral / slideover : une colonne, texte qui wrap (pas de grille serrée). */
  narrowPanel?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  title: 'Soins proposés',
  icon: 'i-lucide-stethoscope',
  narrowPanel: false,
});

type ServiceRow = Spec & {
  imageSrc: string | null;
  iconName: string;
};

function specType(spec: Spec): 'blood_test' | 'nursing' {
  return spec.type === 'blood_test' ? 'blood_test' : 'nursing';
}

const config = useRuntimeConfig();
const serviceRows = computed((): ServiceRow[] =>
  (props.specializations ?? []).map((spec) => {
    const type = specType(spec);

    return {
      ...spec,
      imageSrc: resolveCareCategoryImageSrc(spec.image_url, config.public.apiBase, { name: spec.name, type }),
      iconName: resolveCareIconFromCategory({ icon: spec.icon ?? null, name: spec.name, type }),
    };
  }),
);
const visibleRows = computed(() => (showAll.value ? serviceRows.value : serviceRows.value.slice(0, VISIBLE_COUNT)));
</script>
