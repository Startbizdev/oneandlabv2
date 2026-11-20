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

    <div class="mt-14 grid gap-3 px-4 sm:px-6 lg:grid-cols-[320px_1fr] lg:pl-10 lg:pr-0">
      <!-- Les deux notes -->
      <div v-reveal class="flex flex-col justify-between gap-8 rounded-[22px] bg-ink p-6 text-white">
        <div v-if="data?.cary.stats.total" class="space-y-2">
          <p class="text-sm text-white/70">Avis patients Cary</p>
          <p class="text-5xl font-medium tracking-[-0.03em]">{{ formatScore(data.cary.stats.average) }}<span class="text-2xl text-white/60">/5</span></p>
          <LandingStars :value="data.cary.stats.average" class="flex" />
          <p class="text-sm text-white/70">{{ data.cary.stats.total }} avis après un rendez-vous</p>
        </div>
        <div v-if="data?.cary.stats.total && data?.appStore.total" class="h-px bg-white/15" aria-hidden="true" />
        <a v-if="data?.appStore.total" :href="data.appStore.url" target="_blank" rel="noopener" class="group space-y-2">
          <span class="inline-flex items-center gap-2 text-sm text-white/70">
            <svg viewBox="0 0 24 24" class="size-4" fill="currentColor" aria-hidden="true"><path d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.039 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701" /></svg>
            App Store
          </span>
          <p class="text-3xl font-medium tracking-[-0.03em]">{{ formatScore(data.appStore.average) }}<span class="text-lg text-white/60">/5</span></p>
          <LandingStars :value="data.appStore.average" class="flex" />
          <p class="inline-flex items-center gap-1.5 text-sm text-white/70 group-hover:text-white">
            {{ data.appStore.total }} notes · Voir l’application<UIcon name="i-lucide-arrow-up-right" class="size-3.5" aria-hidden="true" />
          </p>
        </a>
      </div>

      <!-- Tous les avis : deux rangées qui défilent ; pause au survol / au clavier ; défilement manuel si animations réduites -->
      <div
        class="group min-w-0 space-y-3 overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_4%,black_92%,transparent)] motion-reduce:overflow-x-auto motion-reduce:[mask-image:none]"
        aria-label="Avis des patients"
      >
        <div
          v-for="(row, r) in rows"
          :key="r"
          class="flex w-max gap-3 motion-safe:animate-marquee group-hover:[animation-play-state:paused] group-focus-within:[animation-play-state:paused]"
          :class="r === 1 ? '[animation-direction:reverse]' : ''"
        >
          <figure
            v-for="(item, i) in [...row, ...row]"
            :key="`${r}-${i}`"
            class="flex w-[300px] shrink-0 flex-col justify-between gap-5 rounded-[18px] p-5"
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

const caryScore = computed(() => {
  const s = data.value?.cary.stats;
  return s && s.total > 0 ? `${formatScore(s.average)}/5 sur ${s.total} avis.` : 'des soins appréciés.';
});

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
