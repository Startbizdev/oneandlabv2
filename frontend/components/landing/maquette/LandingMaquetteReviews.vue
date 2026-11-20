<template>
  <section v-if="hasContent" id="avis" class="scroll-mt-24 px-4 py-20 sm:px-6 lg:px-10 lg:py-28">
    <div class="mx-auto max-w-[1600px]">
      <div v-reveal>
        <LandingStatement
          :parts="[
            { text: 'Ce que les patients en disent : ' },
            { text: '', icon: 'i-lucide-star', tone: 'sun' },
            { text: caryScore, strong: true },
          ]"
        />
        <p class="mx-auto mt-5 max-w-[46ch] text-center text-xs leading-relaxed text-ink-faint">
          Avis laissés dans Cary après un rendez-vous, et notes de l’application sur l’App Store.
        </p>
      </div>

      <div class="mt-14 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <a
          v-if="data?.appStore.total"
          v-reveal
          :href="data.appStore.url"
          target="_blank"
          rel="noopener"
          class="group flex min-h-[220px] flex-col justify-between rounded-[18px] bg-ink p-6 text-white sm:row-span-2"
        >
          <span class="flex items-center gap-2 text-sm text-white/70">
            <svg viewBox="0 0 24 24" class="size-5" fill="currentColor" aria-hidden="true"><path d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.039 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701" /></svg>
            App Store
          </span>
          <span>
            <span class="block text-5xl font-medium tracking-[-0.03em]">{{ formatScore(data.appStore.average) }}<span class="text-2xl text-white/60">/5</span></span>
            <LandingStars :value="data.appStore.average" class="mt-2 flex" />
            <span class="mt-2 block text-sm text-white/70">{{ data.appStore.total }} notes sur l’App Store</span>
          </span>
          <span class="inline-flex items-center gap-1.5 text-sm font-semibold">Voir l’application<UIcon name="i-lucide-arrow-up-right" class="size-4 transition-transform group-hover:-translate-y-0.5 group-hover:translate-x-0.5" aria-hidden="true" /></span>
        </a>

        <figure
          v-for="(r, i) in reviews"
          :key="`${r.source}-${i}`"
          v-reveal="(i % 4) * 70"
          class="flex flex-col justify-between gap-6 rounded-[18px] p-6"
          :class="i === 1 ? 'bg-mint' : i === 4 ? 'bg-lilac' : 'bg-mist'"
        >
          <div>
            <LandingStars :value="r.rating" />
            <blockquote class="mt-4 text-[15px] leading-relaxed text-ink">« {{ r.comment }} »</blockquote>
          </div>
          <figcaption class="text-sm">
            <span class="font-semibold text-ink">{{ r.name }}</span>
            <span class="block text-xs text-ink-soft">{{ r.sourceLabel }}</span>
          </figcaption>
        </figure>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
/** Vrais avis : patients Cary (avis visibles) + App Store. Aucun avis inventé ; section masquée si aucune source ne répond. */
type ReviewsPayload = {
  cary: { stats: { average: number; total: number }; items: Array<{ rating: number; comment: string; name: string; type: 'nurse' | 'lab' }> };
  appStore: { url: string; average: number; total: number; items: Array<{ rating: number; comment: string; name: string; title: string }> };
};

const props = withDefaults(defineProps<{ max?: number }>(), { max: 7 });

const { data } = await useFetch<ReviewsPayload>('/avis.json', { key: 'public-reviews', server: true });

function formatScore(n: number): string {
  return n.toLocaleString('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
}

const caryScore = computed(() => {
  const s = data.value?.cary.stats;
  return s && s.total > 0 ? `${formatScore(s.average)}/5 sur ${s.total} avis.` : 'des soins appréciés.';
});

const reviews = computed(() => {
  const cary = (data.value?.cary.items ?? []).map((r) => ({
    ...r,
    source: 'cary',
    sourceLabel: r.type === 'nurse' ? 'Soins infirmiers à domicile' : 'Prise de sang à domicile',
  }));
  const apple = (data.value?.appStore.items ?? []).map((r) => ({ ...r, source: 'apple', sourceLabel: 'Avis App Store' }));
  // Alterne les sources pour un mur d'avis varié.
  const mixed: Array<{ rating: number; comment: string; name: string; source: string; sourceLabel: string }> = [];
  for (let i = 0; i < Math.max(cary.length, apple.length); i++) {
    if (cary[i]) mixed.push(cary[i]);
    if (apple[i]) mixed.push(apple[i]);
  }
  return mixed.slice(0, props.max);
});

const hasContent = computed(() => reviews.value.length > 0 || (data.value?.appStore.total ?? 0) > 0);
</script>
