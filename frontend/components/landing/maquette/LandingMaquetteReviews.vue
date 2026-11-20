<template>
  <section v-if="hasContent" id="avis" class="scroll-mt-24 py-20 lg:py-28">
    <div v-reveal class="px-4 sm:px-6 lg:px-10">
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

    <div class="mx-auto mt-14 grid max-w-[1600px] items-stretch gap-3 px-4 sm:px-6 lg:grid-cols-[300px_minmax(0,1fr)] lg:px-10">
      <!-- Une seule note : moyenne pondérée des avis Cary et des notes App Store -->
      <div v-reveal class="flex flex-col justify-between gap-6 rounded-[18px] bg-ink p-6 text-white">
        <p class="text-sm text-white/70">Note moyenne</p>
        <div class="space-y-2">
          <p class="text-6xl font-medium tracking-[-0.03em]">{{ formatScore(overall.average) }}<span class="text-2xl text-white/60">/5</span></p>
          <LandingStars :value="overall.average" class="flex" />
          <p class="text-sm text-white/70">{{ overall.total }} avis de patients</p>
        </div>
        <a v-if="data?.appStore.total" :href="data.appStore.url" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-sm font-semibold text-white/80 hover:text-white">
          Voir l’application<UIcon name="i-lucide-arrow-up-right" class="size-4" aria-hidden="true" />
        </a>
      </div>

      <!-- Tous les avis : deux rangées qui défilent ; pause au survol / au clavier ; défilement manuel si animations réduites -->
      <div
        class="group flex min-w-0 flex-col gap-3 overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_4%,black_92%,transparent)] motion-reduce:overflow-x-auto motion-reduce:[mask-image:none]"
        aria-label="Avis des patients"
      >
        <div
          v-for="(row, r) in rows"
          :key="r"
          class="flex w-max flex-1 items-stretch gap-3 motion-safe:animate-marquee group-hover:[animation-play-state:paused] group-focus-within:[animation-play-state:paused]"
          :class="r === 1 ? '[animation-direction:reverse]' : ''"
        >
          <figure
            v-for="(item, i) in [...row, ...row]"
            :key="`${r}-${i}`"
            class="flex min-h-[200px] w-[300px] shrink-0 flex-col justify-between gap-5 rounded-[18px] p-5"
            :class="toneFor(i)"
            :aria-hidden="i >= row.length"
          >
            <div>
              <LandingStars :value="item.rating" />
              <blockquote class="mt-3 line-clamp-4 text-[15px] leading-relaxed text-ink">« {{ item.comment }} »</blockquote>
            </div>
            <figcaption class="flex items-center justify-between gap-3 text-sm">
              <span><span class="block font-semibold text-ink">{{ item.name }}</span><span class="block text-xs text-ink-soft">{{ item.sourceLabel }}</span></span>
              <span class="shrink-0 rounded-full bg-white px-2.5 py-1 text-[11px] font-semibold text-ink">{{ item.source === 'apple' ? 'App Store' : 'Cary' }}</span>
            </figcaption>
          </figure>
        </div>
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
type ReviewCard = { rating: number; comment: string; name: string; source: 'cary' | 'apple'; sourceLabel: string };

const { data } = await useFetch<ReviewsPayload>('/avis.json', { key: 'public-reviews', server: true });

function formatScore(n: number): string {
  return n.toLocaleString('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
}

/** Une seule note pour le visiteur : moyenne des deux sources pondérée par leur nombre d'avis. */
const overall = computed(() => {
  const c = data.value?.cary.stats ?? { average: 0, total: 0 };
  const a = data.value?.appStore ?? { average: 0, total: 0 };
  const total = c.total + a.total;
  return { total, average: total > 0 ? (c.average * c.total + a.average * a.total) / total : 0 };
});

const caryScore = computed(() =>
  overall.value.total > 0 ? `${formatScore(overall.value.average)}/5 sur ${overall.value.total} avis.` : 'des soins appréciés.',
);

/** Tous les avis : les plus parlants d'abord, un avis App Store glissé tous les deux avis Cary. */
const allReviews = computed<ReviewCard[]>(() => {
  const byLength = (a: ReviewCard, b: ReviewCard) => b.comment.length - a.comment.length;
  const cary: ReviewCard[] = (data.value?.cary.items ?? []).map((r): ReviewCard => ({
    rating: r.rating, comment: r.comment, name: r.name, source: 'cary',
    sourceLabel: r.type === 'nurse' ? 'Soins infirmiers à domicile' : 'Prise de sang à domicile',
  })).sort(byLength);
  const apple: ReviewCard[] = (data.value?.appStore.items ?? []).map((r): ReviewCard => ({
    rating: r.rating, comment: r.comment, name: r.name, source: 'apple', sourceLabel: 'Patient · application',
  })).sort(byLength);
  const mixed: ReviewCard[] = [];
  let a = 0;
  cary.forEach((item, i) => {
    mixed.push(item);
    if (i % 2 === 1 && apple[a]) mixed.push(apple[a++]);
  });
  while (apple[a]) mixed.push(apple[a++]);
  return mixed;
});

/** Deux rangées de longueur égale (une seule s'il y a peu d'avis). */
const rows = computed<ReviewCard[][]>(() => {
  const list = allReviews.value;
  if (list.length < 6) return list.length ? [list] : [];
  return [list.filter((_, i) => i % 2 === 0), list.filter((_, i) => i % 2 === 1)];
});

const tones = ['bg-mist', 'bg-mint', 'bg-mist', 'bg-lilac'];
function toneFor(i: number): string {
  return tones[i % tones.length] ?? 'bg-mist';
}

const hasContent = computed(() => allReviews.value.length > 0 || (data.value?.appStore.total ?? 0) > 0);
</script>
