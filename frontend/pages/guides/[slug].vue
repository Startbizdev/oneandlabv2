<template>
  <div v-if="guide">
    <article class="mx-auto max-w-[1600px] px-4 pb-10 pt-8 sm:px-6 lg:px-10 lg:pt-14">
      <nav aria-label="Fil d’Ariane" class="text-[13px] text-ink-faint">
        <NuxtLink to="/" class="hover:text-ink">Accueil</NuxtLink>
        <span aria-hidden="true"> / </span>
        <NuxtLink to="/guides" class="hover:text-ink">Guides</NuxtLink>
      </nav>

      <div class="mt-6 grid gap-10 lg:grid-cols-[minmax(0,1fr)_340px] lg:gap-16">
        <div class="min-w-0">
          <header>
            <p v-if="guide.category" class="mb-4 inline-flex rounded-full bg-mint px-3 py-1 text-xs font-medium text-ink">{{ guide.category }}</p>
            <h1 class="max-w-[22ch] text-[clamp(2rem,4vw,3.25rem)] font-medium leading-[1.08] tracking-[-0.035em] text-ink">{{ heading }}</h1>
            <p class="mt-5 max-w-[60ch] text-base leading-relaxed text-ink-soft sm:text-lg">{{ guide.description }}</p>
          </header>
          <img v-if="guide.image" :src="guide.image" alt="" class="mt-8 aspect-[16/9] w-full rounded-[22px] object-cover" width="1200" height="675" fetchpriority="high" />

          <!-- Sommaire : chaque section a une ancre (réponses directes reprises par les moteurs) -->
          <nav v-if="contentSections.length > 2" aria-label="Sommaire" class="mt-8 rounded-[20px] bg-mist p-5">
            <p class="text-sm font-semibold text-ink">Dans ce guide</p>
            <ol class="mt-3 grid gap-1.5 text-[15px] text-ink-soft sm:grid-cols-2">
              <li v-for="(section, i) in contentSections" :key="i">
                <a :href="`#${anchor(i)}`" class="hover:text-ink">{{ section.title }}</a>
              </li>
            </ol>
          </nav>

          <div class="mt-10 space-y-10">
            <section v-for="(section, i) in contentSections" :id="anchor(i)" :key="i" class="scroll-mt-28">
              <h2 class="text-[clamp(1.375rem,2.2vw,1.75rem)] font-medium leading-snug tracking-[-0.02em] text-ink">{{ section.title }}</h2>
              <p
                v-for="(paragraph, p) in section.paragraphs"
                :key="p"
                class="mt-3 max-w-[72ch] text-[16px] leading-relaxed"
                :class="p === 0 ? 'text-ink' : 'text-ink-soft'"
              >
                {{ paragraph }}
              </p>
            </section>
          </div>

          <section v-if="sources.length" class="mt-12 rounded-[20px] border border-line p-5" aria-labelledby="sources-title">
            <h2 id="sources-title" class="text-sm font-semibold text-ink">Sources</h2>
            <ul class="mt-3 space-y-2 text-sm text-ink-soft">
              <li v-for="(source, i) in sources" :key="i">
                <a v-if="source.url" :href="source.url" target="_blank" rel="noopener" class="underline decoration-line underline-offset-4 hover:text-ink">{{ source.label }}</a>
                <span v-else>{{ source.label }}</span>
              </li>
            </ul>
            <p class="mt-4 text-xs text-ink-faint">Ce guide donne des informations générales. Pour votre situation, demandez conseil à votre médecin, à votre laboratoire ou à votre pharmacien.</p>
          </section>
        </div>

        <aside class="lg:sticky lg:top-28 lg:self-start">
          <div class="rounded-[22px] bg-ink p-6 text-white">
            <p class="text-lg font-medium leading-snug">Un professionnel vient chez vous.</p>
            <p class="mt-2 text-sm text-white/70">Choisissez le soin et le créneau. Nous trouvons un infirmier ou un laboratoire près de chez vous.</p>
            <NuxtLink :to="appointmentNewUrl" class="mt-5 flex min-h-12 items-center justify-center gap-2 rounded-full bg-primary-500 px-5 text-sm font-semibold text-ink hover:bg-primary-400">
              Réserver une visite<UIcon name="i-lucide-arrow-right" class="size-4" aria-hidden="true" />
            </NuxtLink>
          </div>
          <div v-if="otherGuides.length" class="mt-4 rounded-[22px] bg-mist p-5">
            <p class="text-sm font-semibold text-ink">Autres guides</p>
            <ul class="mt-3 space-y-2">
              <li v-for="other in otherGuides" :key="other.path">
                <NuxtLink :to="other.path" class="text-[15px] text-ink-soft hover:text-ink">{{ guideHeading(other) }}</NuxtLink>
              </li>
            </ul>
          </div>
        </aside>
      </div>
    </article>

    <LandingMaquetteFaq v-if="guide.faq?.length" anchor-id="faq" :items="guide.faq" />
    <LandingMaquetteGuides :exclude="guide.path" :limit="3" />
  </div>
</template>

<script setup lang="ts">
import { getGuide, guideHeading, seoGuides } from '~/seo/guides'

definePageMeta({ layout: 'default' })

const route = useRoute()
const { appointmentNewUrl } = useAppointmentNewUrl()
const guide = getGuide(String(route.params.slug || ''))
if (!guide) {
  throw createError({ statusCode: 404, statusMessage: 'Guide introuvable' })
}

const heading = guideHeading(guide)

/** La section « Sources » est affichée à part, sous forme de liens. */
const isSources = (title: string) => /^sources?$/i.test(title.trim())
const contentSections = guide.sections.filter((section) => !isSources(section.title))
const sources = guide.sections
  .filter((section) => isSources(section.title))
  .flatMap((section) => section.paragraphs)
  .map((line) => {
    const match = line.match(/^(.*?)[\s–-]+(https?:\/\/\S+)\s*$/)
    return match ? { label: match[1]!.trim(), url: match[2]! } : { label: line, url: null }
  })

const otherGuides = seoGuides.filter((other) => other.path !== guide.path)
const anchor = (i: number) => `section-${i + 1}`

// La FAQ est rendue (et déclarée en JSON-LD) par LandingMaquetteFaq : pas de doublon ici.
useSeoEditorialPage({ ...guide, faq: undefined })
useHead({
  script: [{
    key: 'guide-article',
    type: 'application/ld+json',
    textContent: JSON.stringify({
      '@context': 'https://schema.org',
      '@type': 'Article',
      headline: heading,
      description: guide.description,
      inLanguage: 'fr-FR',
      ...(guide.image ? { image: `https://cary.bio${guide.image}` } : {}),
      mainEntityOfPage: `https://cary.bio${guide.path}`,
      publisher: { '@type': 'Organization', name: 'Cary', url: 'https://cary.bio' },
      citation: sources.filter((s) => s.url).map((s) => s.url),
    }).replace(/</g, '\\u003c'),
  }],
})
</script>
