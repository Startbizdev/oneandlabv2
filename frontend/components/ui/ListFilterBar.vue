<template>
  <!--
    Barre de filtres unique de Cary (toutes les listes, tous les espaces) :
    [vue principale éventuelle] · recherche · bouton « Filtres (n) », puis les filtres actifs en étiquettes.
    Chaque filtre est une liste déroulante dans le panneau ; une période est toujours « Du / Au ».
  -->
  <div class="space-y-3">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
      <slot name="leading" />
      <div class="flex min-w-0 items-center gap-2" :class="$slots.leading ? 'lg:ml-auto lg:w-[26rem]' : 'w-full sm:max-w-xl'">
        <ListSearchInput
          v-if="searchLabel"
          v-model="search"
          :placeholder="searchPlaceholder || 'Rechercher'"
          :label="searchLabel"
          class="flex-1"
        />
        <ListFiltersButton v-if="visibleFields.length" :count="chips.length" @click="open = true" />
      </div>
    </div>

    <ActiveFilterChips :items="chips" @remove="remove" @clear="reset" />

    <ListFiltersSheet
      v-if="visibleFields.length"
      v-model:open="open"
      :active-count="chips.length"
      :result-count="resultCount"
      :loading="loading"
      @reset="reset"
    >
      <template v-for="field in visibleFields" :key="field.key">
        <fieldset v-if="field.type === 'dateRange'" class="space-y-2">
          <legend class="text-sm font-medium text-default">{{ field.label }}</legend>
          <div class="grid grid-cols-2 gap-2">
            <UFormField label="Du" :ui="{ label: 'text-[13px] font-normal text-ink-soft' }">
              <UInput
                type="date"
                :model-value="model[field.from] || ''"
                :max="model[field.to] || undefined"
                :aria-label="`${field.label} : date de début`"
                @update:model-value="(v) => set(field.from, v)"
              />
            </UFormField>
            <UFormField label="Au" :ui="{ label: 'text-[13px] font-normal text-ink-soft' }">
              <UInput
                type="date"
                :model-value="model[field.to] || ''"
                :min="model[field.from] || undefined"
                :aria-label="`${field.label} : date de fin`"
                @update:model-value="(v) => set(field.to, v)"
              />
            </UFormField>
          </div>
        </fieldset>
        <UFormField v-else :label="field.label" :description="field.description">
          <USelect
            :model-value="model[field.key] ?? defaultOf(field)"
            :items="field.options"
            value-key="value"
            @update:model-value="(v) => set(field.key, v)"
          />
        </UFormField>
      </template>
    </ListFiltersSheet>
  </div>
</template>

<script setup lang="ts">
import type { ListFilterField } from '~/utils/list-filters';

/** Valeurs des filtres (un objet réactif : reactive({ role: roleRef, ... }) convient). */
const model = defineModel<Record<string, any>>({ default: () => ({}) });
const search = defineModel<string>('search', { default: '' });
const open = ref(false);

const props = defineProps<{
  fields?: ListFilterField[];
  searchLabel?: string;
  searchPlaceholder?: string;
  /** Nombre de résultats affiché sur le bouton du panneau ; absent = libellé neutre. */
  resultCount?: number | null;
  loading?: boolean;
}>();
const emit = defineEmits<{ reset: [] }>();

const visibleFields = computed(() => (props.fields ?? []).filter(f => !f.hidden));

function defaultOf(field: ListFilterField): string {
  return field.type === 'dateRange' ? '' : (field.default ?? 'all');
}

function set(key: string, value: unknown) {
  model.value[key] = value ?? '';
}

function shortDay(iso: string): string {
  const m = String(iso).match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (!m) return String(iso);
  return new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3])).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
}

function periodLabel(from?: string | null, to?: string | null): string {
  if (from && to) return from === to ? `Le ${shortDay(from)}` : `Du ${shortDay(from)} au ${shortDay(to)}`;
  if (from) return `À partir du ${shortDay(from)}`;
  return `Jusqu’au ${shortDay(to!)}`;
}

/** Étiquettes des filtres actifs (la recherche reste visible dans son champ). */
const chips = computed(() => {
  const out: { key: string; label: string }[] = [];
  for (const f of visibleFields.value) {
    if (f.type === 'dateRange') {
      const from = model.value[f.from];
      const to = model.value[f.to];
      if (from || to) out.push({ key: f.key, label: periodLabel(from, to) });
      continue;
    }
    const v = model.value[f.key] ?? defaultOf(f);
    if (v !== defaultOf(f)) out.push({ key: f.key, label: f.options.find(o => o.value === v)?.label ?? String(v) });
  }
  return out;
});

function remove(key: string) {
  const f = (props.fields ?? []).find(x => x.key === key);
  if (!f) return;
  if (f.type === 'dateRange') {
    model.value[f.from] = '';
    model.value[f.to] = '';
  } else {
    model.value[f.key] = defaultOf(f);
  }
}

function reset() {
  for (const f of props.fields ?? []) remove(f.key);
  emit('reset');
}

defineExpose({ reset, activeCount: computed(() => chips.value.length) });
</script>
