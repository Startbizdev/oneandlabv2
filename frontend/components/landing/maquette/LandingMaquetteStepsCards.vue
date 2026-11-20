<template>
  <section :id="sectionId" class="scroll-mt-24 py-20 lg:py-28" :class="sectionClass">
    <div class="mx-auto max-w-[1600px] px-4 sm:px-6 lg:px-10">
      <div class="grid gap-6 lg:grid-cols-2 lg:items-end lg:gap-16">
        <LandingSectionHead v-reveal :eyebrow="eyebrow" :title="headingLines.join(' ')" />
        <p v-reveal class="text-base leading-relaxed text-ink-soft sm:text-[1.0625rem] lg:pb-1">{{ intro }}</p>
      </div>
      <div class="mt-12 grid gap-4 md:grid-cols-3">
        <LandingTile
          v-for="(card, i) in cards"
          :key="i"
          v-reveal="i * 90"
          :icon="card.icon"
          :title="card.title"
          :description="card.body"
          :tone="card.highlight ? 'mint' : 'mist'"
        />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
withDefaults(
  defineProps<{
    sectionId?: string;
    sectionClass?: string;
    eyebrow: string;
    headingLines: string[];
    intro: string;
    cards: Array<{
      highlight?: boolean;
      icon: string;
      title: string;
      body: string;
    }>;
  }>(),
  {
    sectionClass: '',
  },
);
</script>
