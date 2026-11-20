<template>
  <div>
    <LandingMaquetteHero seo-heading="Professionnels de santé : orientez vos patients vers le domicile" audience="professionals"
      eyebrow="Pour les professionnels de santé"
      :title-lines="['Vos patients à domicile,']"
      highlight="le suivi avec vous"
      description="Organisez leurs soins à domicile et suivez les rendez-vous des patients liés à votre compte."
      image-src="/images/landing/pexels/pros-hero.webp"
      image-alt="Médecin prenant la tension d’un patient âgé"
      image-object-class="object-center"
      :primary-cta="{ label: 'Créer mon compte', to: '/pro/register', icon: 'i-lucide-stethoscope' }"
      :secondary-cta="{ label: 'Voir le parcours patient', to: '/pour-les-patients' }"
      :stats="proStats"
    />
  <LandingMaquetteProProfessions />
  <LandingMaquetteFeatures initial="pros" />
  <LandingMaquetteMarketingBackdrop>

    <LandingMaquettePillarGrid
      :images="['/images/landing/pexels/pros-consultation.webp', '/images/landing/pexels/pros-medecin.webp']"
      eyebrow="Synthèse"
      title="Moins de trajet pour eux. Moins de relances pour vous."
      subtitle="Vous restez sur le soin. Cary s’occupe du déplacement à domicile."
      :columns="4"
      :items="trustItems"
    />

    <LandingMaquettePillarGrid
      :images="['/images/landing/pexels/pros-dossier.webp', '/images/landing/pexels/pros-dentiste.webp']"
      eyebrow="Avantages"
      title="Utile au cabinet, sans nouvel usine à gaz"
      subtitle="Plus besoin d’enchaîner les appels pour trouver un infirmier ou un labo à domicile."
      :columns="3"
      :items="benefits"
    />

    <LandingMaquetteStepsCards
      image="/images/landing/pexels/pros-portrait.webp"
      eyebrow="Pour commencer"
      :heading-lines="['Trois étapes', 'pour vos patients qui ne peuvent plus se déplacer']"
      intro="Une fois votre dossier validé, vos patients réservent comme n’importe quel patient Cary."
      :cards="stepCards"
    />

    <LandingMaquetteReviews />

    <LandingMaquetteFaq anchor-id="faq" :items="faqItems" />

    <LandingMaquetteInlineCta
      eyebrow="Prêt à y aller ?"
      title="Un seul endroit pour orienter vers l’infirmier ou le laboratoire"
      subtitle="Inscription guidée. Notre équipe vous aide si votre situation sort de l’ordinaire."
      :buttons="ctaButtons"
    />
  </LandingMaquetteMarketingBackdrop>
  <SeoEditorial v-if="editorial" :article="editorial" />
  </div>
</template>

<script setup lang="ts">
import { getSeoStaticPage } from '~/seo/pages'

definePageMeta({ layout: 'default' });

const editorial = getSeoStaticPage('/pour-les-professionnels')

useLandingSeo({
  title: editorial?.title ?? 'Professionnels de santé : orientez vos patients vers le domicile | Cary',
  description:
    editorial?.description ??
    'Après la consultation, vos patients réservent une prise de sang ou un soin à domicile. Vous voyez où ça en est.',
  keywords:
    editorial?.keywords ??
    'médecin prescription domicile, kiné à domicile, professionnel santé Cary, prescription prélèvement',
  path: '/pour-les-professionnels',
  breadcrumbs: editorial?.breadcrumbs,
});

const proStats = [
  { num: 'RPPS', rest: ' vérifié à l’inscription' },
  { num: 'Un espace', rest: ' pour suivre vos orientations' },
  { num: 'RGPD', rest: ' données de santé protégées' },
];

const trustItems = [
  { icon: 'i-lucide-users', title: 'Un lien à leur donner', description: 'Après la consultation, ils réservent tout seuls.' },
  { icon: 'i-lucide-calendar', title: 'Vous pouvez aussi créer le rendez-vous', description: 'Depuis votre espace, si vous préférez le lancer vous-même.' },
  { icon: 'i-lucide-file-text', title: 'Vous voyez l’avancement', description: 'Quand le patient est lié à votre compte.' },
  { icon: 'i-lucide-shield', title: 'Données protégées', description: 'RGPD et hébergement adapté à la santé.' },
];

