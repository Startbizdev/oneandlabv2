<template>
  <div>
    <LandingMaquetteHero seo-heading="Prise de sang à domicile, sur rendez-vous"
      audience="patients"
      eyebrow="Prélèvement sanguin"
      :title-lines="['La prise de sang', 'vient']"
      highlight="chez vous"
      description="Ordonnance, créneau choisi, confirmation par SMS et email. Un professionnel près de votre adresse se déplace pour le prélèvement."
      image-src="/images/landing/pexels/prise-de-sang-hero.webp"
      image-alt="Prise de sang au pli du coude"
      image-object-class="object-center"
      hide-quote
      :primary-cta="{ label: 'Réserver une prise de sang', to: appointmentNewUrl, icon: 'i-lucide-calendar-plus' }"
      :secondary-cta="{ label: 'Voir les laboratoires', to: '/laboratoires' }"
    />
    <LandingMaquettePatientFocus />

    <LandingMaquetteMarketingBackdrop>
      <LandingMaquetteGuides />
      <LandingMaquetteFaq
        v-if="faqItems.length"
        anchor-id="faq"
        :items="faqItems"
      />

      <LandingMaquetteInlineCta
        eyebrow="Prêt pour le prélèvement"
        title="Réservez votre visite"
        subtitle="Pas de compte obligatoire. Confirmation par email et SMS."
        :buttons="ctaButtons"
      />

      <SeoEditorial v-if="editorial" :article="editorial" />
    </LandingMaquetteMarketingBackdrop>
  </div>
</template>

<script setup lang="ts">
import { getSeoStaticPage } from '~/seo/pages'

definePageMeta({ layout: 'default' })

const { appointmentNewUrl } = useAppointmentNewUrl()
const editorial = getSeoStaticPage('/prise-de-sang-a-domicile')

if (editorial) {
  useLandingSeo({
    title: editorial.title,
    description: editorial.description,
    keywords: editorial.keywords,
    path: editorial.path,
    breadcrumbs: editorial.breadcrumbs,
  })
} else {
  useLandingSeo({
    title: 'Prise de sang à domicile : réserver un prélèvement | Cary',
    description:
      'Faites prélever votre sang chez vous. Ordonnance, créneau choisi, confirmation par SMS et email avec Cary.',
    path: '/prise-de-sang-a-domicile',
    breadcrumbs: [{ name: 'Accueil', path: '/' }],
  })
}

const faqItems = editorial?.faq ?? []

const ctaButtons = computed(() => [
  {
    label: 'Réserver une prise de sang',
    to: appointmentNewUrl.value,
    icon: 'i-lucide-calendar-plus',
    variant: 'solid' as const,
  },
  {
    label: 'Explorer les laboratoires',
    to: '/laboratoires',
    variant: 'outline' as const,
  },
])
</script>
