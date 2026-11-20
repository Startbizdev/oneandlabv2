<template>
  <div>
    <LandingMaquetteHero audience="nurses"
      eyebrow="Pour les infirmiers et infirmières libéraux"
      :title-lines="['Vos tournées,']"
      highlight="bien organisées"
      description="Recevez des demandes près de vous. Choisissez vos rendez-vous et retrouvez tout pour votre tournée."
      image-src="https://images.unsplash.com/photo-1631815589968-fdb09a223b1e?w=900&h=1200&q=80&auto=format&fit=crop"
      image-alt="Infirmière souriante en blouse"
      image-object-class="object-[center_20%]"
      :primary-cta="{ label: 'Recevoir des demandes', to: '/nurse/register', icon: 'i-lucide-user-plus' }"
      :secondary-cta="{ label: 'Voir les tarifs', to: '#tarifs' }"
      :stats="nurseStats"
      :quote="nurseQuote"
    />
  <LandingMaquetteFeatures initial="nurses" />
  <LandingMaquetteMarketingBackdrop>

    <LandingMaquettePillarGrid
      :images="['/images/landing/pexels/soin-domicile-tension.webp', '/images/landing/landing-bento-nurse.png']"
      eyebrow="Vos tournées"
      title="Pensé pour vos tournées, pas contre elles"
      subtitle="Moins de paperasse. Vous gardez la main sur vos créneaux et votre rayon."
      :columns="4"
      :items="trustItems"
    />

    <LandingMaquettePillarGrid
      :images="['/images/landing/pexels/soin-domicile-patiente.webp', '/images/landing/landing-cary-cta-home-care.png']"
      eyebrow="Avantages"
      title="Ce que les infirmiers utilisent vraiment"
      :columns="3"
      :items="benefits"
    />

    <LandingMaquetteStepsCards
      image="/images/landing/pexels/soin-domicile-senior.webp"
      eyebrow="Pour commencer"
      :heading-lines="['Trois étapes', 'pour recevoir vos premières demandes']"
      intro="Vous déposez votre dossier. Nous le vérifions. Ensuite, les demandes arrivent."
      :cards="stepCards"
    />

    <LandingMaquetteReviews />

    <NursePricingSection />

    <LandingMaquetteFaq
      anchor-id="faq"
      :items="faqItems"
    />

    <LandingMaquetteInlineCta
      eyebrow="Rejoindre Cary"
      title="Recevez des demandes sur votre secteur"
      subtitle="Inscription en ligne. Une équipe à l’écoute. Tarifs transparents."
      :buttons="ctaButtons"
    />
  </LandingMaquetteMarketingBackdrop>
  <SeoEditorial v-if="editorial" :article="editorial" />
  </div>
</template>

<script setup lang="ts">
import { getSeoStaticPage } from '~/seo/pages'

definePageMeta({ layout: 'default' });

// Texte long de la page + celui de l’ancienne page tarifs (fusionnée, redirigée en 301 vers #tarifs).
const baseEditorial = getSeoStaticPage('/pour-les-infirmiers')
const tarifsEditorial = getSeoStaticPage('/pour-les-infirmiers/tarifs')
const editorial = baseEditorial
  ? { ...baseEditorial, sections: [...baseEditorial.sections, ...(tarifsEditorial?.sections ?? [])] }
  : tarifsEditorial
useLandingSeo({
  title:
    editorial?.title
    ?? 'Infirmiers libéraux : recevez des demandes à domicile | Cary',
  description:
    editorial?.description
    ?? 'Les demandes arrivent dans votre rayon. Vous acceptez ou refusez. Planning, adresses et documents au même endroit.',
  keywords:
    editorial?.keywords
    ?? 'infirmier domicile, IDEL Cary, plateforme infirmiers, soins infirmiers à domicile',
  path: '/pour-les-infirmiers',
  breadcrumbs: editorial?.breadcrumbs,
});

const nurseStats = [
  { num: '40+', rest: ' infirmiers déjà sur Cary' },
  { num: 'Votre rayon', rest: ' : seulement les demandes qui collent' },
  { num: 'Libre', rest: ' d’accepter ou de refuser' },
];

const nurseQuote = {
  text:
    "Plateforme fluide, je capte des soins dans ma zone sans paperasse supplémentaire. Le profil rassure les nouveaux patients.",
  author: 'Sophie M., IDEL à Lyon',
};

