<script setup lang="ts">
const props = defineProps<{ faq?: Array<{ question: string; answer: string }> }>();
const openIndex = ref(-1);
const faqId = useId();

useHead(() => {
  const items = props.faq?.filter(item => item.question?.trim() && item.answer?.trim()) ?? [];
  if (!items.length) return { script: [] };
  return {
    script: [{
      key: 'public-profile-faq',
      type: 'application/ld+json',
      children: JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'FAQPage',
        mainEntity: items.map(item => ({
          '@type': 'Question',
          name: item.question,
          acceptedAnswer: { '@type': 'Answer', text: item.answer },
        })),
      }).replace(/</g, '\\u003c'),
    }],
  };
});
</script>

<template>
  <section v-if="faq?.length" aria-labelledby="profile-faq-title">
    <h2 id="profile-faq-title" class="text-xl font-medium tracking-[-0.02em] text-ink">Questions fréquentes</h2>
    <ul class="mt-5 grid gap-2">
      <li v-for="(item, index) in faq" :key="index" class="overflow-hidden rounded-[18px] transition-colors duration-300" :class="openIndex === index ? 'bg-mint' : 'bg-mist'">
        <button
          type="button"
          class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-[15px] font-semibold text-ink"
          :aria-expanded="openIndex === index"
          :aria-controls="`${faqId}-${index}`"
          @click="openIndex = openIndex === index ? -1 : index"
        >
          {{ item.question }}
          <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-white" aria-hidden="true">
            <UIcon name="i-lucide-plus" class="size-4 transition-transform duration-300" :class="openIndex === index ? 'rotate-45' : ''" />
          </span>
        </button>
        <div :id="`${faqId}-${index}`" class="grid transition-[grid-template-rows] duration-300 ease-out" :class="openIndex === index ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'" :inert="openIndex !== index">
          <p class="overflow-hidden px-5 text-sm leading-relaxed text-ink-soft" :class="openIndex === index ? 'pb-5' : ''">{{ item.answer }}</p>
        </div>
      </li>
    </ul>
  </section>
</template>
