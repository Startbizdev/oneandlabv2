<template>
  <section
    class="relative grid gap-8 px-4 pb-14 pt-4 sm:px-6 lg:-mt-[88px] lg:min-h-[min(100svh,900px)] lg:grid-cols-[1fr_1.04fr] lg:gap-0 lg:p-0"
    :class="compact ? 'lg:!mt-0 lg:min-h-0 lg:grid-cols-1' : ''"
  >
    <!-- Texte -->
    <div class="flex flex-col lg:pb-10 lg:pl-10 lg:pr-10 lg:pt-[228px]" :class="compact ? 'items-center text-center lg:!pt-24' : ''">
      <p v-if="eyebrow" class="mb-5 animate-fade-up text-sm font-medium text-ink-soft">{{ eyebrow }}</p>
      <h1 class="max-w-[14ch] animate-fade-up text-[clamp(2.25rem,3.9vw,3.5rem)] font-medium leading-[1.14] tracking-[-0.03em] text-ink [animation-delay:60ms]" :class="compact ? 'max-w-[18ch]' : ''">
        <template v-if="titleParts">{{ titleParts[0] }}<LandingMark>{{ highlight }}</LandingMark>{{ titleParts[1] }}</template>
        <template v-else>{{ resolvedTitleText }}<template v-if="highlight">{{ ' ' }}<LandingMark>{{ highlight }}</LandingMark></template></template>
      </h1>
      <p class="mt-4 max-w-[38ch] animate-fade-up text-sm leading-relaxed text-ink-faint [animation-delay:120ms]">{{ description }}</p>
      <div class="mt-7 flex animate-fade-up flex-wrap items-center gap-2 [animation-delay:180ms]" :class="compact ? 'justify-center' : ''">
        <NuxtLink :to="primaryCta.to" class="group inline-flex min-h-11 items-center gap-2 rounded-full bg-ink px-5 text-[13px] font-semibold text-white transition-colors hover:bg-ink/85 lg:min-h-10">
          {{ primaryCta.label }}<UIcon name="i-lucide-arrow-right" class="size-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
        </NuxtLink>
        <NuxtLink v-if="secondaryCta" :to="secondaryCta.to" class="inline-flex min-h-11 items-center rounded-full bg-mint px-5 text-[13px] font-semibold text-ink transition-colors hover:bg-primary-100 lg:min-h-10">
          {{ secondaryCta.label }}
        </NuxtLink>
      </div>

      <div v-if="!compact" class="mt-14 flex animate-fade-up flex-col gap-4 [animation-delay:260ms] lg:mt-auto">
        <div v-if="resolvedStats[1]" class="flex items-center gap-3">
          <div v-if="proAvatars.length" class="flex -space-x-2.5" aria-hidden="true">
            <img v-for="a in proAvatars" :key="a" :src="a" alt="" class="size-10 rounded-full bg-mist object-cover ring-2 ring-white" width="80" height="80" loading="lazy" />
          </div>
          <span v-else class="flex size-10 items-center justify-center rounded-full bg-mint text-ink" aria-hidden="true"><UIcon name="i-lucide-users" class="size-4" /></span>
          <p class="text-sm leading-tight">
            <strong class="block font-semibold text-ink">{{ resolvedStats[1].num }}</strong>
            <span class="text-ink-faint">{{ resolvedStats[1].rest.trim() }}</span>
          </p>
        </div>
        <nav class="w-full max-w-md rounded-[20px] bg-mist p-1.5" aria-label="Rejoindre Cary en tant que professionnel">
          <p class="px-3 pb-1.5 pt-1 text-xs font-medium text-ink-soft">{{ partnerLabel }}</p>
          <ul class="grid gap-1.5" :class="partnerLinks.length === 3 ? 'grid-cols-3' : 'grid-cols-2'">
            <li v-for="link in partnerLinks" :key="link.to">
              <NuxtLink
                :to="link.to"
                class="group flex h-full min-h-[72px] flex-col justify-between gap-2 rounded-[14px] bg-white p-2.5 transition-[background-color,transform] duration-200 hover:-translate-y-0.5 hover:bg-mint focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-900"
              >
                <span class="flex items-center justify-between">
                  <span class="flex size-7 items-center justify-center rounded-full bg-mint text-ink transition-colors group-hover:bg-white" aria-hidden="true"><UIcon :name="link.icon" class="size-3.5" /></span>
                  <UIcon name="i-lucide-arrow-up-right" class="size-3.5 text-ink-faint transition-transform group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-ink" aria-hidden="true" />
                </span>
                <span class="text-[13px] font-semibold leading-tight text-ink">{{ link.label }}</span>
              </NuxtLink>
            </li>
          </ul>
        </nav>
      </div>
    </div>

    <!-- Photo + widgets -->
    <div v-if="!compact" class="relative min-h-[440px] animate-photo-in overflow-hidden rounded-[22px] bg-mist sm:min-h-[560px] lg:m-4 lg:ml-0 lg:min-h-0">
      <img :src="imageSrc" :alt="imageAlt" class="absolute inset-0 size-full object-cover" :class="imageObjectClass" width="1200" height="1600" fetchpriority="high" />
      <figure v-if="!hideQuote && resolvedQuote" class="absolute left-4 top-4 max-w-xs rounded-2xl bg-white p-4 text-sm text-ink shadow-[0_6px_24px_rgb(15_31_29/0.08)] lg:top-24">
        <blockquote>« {{ resolvedQuote.text }} »</blockquote>
        <figcaption class="mt-2 text-xs text-ink-faint">{{ resolvedQuote.author }}</figcaption>
      </figure>
      <div class="absolute bottom-4 right-4 flex w-[min(19rem,calc(100%-2rem))] flex-col gap-2 sm:bottom-5 sm:right-5">
        <div v-if="resolvedStats[0]" class="flex animate-fade-up items-center gap-3 rounded-2xl bg-white p-2 pr-4 shadow-[0_6px_24px_rgb(15_31_29/0.08)] [animation-delay:420ms]">
          <img src="/images/landing/pexels/soignante-vignette.webp" alt="" class="size-14 shrink-0 rounded-xl object-cover" width="112" height="112" loading="lazy" />
          <div class="min-w-0">
            <p class="text-sm font-semibold leading-tight text-ink">{{ resolvedStats[0].num }}</p>
            <p class="text-sm leading-tight text-ink">{{ resolvedStats[0].rest.trim() }}</p>
            <span class="mt-1.5 inline-block rounded-full bg-[#fdf3c4] px-2 py-0.5 text-[11px] font-medium text-ink">{{ journey.label }}</span>
          </div>
        </div>
        <div v-if="resolvedStats[2]" class="flex animate-fade-up items-center gap-3 rounded-2xl bg-white p-2 pr-4 shadow-[0_6px_24px_rgb(15_31_29/0.08)] [animation-delay:500ms]">
          <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-lilac text-ink" aria-hidden="true"><UIcon name="i-lucide-folder-open" class="size-4" /></span>
          <p class="text-sm text-ink"><span class="font-semibold">{{ resolvedStats[2].num }}</span>{{ resolvedStats[2].rest }}</p>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
