<template>
  <NuxtLink
    :to="to"
    class="group inline-flex min-h-12 items-center justify-center gap-2.5 rounded-full text-sm font-semibold transition-[background-color,transform,color] duration-200 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-primary-900"
    :class="[variantClass, iconOnlyEnd ? 'py-1.5 pl-5 pr-1.5' : 'px-6 py-3']"
  >
    <UIcon v-if="leadingIcon" :name="leadingIcon" class="size-4 shrink-0" aria-hidden="true" />
    <span>{{ label }}</span>
    <span
      v-if="iconOnlyEnd"
      class="flex size-9 shrink-0 items-center justify-center rounded-full transition-transform duration-200 group-hover:translate-x-0.5"
      :class="variant === 'primary' ? 'bg-ink text-white' : 'bg-white text-ink'"
      aria-hidden="true"
    >
      <UIcon :name="icon" class="size-4" />
    </span>
  </NuxtLink>
</template>

<script setup lang="ts">
/** Bouton pilule du site public : `primary` (turquoise Cary), `soft` (teinte claire), `dark` (encre), `ghost`. */
const props = withDefaults(
  defineProps<{
    to: string;
    label: string;
    variant?: 'primary' | 'soft' | 'dark' | 'ghost';
    icon?: string;
    leadingIcon?: string;
    /** Flèche dans une pastille à droite (bouton principal d'une section). */
    arrow?: boolean;
  }>(),
  { variant: 'primary', icon: 'i-lucide-arrow-right', arrow: false },
);

const iconOnlyEnd = computed(() => props.arrow);
const variantClass = computed(() => ({
  primary: 'bg-primary-500 text-primary-950 hover:bg-primary-400',
  soft: 'bg-mint text-ink hover:bg-primary-100',
  dark: 'bg-ink text-white hover:bg-ink/90',
  ghost: 'text-ink hover:bg-mist',
}[props.variant]));
</script>
