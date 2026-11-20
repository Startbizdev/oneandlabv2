<template>
  <div :class="align === 'center' ? 'mx-auto max-w-3xl text-center' : 'max-w-2xl'">
    <LandingEyebrow v-if="eyebrow">{{ eyebrow }}</LandingEyebrow>
    <component
      :is="as"
      :id="headingId"
      class="text-[clamp(1.875rem,3.4vw,3rem)] font-medium leading-[1.1] tracking-[-0.03em] text-ink text-balance"
      :class="eyebrow ? 'mt-5' : ''"
    >
      <template v-if="parts">{{ parts[0] }}<LandingMark>{{ highlight }}</LandingMark>{{ parts[1] }}</template>
      <template v-else>{{ title }}</template>
    </component>
    <p v-if="subtitle" class="mt-5 text-base leading-relaxed text-ink-soft sm:text-[1.0625rem] text-pretty" :class="align === 'center' ? 'mx-auto max-w-xl' : 'max-w-xl'">
      {{ subtitle }}
    </p>
    <slot />
  </div>
</template>

<script setup lang="ts">
/** En-tête de section du site public. `highlight` : passage du titre surligné (doit figurer dans `title`). */
const props = withDefaults(
  defineProps<{
    title: string;
    highlight?: string;
    eyebrow?: string;
    subtitle?: string;
    align?: 'left' | 'center';
    as?: 'h1' | 'h2' | 'h3';
    headingId?: string;
  }>(),
  { align: 'left', as: 'h2' },
);

const parts = computed<[string, string] | null>(() => {
  if (!props.highlight) return null;
  const i = props.title.indexOf(props.highlight);
  return i < 0 ? null : [props.title.slice(0, i), props.title.slice(i + props.highlight.length)];
});
</script>