interface HeroCta {
  label: string;
  to: string;
  icon?: string;
}

interface HeroStat {
  num: string;
  rest: string;
}

interface HeroQuote {
  text: string;
  author: string;
  ariaLabel?: string;
}

const props = withDefaults(
  defineProps<{
    eyebrow?: string;
    audience?: 'home' | 'patients' | 'nurses' | 'labs' | 'professionals' | 'contact';
    titleLines?: string[];
    highlight?: string;
    description?: string;
    primaryCta?: HeroCta;
    secondaryCta?: HeroCta;
    stats?: HeroStat[];
    imageSrc?: string;
    imageAlt?: string;
    imageObjectClass?: string;
    quote?: HeroQuote;
    hideQuote?: boolean;
    /** Masque la liste de stats (utile pages type tarifs). */
    hideStats?: boolean;
    compact?: boolean;
  }>(),
  {
    audience: 'home',
    titleLines: () => [],
    highlight: '',
    description: '',
    stats: () => [],
    imageObjectClass: 'object-[center_30%]',
    hideQuote: true,
    hideStats: false,
  },
);

const { appointmentNewUrl } = useAppointmentNewUrl();

const defaultPrimaryCta = computed<HeroCta>(() => ({
  label: 'Prendre rendez-vous',
  to: appointmentNewUrl.value,
}));

