<template>
  <section class="px-4 pb-20 sm:px-6 lg:px-10 lg:pb-28" :class="outerClass">
    <div v-reveal class="mx-auto flex max-w-[1600px] flex-col gap-8 rounded-[24px] bg-mint px-6 py-10 sm:px-10 md:flex-row md:items-center md:justify-between md:py-12">
      <div class="max-w-xl">
        <LandingEyebrow v-if="eyebrow" class="bg-white">{{ eyebrow }}</LandingEyebrow>
        <h2 class="text-[clamp(1.625rem,2.8vw,2.25rem)] font-medium leading-[1.12] tracking-[-0.03em] text-ink text-balance" :class="eyebrow ? 'mt-4' : ''">{{ title }}</h2>
        <p v-if="subtitle" class="mt-3 text-base leading-relaxed text-ink-soft">{{ subtitle }}</p>
      </div>
      <div class="flex shrink-0 flex-col gap-3 sm:flex-row sm:flex-wrap">
        <LandingPillButton
          v-for="(btn, i) in buttons"
          :key="i"
          :to="btn.to"
          :label="btn.label"
          :leading-icon="btn.icon"
          :variant="btn.variant === 'outline' ? 'ghost' : 'dark'"
          :class="btn.variant === 'outline' ? 'bg-white' : ''"
        />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
withDefaults(
  defineProps<{
    eyebrow?: string;
    title: string;
    subtitle?: string;
    buttons: Array<{
      label: string;
      to: string;
      icon?: string;
      variant?: 'solid' | 'outline';
    }>;
    outerClass?: string;
  }>(),
  {
    outerClass: '',
  },
);
</script>
