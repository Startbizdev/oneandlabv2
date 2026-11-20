<template>
  <div>
    <!-- Hero bleu clair SEO : Infirmiers à [Ville] -->
    <section class="relative overflow-hidden px-4 pb-14 pt-10 sm:px-6 lg:px-10 lg:pb-20 lg:pt-16">
      <div class="mx-auto max-w-4xl text-center">
        <h1 class="mx-auto mb-5 max-w-[18ch] text-[clamp(2.25rem,4.4vw,3.75rem)] font-medium leading-[1.08] tracking-[-0.035em] text-ink">
          Infirmier à domicile à {{ cityLabel }}
        </h1>
        <p class="mx-auto mb-8 max-w-xl text-base leading-relaxed text-ink-soft sm:text-lg">
          Un infirmier près de chez vous, à {{ cityLabel }}. Soins et prises de sang. Vous réservez en ligne.
        </p>
        <UButton
          :to="appointmentNewUrl"
          color="neutral"
          size="xl"
          variant="solid"
          trailing-icon="i-lucide-arrow-right"
          class="w-full justify-center rounded-full px-7 font-semibold sm:w-auto"
        >
          Réserver une visite
        </UButton>
        <ul class="mt-8 flex flex-wrap justify-center gap-2 text-[13px] font-medium text-ink">
          <li class="inline-flex items-center gap-1.5 rounded-full bg-mist px-3 py-1.5">
            <UIcon name="i-lucide-badge-check" class="size-4 text-primary-700" />
            Demande en ligne
          </li>
          <li class="inline-flex items-center gap-1.5 rounded-full bg-mist px-3 py-1.5">
            <UIcon name="i-lucide-shield-check" class="size-4 text-primary-700" />
            Sans engagement
          </li>
          <li class="inline-flex items-center gap-1.5 rounded-full bg-mist px-3 py-1.5">
            <UIcon name="i-lucide-clock" class="size-4 text-primary-700" />
            Réservation en quelques minutes
          </li>
        </ul>
      </div>
    </section>

    <section class="relative overflow-hidden pb-20 pt-4">
      <div class="mx-auto max-w-[1600px] px-4 sm:px-6 lg:px-10">
        <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
          <div v-for="i in 6" :key="i" class="h-72 animate-pulse overflow-hidden rounded-[22px] bg-mist">
            <div class="h-40 bg-gray-200 dark:bg-gray-700" />
            <div class="p-4 space-y-2">
              <div class="h-5 bg-gray-200 dark:bg-gray-700 rounded w-3/4" />
            </div>
          </div>
        </div>

        <UAlert v-else-if="loadError" title="Impossible de charger les professionnels" description="Réessayez dans un instant pour consulter les profils disponibles." color="error" variant="soft">
          <template #actions><UButton color="neutral" variant="outline" @click="retry">Réessayer</UButton></template>
        </UAlert>
        <template v-else>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <PublicProfileCard
              v-for="nurse in nurses"
              :key="nurse.id"
              type="nurse"
              :slug="nurse.slug"
              :name="nurse.name"
              :profile-image-url="nurse.profile_image_url"
              :city="nurse.city"
              :presentation="nurse.presentation"
              :reviews-count="nurse.reviews_count ?? 0"
              :average-rating="nurse.average_rating ?? 0"
            />
          </div>
          <nav v-if="totalPages > 1" aria-label="Pages de professionnels" class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <UButton color="neutral" variant="outline" :disabled="pageNumber <= 1" @click="() => { pageNumber-- }">Précédent</UButton>
            <span class="text-sm text-gray-500">Page {{ pageNumber }} sur {{ totalPages }}</span>
            <UButton color="neutral" variant="outline" :disabled="pageNumber >= totalPages" @click="() => { pageNumber++ }">Suivant</UButton>
          </nav>
        </template>
      </div>
    </section>
    <SeoEditorial v-if="editorial" :article="editorial" />
  </div>
</template>

<script setup lang="ts">
import { getNurseCityArticle } from '~/seo/cities/nurses'

definePageMeta({ layout: 'default' })

const { appointmentNewUrl } = useAppointmentNewUrl()

const route = useRoute()

const ville = computed(() => (route.params.ville as string) || '')
const cityLabel = computed(() => {
  const v = ville.value
  if (!v) return ''
  return v.charAt(0).toUpperCase() + v.slice(1).toLowerCase()
})

const { profiles: nurses, loading, loadError, retry, pageNumber, totalPages } = await usePublicDirectory('nurses', ville)

if (!loadError.value && nurses.value.length === 0) {
  throw createError({ statusCode: 404, statusMessage: 'Aucun professionnel pour cette ville' })
}

const editorial = getNurseCityArticle(ville.value)
if (editorial) {
  useSeoEditorialPage(editorial, { medicalBusiness: true })
} else {
  useLandingSeo({
    title: `Infirmier libéral à domicile à ${cityLabel.value} | Cary`,
    description: `Trouvez un infirmier libéral à domicile à ${cityLabel.value}. Soins et prises de sang. Consultez les professionnels et demandez un rendez-vous en ligne.`,
    path: `/infirmier/ville/${ville.value}`,
    breadcrumbs: [
      { name: 'Accueil', path: '/' },
      { name: 'Infirmiers', path: '/infirmiers' },
    ],
    areaServed: cityLabel.value,
    medicalBusiness: true,
    robots: 'noindex, follow',
  })
}

</script>
