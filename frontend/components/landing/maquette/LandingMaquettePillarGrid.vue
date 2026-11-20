<template>
  <section class="py-20 lg:py-28" :class="sectionClass">
    <div class="mx-auto max-w-[1600px] px-4 sm:px-6 lg:px-10">
      <LandingSectionHead v-reveal :eyebrow="eyebrow" :title="title" :subtitle="subtitle" />
      <div
        class="mt-12 grid gap-4"
        :class="{
          'sm:grid-cols-2 lg:grid-cols-4': columns === 4,
          'sm:grid-cols-2 lg:grid-cols-3': columns === 3,
          'sm:grid-cols-2': columns === 2,
        }"
      >
        <LandingTile
          v-for="(item, i) in items"
          :key="i"
          v-reveal="(i % 4) * 80"
          :icon="item.icon"
          :title="item.title"
          :description="item.description"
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
    items: { icon: string; title: string; description: string }[];
    columns?: 2 | 3 | 4;
    sectionClass?: string;
  }>(),
  {
    columns: 3,
    sectionClass: '',
  },
);
</script>