const defaultTitleLines = ['Les soins viennent'];
const defaultHighlight = 'à vous.';
const defaultDescription =
  'Prise de sang, pansement, injection : demandez vos soins à domicile et suivez votre rendez-vous dans un seul espace.';
const defaultImageSrc = '/images/landing/pexels/soignante-hero.webp';
const defaultImageAlt = 'Infirmier diplômé Cary préparant une visite à domicile';
const defaultStats: HeroStat[] = [
  { num: 'Plusieurs soins', rest: ' en une demande' },
  { num: 'Des professionnels', rest: ' dans votre secteur' },
  { num: 'Vos documents', rest: ' au même endroit' },
];

const resolvedTitleLines = computed(() =>
  props.titleLines && props.titleLines.length > 0 ? props.titleLines : defaultTitleLines,
);

const resolvedTitleText = computed(() => resolvedTitleLines.value.join(' '));

const resolvedStats = computed(() => {
  if (props.hideStats) return [];
  return props.stats && props.stats.length > 0 ? props.stats : defaultStats;
});

const primaryCta = computed<HeroCta>(() => props.primaryCta ?? defaultPrimaryCta.value);
const description = computed(() => props.description || defaultDescription);
const highlight = computed(() =>
  props.highlight !== undefined && props.highlight !== '' ? props.highlight : defaultHighlight,
);
const imageSrc = computed(() => props.imageSrc || defaultImageSrc);
const imageAlt = computed(() => props.imageAlt || defaultImageAlt);
const resolvedQuote = computed(() => props.quote);
const journeys = {
  home: { label: 'Votre santé, à domicile', title: 'Un seul endroit. Du soin au suivi.', steps: ['Choisissez vos soins', 'Proposez vos disponibilités', 'Retrouvez votre suivi'] },
  patients: { label: 'Pour vous et vos proches', title: 'Le soin commence chez vous.', steps: ['Une demande pour vos soins', 'Des disponibilités à proposer', 'Vos documents à retrouver'] },
  nurses: { label: 'Votre activité, votre rythme', title: 'Une tournée qui vous ressemble.', steps: ['Définissez votre secteur', 'Choisissez vos demandes', 'Organisez vos visites'] },
  labs: { label: 'Du laboratoire au domicile', title: 'Toute votre équipe au même endroit.', steps: ['Centralisez les demandes', 'Affectez vos préleveurs', 'Suivez les rendez-vous'] },
  professionals: { label: 'La continuité des soins', title: 'Gardez le lien après la consultation.', steps: ['Orientez vos patients', 'Organisez leurs soins', 'Suivez les patients liés'] },
  contact: { label: 'Parlons de votre besoin', title: 'Un contact, le bon interlocuteur.', steps: ['Choisissez votre sujet', 'Décrivez votre demande', 'Retrouvez notre réponse par email'] },
};
const journey = computed(() => journeys[props.audience]);
/** Vraies photos de professionnels Cary (annuaire public). */
const proAvatars = usePublicProAvatars(4);
/** Titre avec passage surligné au milieu (comme la référence) si `highlight` figure dans le titre. */
const titleParts = computed<[string, string] | null>(() => {
  const t = resolvedTitleText.value;
  const h = highlight.value;
  if (!h) return null;
  const i = t.indexOf(h);
  return i < 0 ? null : [t.slice(0, i), t.slice(i + h.length)];
});
/** Pilule « partenaires » : infirmiers et laboratoires reçoivent des RDV, chacun a sa page (les médecins ont la leur). */
const partnerLabel = computed(() => (props.audience === 'contact' ? 'Vous êtes professionnel ?' : 'Professionnel ? Rejoignez Cary'));
const partnerLinks = computed(() => [
  { label: 'Infirmier', to: '/pour-les-infirmiers', icon: 'i-lucide-stethoscope', audience: 'nurses' },
  { label: 'Laboratoire', to: '/pour-les-laboratoires', icon: 'i-lucide-flask-conical', audience: 'labs' },
  { label: 'Pro de santé', to: '/pour-les-professionnels', icon: 'i-lucide-user-round', audience: 'professionals' },
].filter((l) => l.audience !== props.audience));
</script>
