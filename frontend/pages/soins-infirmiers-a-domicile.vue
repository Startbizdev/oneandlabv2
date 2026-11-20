<template>
  <div>
    <LandingMaquetteHero seo-heading="Soins infirmiers à domicile, sur rendez-vous"
      audience="patients"
      eyebrow="Soins infirmiers"
      :title-lines="['Les soins', 'viennent']"
      highlight="à domicile"
      description="Pansements, injections et actes prescrits. Choisissez vos disponibilités, un infirmier près de chez vous confirme la visite."
      image-src="/images/landing/pexels/soins-infirmiers-hero.webp"
      image-alt="Soignante prenant la tension d’une patiente chez elle"
      image-object-class="object-[30%_center]"
      hide-quote
      :primary-cta="{ label: 'Réserver un soin', to: appointmentNewUrl, icon: 'i-lucide-calendar-plus' }"
      :secondary-cta="{ label: 'Voir les infirmiers', to: '/infirmiers' }"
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
        eyebrow="On s’occupe de l’organisation"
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
const editorial = getSeoStaticPage('/soins-infirmiers-a-domicile')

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
    title: 'Soins infirmiers à domicile : réserver une visite | Cary',
    description:
      'Réservez des soins infirmiers à domicile. Créneau choisi, confirmation SMS et email, infirmier près de chez vous.',
    path: '/soins-infirmiers-a-domicile',
    breadcrumbs: [{ name: 'Accueil', path: '/' }],
  })
}

const faqItems = editorial?.faq ?? []

const ctaButtons = computed(() => [
  {
    label: 'Réserver un soin',
    to: appointmentNewUrl.value,
    icon: 'i-lucide-calendar-plus',
    variant: 'solid' as const,
  },
  {
    label: 'Explorer les infirmiers',
    to: '/infirmiers',
    variant: 'outline' as const,
  },
])
</script>
