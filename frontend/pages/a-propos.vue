<template>
  <div>
    <LandingMaquetteHero
      seo-heading="À propos de Cary"
      audience="contact"
      :title-lines="['Le soin vient']"
      highlight="à domicile"
      description="Cary organise la venue d’un infirmier libéral ou d’un préleveur de laboratoire chez le patient. Une plateforme française, éditée à Marseille."
      image-src="/images/landing/pexels/a-propos-hero.webp"
      image-alt="Une soignante et une patiente consultent une tablette"
      image-object-class="object-[center_35%]"
      hide-quote
      hide-stats
      :primary-cta="{ label: 'Réserver une visite', to: appointmentNewUrl, icon: 'i-lucide-calendar-plus' }"
      :secondary-cta="{ label: 'Nous contacter', to: '/contact' }"
    />

    <section class="mx-auto max-w-[1600px] px-4 py-16 sm:px-6 lg:px-10 lg:py-24">
      <LandingStatement
        :parts="[
          { text: 'Ce que fait Cary : ' },
          { text: '', icon: 'i-lucide-house-plus' },
          { text: 'le bon professionnel, chez vous', strong: true },
          { text: '.' },
        ]"
      />
      <ul class="mt-14 grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-5">
        <li v-for="role in roles" :key="role.title" class="flex">
          <NuxtLink :to="role.to" class="flex w-full min-h-[200px] flex-col rounded-[18px] p-4 transition-colors" :class="role.tone">
            <span class="flex size-10 items-center justify-center rounded-full bg-white text-ink" aria-hidden="true"><UIcon :name="role.icon" class="size-4" /></span>
            <span class="mt-auto pt-6">
              <span class="block text-sm font-semibold leading-snug text-ink">{{ role.title }}</span>
              <span class="mt-1 block text-xs leading-snug text-ink-soft">{{ role.description }}</span>
            </span>
          </NuxtLink>
        </li>
      </ul>
    </section>

    <section v-if="facts.length" class="mx-auto max-w-[1600px] px-4 pb-16 sm:px-6 lg:px-10 lg:pb-24" aria-labelledby="chiffres">
      <h2 id="chiffres" class="text-[clamp(1.5rem,2.6vw,2rem)] font-medium tracking-[-0.02em] text-ink">Cary aujourd’hui</h2>
      <p class="mt-2 text-sm text-ink-faint">Chiffres lus en direct dans l’annuaire public et les avis.</p>
      <dl class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div v-for="fact in facts" :key="fact.label" class="rounded-[18px] bg-mist p-5">
          <dt class="text-sm text-ink-soft">{{ fact.label }}</dt>
          <dd class="mt-2 text-3xl font-medium tracking-[-0.03em] text-ink">{{ fact.value }}</dd>
        </div>
      </dl>
      <p v-if="cities.length" class="mt-6 text-sm text-ink-soft">
        Villes les plus représentées :
        <template v-for="(city, i) in cities" :key="city.slug">
          <NuxtLink v-if="cityHasPage(city.slug)" :to="`/infirmier/ville/${city.slug}`" class="font-semibold text-ink underline decoration-line underline-offset-4">{{ city.city }}</NuxtLink>
          <span v-else class="font-semibold text-ink">{{ city.city }}</span>{{ i < cities.length - 1 ? ', ' : '.' }}
        </template>
      </p>
    </section>

    <section class="mx-auto grid max-w-[1600px] gap-3 px-4 pb-20 sm:px-6 lg:grid-cols-2 lg:px-10 lg:pb-28">
      <div class="rounded-[22px] bg-ink p-6 text-white sm:p-8">
        <h2 class="text-xl font-medium">Qui édite Cary ?</h2>
        <p class="mt-3 text-sm leading-relaxed text-white/75">Cary est édité par la société ZENFACT (SAS), créée le 11 avril 2024, dont le siège est au 230 B avenue Corot, 13014 Marseille.</p>
        <NuxtLink to="/mentions-legales" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-white/85 hover:text-white">Mentions légales<UIcon name="i-lucide-arrow-up-right" class="size-4" aria-hidden="true" /></NuxtLink>
      </div>
      <div class="rounded-[22px] bg-mint p-6 sm:p-8">
        <h2 class="text-xl font-medium text-ink">Ce que Cary ne fait pas</h2>
        <p class="mt-3 text-sm leading-relaxed text-ink-soft">Cary ne remplace ni le médecin ni le laboratoire. L’ordonnance reste la référence, le professionnel qui se déplace réalise le geste, et les résultats d’analyses suivent le circuit du laboratoire.</p>
        <NuxtLink to="/guides" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-ink">Lire nos guides pratiques<UIcon name="i-lucide-arrow-right" class="size-4" aria-hidden="true" /></NuxtLink>
      </div>
      <div class="rounded-[22px] bg-mist p-6 sm:p-8 lg:col-span-2">
        <h2 class="text-xl font-medium text-ink">Nous joindre</h2>
        <p class="mt-3 text-sm leading-relaxed text-ink-soft">Par e-mail à <a href="mailto:contact@cary.bio" class="font-semibold text-ink underline decoration-line underline-offset-4">contact@cary.bio</a> ou via le <NuxtLink to="/contact" class="font-semibold text-ink underline decoration-line underline-offset-4">formulaire de contact</NuxtLink>. L’application est disponible sur iPhone.</p>
        <LandingAppBadges class="mt-5" />
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { listNurseCitySlugs } from '~/seo/cities/nurses'