const benefits = [
  {
    icon: 'i-lucide-users',
    title: 'Orienter vos patients',
    description:
      'Ils réservent une prise de sang ou un soin infirmier à domicile, tout seuls, après votre indication.',
  },
  {
    icon: 'i-lucide-calendar',
    title: 'Créer le rendez-vous vous-même',
    description:
      'Depuis votre espace : type de soin et créneaux, si vous préférez lancer la demande.',
  },
  {
    icon: 'i-lucide-file-text',
    title: 'Suivre l’avancement',
    description:
      'Consultez l’historique lorsque le patient est rattaché à votre compte.',
  },
  {
    icon: 'i-lucide-badge-check',
    title: 'Votre fiche professionnelle',
    description:
      'Profession et RPPS : les patients voient qui les a orientés.',
  },
  {
    icon: 'i-lucide-shield',
    title: 'Données protégées',
    description:
      'Données de santé chiffrées, hébergement adapté aux usages médicaux français.',
  },
  {
    icon: 'i-lucide-handshake',
    title: 'Infirmiers et laboratoires partenaires',
    description:
      'Des professionnels qui se déplacent chez le patient pour les actes courants.',
  },
];

const stepCards = [
  {
    highlight: true,
    icon: 'i-lucide-file-edit',
    title: 'Vous vous inscrivez',
    body: 'Votre profession et votre numéro RPPS. Nous validons le dossier.',
  },
  {
    icon: 'i-lucide-layout-dashboard',
    title: 'Vous ouvrez votre espace',
    body: 'Créer une demande, suivre vos patients orientés.',
  },
  {
    icon: 'i-lucide-user-check',
    title: 'Vous leur indiquez Cary',
    body: 'Prise de sang ou soin infirmier à domicile, selon l’ordonnance.',
  },
];


const faqItems = [
  {
    question: 'Quelles professions peuvent s’inscrire ?',
    answer:
      'Médecin généraliste ou spécialiste, sage-femme, pharmacien, chirurgien-dentiste, infirmier IPA, ou une autre profession de santé que vous précisez à l’inscription. Les infirmiers libéraux et les laboratoires, qui reçoivent les rendez-vous, s’inscrivent depuis leur propre page.',
  },
  {
    question: 'Je suis infirmier IPA : quel compte est créé ?',
    answer:
      'Un compte infirmier. Vous indiquez un numéro Adeli ou RPPS, et vous pouvez recevoir des demandes de soins comme les autres infirmiers.',
  },
  {
    question: 'Je suis pharmacien : que m’apporte Cary ?',
    answer:
      'Vous recevez les commandes envoyées par les patients et les soignants, avec l’ordonnance jointe, et vous proposez le retrait en officine ou la livraison.',
  },
  {
    question: 'À quoi sert Cary pour un professionnel de santé ?',
    answer:
      'Cary met vos patients en relation avec des infirmiers et des laboratoires pour des soins à domicile. Vous orientez ou vous créez la demande. Ce sont eux qui réalisent le geste.',
  },
  {
    question: 'Est-ce payant pour moi ?',
    answer:
      'Les conditions vous sont indiquées à l’inscription. L’idée : orienter sans complexité inutile.',
  },
  {
    question: 'Comment je crée un rendez-vous ?',
    answer:
      'Depuis votre espace : type de soin et créneaux. Le patient peut aussi réserver seul après votre indication.',
  },
  {
    question: 'Les données sont-elles protégées ?',
    answer:
      'Oui. RGPD, limitées à ce qui sert la réservation ou le suivi convenu avec le patient.',
  },
  {
    question: 'Qui fait le soin ?',
    answer:
      'Les infirmiers et laboratoires partenaires. Vous restez le prescripteur.',
  },
];

const ctaButtons = [
  { label: 'Créer mon compte professionnel', to: '/pro/register', icon: 'i-lucide-stethoscope', variant: 'solid' as const },
  { label: 'Parler à l’équipe', to: '/contact', variant: 'outline' as const },
];
</script>
