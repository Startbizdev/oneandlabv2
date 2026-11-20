<template>
  <div role="group" :aria-label="ariaLabel" class="mb-6 inline-flex max-w-full gap-1 overflow-x-auto rounded-full bg-mist p-1">
    <button v-for="tab in tabs" :key="tab.value" type="button"
      :aria-pressed="modelValue === tab.value"
      class="min-h-10 shrink-0 rounded-full px-4 text-[13px] font-semibold transition-colors"
      :class="modelValue === tab.value
        ? 'bg-white text-ink shadow-[0_1px_2px_rgb(15_31_29/0.08)]'
        : 'text-ink-soft hover:text-ink'"
      @click="modelValue = modelValue === tab.value ? deselectTo : tab.value"
    >{{ tab.label }}</button>
  </div>
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  tabs: readonly { value: string; label: string }[];
  ariaLabel?: string;
  deselectTo?: string;
}>(), { ariaLabel: 'Filtrer par catégorie de soins', deselectTo: 'all' });
const modelValue = defineModel<string>({ required: true });
</script>
