<template>
  <section :id="anchorId" class="scroll-mt-24 py-20 lg:py-28" :class="sectionClass">
    <div class="mx-auto grid max-w-[1600px] items-start gap-12 px-4 sm:px-6 lg:grid-cols-[1fr_1.6fr] lg:gap-16 lg:px-10">
      <div v-reveal class="lg:sticky lg:top-28">
        <LandingSectionHead
          eyebrow="Questions fréquentes"
          title="Les questions qu’on nous pose le plus"
          subtitle="Vous avez besoin d’aide ? Notre équipe peut vous accompagner."
        />
        <LandingPillButton to="/contact" label="Contacter le support" variant="soft" class="mt-8" />
      </div>
      <ul class="grid gap-3">
        <li v-for="(item, index) in items" :key="index" v-reveal="index * 60" class="overflow-hidden rounded-[20px] transition-colors duration-300" :class="openIndex === index ? 'bg-mint' : 'bg-mist'">
          <button
            type="button"
            class="flex w-full items-center justify-between gap-4 px-5 py-5 text-left text-base font-semibold text-ink sm:px-6"
            :aria-expanded="openIndex === index"
            :aria-controls="`${faqId}-${index}`"
            @click="toggle(index)"
          >
            {{ item.question }}
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-white text-ink" aria-hidden="true">
              <UIcon name="i-lucide-plus" class="size-4 transition-transform duration-300" :class="openIndex === index ? 'rotate-45' : ''" />
            </span>
          </button>
          <div
            :id="`${faqId}-${index}`"
            :aria-hidden="openIndex !== index"
            :inert="openIndex !== index"
            class="grid transition-[grid-template-rows] duration-300 ease-out"
            :class="openIndex === index ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
          >
            <div class="overflow-hidden">
              <p class="px-5 pb-6 text-[0.9375rem] leading-relaxed text-ink-soft sm:px-6">
                {{ item.answer }}
                <a v-if="item.sourceUrl" :href="item.sourceUrl" class="mt-3 block text-sm font-semibold text-ink underline underline-offset-4">{{ item.sourceLabel || 'En savoir plus' }}</a>
              </p>
            </div>
          </div>
        </li>
      </ul>
    </div>
  </section>
</template>

<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    items: Array<{ question: string; answer: string; sourceUrl?: string; sourceLabel?: string }>;
    anchorId?: string;
    sectionClass?: string;
  }>(),
  {
    anchorId: 'faq',
    sectionClass: '',
  },
);

const openIndex = ref(0);
const faqId = useId();

useHead(() => ({
  script: [{
    key: `faq-${props.anchorId}`,
    type: 'application/ld+json',
    children: JSON.stringify({
      '@context': 'https://schema.org', '@type': 'FAQPage',
      mainEntity: props.items.map(item => ({
        '@type': 'Question', name: item.question,
        acceptedAnswer: { '@type': 'Answer', text: item.answer },
      })),
    }).replace(/</g, '\\u003c'),
  }],
}));

function toggle(i: number) {
  openIndex.value = openIndex.value === i ? -1 : i;
}

watch(
  () => props.items,
  () => {
    openIndex.value = 0;
  },
  { deep: true },
);
</script>