definePageMeta({ layout: 'default' })

const { appointmentNewUrl } = useAppointmentNewUrl()
const config = useRuntimeConfig()

const roles = [
  { title: 'Patients et aidants', description: 'Réserver une prise de sang ou un soin à domicile, pour soi ou un proche.', icon: 'i-lucide-heart-handshake', to: '/pour-les-patients', tone: 'bg-mint hover:bg-primary-100' },
  { title: 'Infirmiers libéraux', description: 'Recevoir des demandes de soins dans leur zone et organiser leur tournée.', icon: 'i-lucide-syringe', to: '/pour-les-infirmiers', tone: 'bg-mist hover:bg-line' },
  { title: 'Laboratoires', description: 'Centraliser les prélèvements à domicile et affecter leurs préleveurs.', icon: 'i-lucide-flask-conical', to: '/pour-les-laboratoires', tone: 'bg-mist hover:bg-line' },
  { title: 'Pros de santé', description: 'Orienter leurs patients vers le domicile, ordonnances et résultats.', icon: 'i-lucide-stethoscope', to: '/pour-les-professionnels', tone: 'bg-lilac hover:bg-[#dde2f5]' },
  { title: 'Pharmacies', description: 'Recevoir des commandes avec ordonnance : retrait ou livraison.', icon: 'i-lucide-pill', to: '/pour-les-professionnels#professions', tone: 'bg-mist hover:bg-line' },
]

type DirectoryCity = { city: string; slug: string; count: number }
type Paginated = { pagination?: { total?: number } }

/** Chiffres réels (annuaire public + avis) ; une source indisponible est simplement omise. */
const { data } = await useAsyncData('a-propos-facts', async () => {
  const base = String(config.public.apiBase || '/api').replace(/\/$/, '')
  const apiBase = import.meta.server && base.startsWith('/') ? String(config.apiInternalBase).replace(/\/$/, '') : base
  const safe = <T>(p: Promise<T>) => p.catch(() => null)
  const [nurses, labs, cities, avis] = await Promise.all([
    safe($fetch<Paginated>(`${apiBase}/public/nurses`, { query: { limit: 1 }, timeout: 8000 })),
    safe($fetch<Paginated>(`${apiBase}/public/labs`, { query: { limit: 1 }, timeout: 8000 })),
    safe($fetch<{ data?: DirectoryCity[] }>(`${apiBase}/public/directory-cities`, { query: { kind: 'nurses' }, timeout: 8000 })),
    safe($fetch<{ cary: { stats: { average: number; total: number } }; appStore: { average: number; total: number } }>('/avis.json', { timeout: 8000 })),
  ])
  return {
    nurses: nurses?.pagination?.total ?? 0,
    labs: labs?.pagination?.total ?? 0,
    cities: (cities?.data ?? []).filter((c) => c.count > 0),
    avis,
  }
})

const nurseCitySlugs = new Set(listNurseCitySlugs())
const cityHasPage = (slug: string) => nurseCitySlugs.has(slug)

const cities = computed(() => [...(data.value?.cities ?? [])].sort((a, b) => b.count - a.count).slice(0, 6))

const facts = computed(() => {
  const d = data.value
  if (!d) return []
  const list: { label: string; value: string }[] = []
  if (d.nurses > 0) list.push({ label: 'Infirmiers avec une fiche publique', value: String(d.nurses) })
  if (d.labs > 0) list.push({ label: 'Laboratoires avec une fiche publique', value: String(d.labs) })
  if (d.cities.length > 0) list.push({ label: 'Villes où des infirmiers sont inscrits', value: String(d.cities.length) })
  const c = d.avis?.cary.stats
  const a = d.avis?.appStore
  const total = (c?.total ?? 0) + (a?.total ?? 0)
  if (total > 0) {
    const avg = ((c?.average ?? 0) * (c?.total ?? 0) + (a?.average ?? 0) * (a?.total ?? 0)) / total
    list.push({ label: `Note moyenne sur ${total} avis`, value: `${avg.toLocaleString('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 })}/5` })
  }
  return list
})

useLandingSeo({
  title: 'À propos de Cary : soins et prises de sang à domicile',
  description: 'Cary organise la venue d’un infirmier libéral ou d’un préleveur de laboratoire chez le patient. Plateforme française éditée par ZENFACT, à Marseille.',
  path: '/a-propos',
  breadcrumbs: [{ name: 'Accueil', path: '/' }],
})
useHead({
  script: [{
    key: 'about-organization',
    type: 'application/ld+json',
    textContent: JSON.stringify({
      '@context': 'https://schema.org',
      '@type': 'AboutPage',
      url: 'https://cary.bio/a-propos',
      inLanguage: 'fr-FR',
      about: {
        '@id': 'https://cary.bio/#organization',
        '@type': 'Organization',
        name: 'Cary',
        legalName: 'ZENFACT',
        foundingDate: '2024-04-11',
        email: 'contact@cary.bio',
        address: { '@type': 'PostalAddress', streetAddress: '230 B avenue Corot', postalCode: '13014', addressLocality: 'Marseille', addressCountry: 'FR' },
        sameAs: ['https://apps.apple.com/fr/app/id6778805884'],
      },
    }).replace(/</g, '\\u003c'),
  }],
})
</script>