const trustItems = [
  {
    icon: 'i-lucide-users',
    title: 'Des patients sur votre chemin',
    description: 'Uniquement les demandes qui collent à vos déplacements.',
  },
  {
    icon: 'i-lucide-calendar',
    title: 'Un planning lisible',
    description: 'Vous indiquez vos disponibilités et ajustez votre charge.',
  },
  {
    icon: 'i-lucide-badge-check',
    title: 'Une fiche qui rassure',
    description: 'Compétences et rayon, visibles par les patients.',
  },
  {
    icon: 'i-lucide-headphones',
    title: 'Une équipe au bout du fil',
    description: 'Pour le démarrage et le quotidien.',
  },
];

const benefits = [
  {
    icon: 'i-lucide-map-pin',
    title: 'Vous fixez votre rayon',
    description: 'Et vous le changez quand votre charge change.',
  },
  {
    icon: 'i-lucide-star',
    title: 'Les avis travaillent pour vous',
    description: 'Les patients voient vos retours avant de réserver.',
  },
  {
    icon: 'i-lucide-bell',
    title: 'Vous êtes prévenu tout de suite',
    description: 'Nouvelle demande, confirmation, changement.',
  },
  {
    icon: 'i-lucide-layout-dashboard',
    title: 'Votre journée en un coup d’œil',
    description: 'Rendez-vous, demandes, suite de la tournée.',
  },
  {
    icon: 'i-lucide-shield-check',
    title: 'Dossiers protégés',
    description: 'Échanges traités comme des données de santé.',
  },
  {
    icon: 'i-lucide-line-chart',
    title: 'Vous voyez venir',
    description: 'Historique et charge, pour anticiper la semaine.',
  },
];

const stepCards = [
  {
    highlight: true,
    icon: 'i-lucide-file-edit',
    title: 'Vous vous inscrivez',
    body: 'Compte et dossier professionnel, en ligne.',
  },
  {
    icon: 'i-lucide-shield-check',
    title: 'Nous vérifions',
    body: 'Notre équipe active votre fiche une fois les informations confirmées.',
  },
  {
    icon: 'i-lucide-bell',
    title: 'Vous recevez des demandes',
    body: 'Vous acceptez selon vos disponibilités.',
  },
];


const faqItems = [
  {
    question: 'Cary remplace-t-il mon activité ?',
    answer:
      'Non. C’est un canal de plus. Vous restez libéral, responsable de vos actes.',
  },
  {
    question: 'Comment m’inscrire ?',
    answer:
      'En ligne : identité professionnelle, zone, pièces demandées au fil du formulaire.',
  },
  {
    question: 'Comment je choisis ma zone ?',
    answer:
      'Vous réglez un rayon adapté à vos tournées. Vous pouvez le changer.',
  },
  {
    question: 'Combien ça coûte ?',
    answer:
      'Une offre gratuite limitée, et une offre Pro. Détail dans la section Tarifs de cette page. Sans engagement.',
  },
  {
    question: 'Puis-je refuser ?',
    answer: 'Oui. Vous restez libre d’accepter ou non.',
  },
  // Questions de l’ancienne page tarifs (fusionnée)
  {
    question: 'Comment marche l’essai de 30 jours ?',
    answer:
      'Lors d’un premier abonnement éligible, vous découvrez Pro pendant 30 jours. Les dates et le montant à venir sont indiqués avant confirmation du paiement. Un essai déjà utilisé ne se renouvelle pas.',
  },
  {
    question: 'Puis-je changer d’offre ?',
    answer:
      'Vous pouvez annuler Pro depuis votre espace et retrouver le pack Découverte à la fin de la période déjà souscrite. Votre compte reste accessible.',
  },
  {
    question: 'Comment suis-je facturé ?',
    answer:
      'Sur le site, le paiement mensuel est géré par Stripe. Le premier paiement intervient à la fin d’un essai éligible, ou dès la souscription si vous avez déjà utilisé votre essai. Dans l’application, retrouvez les conditions indiquées par l’App Store ou Google Play avant de confirmer.',
  },
  {
    question: 'Et après les 30 jours ?',
    answer:
      'Pro continue au tarif en vigueur, sauf si vous avez annulé.',
  },
];

const ctaButtons = [
  { label: 'Recevoir des demandes', to: '/nurse/register', icon: 'i-lucide-user-plus', variant: 'solid' as const },
  { label: 'Voir les tarifs', to: '#tarifs', variant: 'outline' as const },
];
</script>
