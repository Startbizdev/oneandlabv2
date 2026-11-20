<template>
  <div class="bg-white">
    <div class="mx-auto max-w-3xl px-4 pb-20 pt-8 sm:px-6 lg:pt-14">
      <NuxtLink
        v-if="!embedded"
        to="/"
        class="mb-10 inline-flex min-h-10 items-center gap-1.5 rounded-full bg-mist px-4 text-[13px] font-medium text-ink-soft transition-colors hover:bg-line hover:text-ink"
      >
        <UIcon name="i-lucide-arrow-left" class="w-4 h-4" />
        Retour à l'accueil
      </NuxtLink>

      <header class="mb-10">
        <h1 class="text-[clamp(2rem,3.6vw,3rem)] font-medium leading-[1.1] tracking-[-0.03em] text-ink">
          Mentions légales
        </h1>
        <p class="mt-4 inline-flex rounded-full bg-mint px-3 py-1 text-xs font-medium text-ink">
          Dernière mise à jour : octobre 2026
        </p>
      </header>

      <div class="space-y-10 text-[15px] leading-relaxed text-ink-soft">
        <!-- 1. Éditeur -->
        <section class="border-b border-line pb-10">
          <h2 class="mb-4 text-xl font-medium tracking-[-0.01em] text-ink">
            1. Éditeur du site
          </h2>
          <p class="mb-2">
            <strong class="text-ink">Cary</strong> est exploité par :
          </p>
          <ul class="list-none space-y-1 text-gray-600">
            <li><strong class="text-ink-soft">Dénomination :</strong> ZENFACT</li>
            <li><strong class="text-ink-soft">Forme juridique :</strong> Société par Actions Simplifiée (SAS)</li>
            <li><strong class="text-ink-soft">Siège social :</strong> 230 B avenue Corot, 13014 Marseille</li>
            <li><strong class="text-ink-soft">SIREN :</strong> 927 659 508</li>
            <li><strong class="text-ink-soft">SIRET :</strong> 927 659 508 00018</li>
            <li><strong class="text-ink-soft">N° TVA intracommunautaire :</strong> FR36 927 659 508</li>
            <li><strong class="text-ink-soft">Date de création :</strong> 11 avril 2024</li>
            <li><strong class="text-ink-soft">Activité (NAF) :</strong> 82.11Z – Services administratifs combinés de bureau</li>
          </ul>
          <p class="mt-4">
            Exploitation de la plateforme Cary (mise en relation patients / professionnels de santé / laboratoires), hébergement et traitement de données de santé conformes HDS, médiation et coordination dans le secteur de la santé.
          </p>
        </section>

        <!-- 2. Objet du site -->
        <section class="border-b border-line pb-10">
          <h2 class="mb-4 text-xl font-medium tracking-[-0.01em] text-ink">
            2. Objet du site
          </h2>
          <p>
            Le site Cary (« le Site ») est une plateforme en ligne destinée à mettre en relation des patients et des professionnels de santé (laboratoires partenaires, infirmiers) pour la réalisation de prélèvements sanguins et de soins infirmiers à domicile. Notre mission est de simplifier l'accès à des services de santé de qualité tout en offrant une expérience utilisateur optimisée.
          </p>
        </section>

        <!-- 3. Hébergeur -->
        <section class="border-b border-line pb-10">
          <h2 class="mb-4 text-xl font-medium tracking-[-0.01em] text-ink">
            3. Hébergeur
          </h2>
          <ul class="list-none space-y-1">
            <li><strong class="text-ink-soft">Nom :</strong> Amazon Web Services (AWS)</li>
            <li><strong class="text-ink-soft">Région :</strong> eu-west-3 (Paris, France)</li>
            <li><strong class="text-ink-soft">Siège social AWS EMEA :</strong> 38 avenue John F. Kennedy, L-1855 Luxembourg</li>
            <li><strong class="text-ink-soft">Contact :</strong> <a href="https://aws.amazon.com/contact-us/" class="text-ink underline underline-offset-4" target="_blank" rel="noopener noreferrer">aws.amazon.com/contact-us</a></li>
          </ul>
          <p class="mt-4 p-3 rounded-lg bg-gray-100 border border-gray-200 text-sm">
            La plateforme Cary est hébergée sur AWS en région Europe (Paris). L'infrastructure respecte les normes de sécurité en vigueur et les exigences applicables à l'<strong>hébergement de données de santé (HDS)</strong>.
          </p>
        </section>

        <!-- 4. Propriété intellectuelle -->
        <section class="border-b border-line pb-10">
          <h2 class="mb-4 text-xl font-medium tracking-[-0.01em] text-ink">
            4. Propriété intellectuelle
          </h2>
          <p>
            L'ensemble des contenus du Site (textes, images, logos, graphismes, vidéos, icônes, etc.) sont la propriété exclusive de Cary ou de ses partenaires. Toute reproduction, représentation, modification ou exploitation, partielle ou totale, sans autorisation écrite préalable est interdite. Toute infraction est passible de poursuites judiciaires.
          </p>
        </section>

        <!-- 5. Inscription des professionnels -->
        <section class="border-b border-line pb-10">
          <h2 class="mb-4 text-xl font-medium tracking-[-0.01em] text-ink">
            5. Inscription des professionnels
          </h2>
          <p class="mb-3">
            Les laboratoires et infirmiers souhaitant proposer leurs services via Cary doivent créer un compte professionnel et fournir les documents requis pour valider leur inscription (agrément, autorisations, informations administratives). Ils s'engagent à respecter les normes professionnelles, déontologiques et les règles de confidentialité des données des patients.
          </p>
        </section>

        <!-- 6. Protection des données -->
        <section class="border-b border-line pb-10">
          <h2 class="mb-4 text-xl font-medium tracking-[-0.01em] text-ink">
            6. Protection des données personnelles
          </h2>
          <p>
            Cary, en tant que responsable du traitement, s'engage à garantir la confidentialité et la sécurité des données personnelles collectées via le Site. Pour en savoir plus, consultez notre
            <NuxtLink to="/politique-confidentialite" class="font-semibold text-ink underline underline-offset-4">
              politique de confidentialité
            </NuxtLink>.
          </p>
        </section>

        <!-- 7. Responsabilités -->
        <section class="border-b border-line pb-10">
          <h2 class="mb-4 text-xl font-medium tracking-[-0.01em] text-ink">
            7. Responsabilités
          </h2>
          <p class="mb-3">
            Cary s'efforce de fournir des informations exactes et à jour. La société ne saurait toutefois être tenue responsable :
          </p>
          <ul class="list-disc pl-5 space-y-2">
            <li>des relations contractuelles ou litiges entre patients et professionnels ;</li>
            <li>des dommages résultant de l'accès ou de l'utilisation du Site ;</li>
            <li>des erreurs ou omissions dans les contenus.</li>
          </ul>
        </section>

        <!-- 8. Assistant Cary -->
        <section class="border-b border-line pb-10">
          <h2 class="mb-4 text-xl font-medium tracking-[-0.01em] text-ink">
            8. Assistant Cary (intelligence artificielle)
          </h2>
          <p class="mb-3">
            L’application mobile propose un assistant conversationnel fondé sur l’intelligence artificielle. Il aide à comprendre et à s’organiser : rendez-vous, préparation d’un prélèvement, explication d’un compte rendu d’analyses, conseils généraux de santé et de prévention, et, pour les professionnels, synthèses de dossier et aide à la cotation.
          </p>
          <ul class="list-disc pl-5 space-y-2">
            <li><strong class="text-ink-soft">Pas un avis médical.</strong> L’assistant n’établit aucun diagnostic, ne prescrit aucun traitement et ne remplace pas une consultation. Pour toute décision concernant votre santé, contactez votre médecin ou le professionnel qui vous suit.</li>
            <li><strong class="text-ink-soft">Urgence.</strong> En cas d’urgence, appelez le 15 (SAMU) ou le 112. En cas de pensées suicidaires, appelez le 3114. L’assistant n’est pas un service d’urgence.</li>
            <li><strong class="text-ink-soft">Résultats d’analyses.</strong> Les explications fournies sont générales et ne tiennent pas compte de l’ensemble de votre situation clinique : seul votre médecin peut les interpréter pour vous.</li>
            <li><strong class="text-ink-soft">Cotation des actes.</strong> Les indications de cotation données aux professionnels sont établies à partir de la nomenclature officielle de l’Assurance Maladie (NGAP). Elles sont indicatives : le professionnel reste seul responsable de la cotation et de la facturation de ses actes.</li>
            <li><strong class="text-ink-soft">Validation par l’utilisateur.</strong> L’assistant ne réserve, ne modifie et n’enregistre rien seul : chaque action est vérifiée et confirmée par l’utilisateur dans l’application.</li>
            <li><strong class="text-ink-soft">Limites.</strong> Comme tout système d’intelligence artificielle, l’assistant peut se tromper. Ses réponses doivent être vérifiées.</li>
          </ul>
          <p class="mt-4">
            Le traitement des données par l’assistant est décrit dans notre
            <NuxtLink to="/politique-confidentialite" class="font-semibold text-ink underline underline-offset-4">politique de confidentialité</NuxtLink>.
          </p>
        </section>

        <!-- 9. Cookies -->
        <section class="border-b border-line pb-10">
          <h2 class="mb-4 text-xl font-medium tracking-[-0.01em] text-ink">
            9. Cookies et outils de suivi
          </h2>
          <p>
            Le Site utilise des cookies et outils similaires pour améliorer l'expérience utilisateur, analyser le trafic et proposer des contenus adaptés. Vous pouvez gérer vos préférences dans les paramètres de votre navigateur.
          </p>
        </section>

        <!-- 10. Contact -->
        <section>
          <h2 class="mb-4 text-xl font-medium tracking-[-0.01em] text-ink">
            10. Contact
          </h2>
          <p class="mb-4">
            Pour toute question, demande ou réclamation :
          </p>
          <div class="rounded-lg border border-gray-200 bg-white p-4 space-y-3">
            <p><strong class="text-ink-soft">Service commercial</strong></p>
            <p>Horaires : Lun–Ven 9h–18h, Sam 9h–12h</p>
            <p>Adresse : 230 B avenue Corot, 13014 Marseille</p>
            <p>Téléphone : 04 91 23 45 67</p>
            <p>Email : <a href="mailto:contact@cary.bio" class="text-ink underline underline-offset-4">contact@cary.bio</a></p>
            <p class="pt-3 border-t border-gray-100 mt-3"><strong class="text-ink-soft">Délégué à la Protection des Données (DPO)</strong></p>
            <p>Email : <a href="mailto:contact@cary.bio" class="text-ink underline underline-offset-4">contact@cary.bio</a></p>
            <p class="text-sm text-ink-faint">Réclamations RGPD : délai de réponse 30 jours. Juridiction : tribunaux de Marseille.</p>
          </div>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'default' })

const embedded = useEmbeddedView()

const siteOrigin = String(useRuntimeConfig().public.siteUrl || 'https://cary.bio').replace(/\/$/, '')
const pageTitle = 'Mentions légales — Cary'
const pageDescription = 'Mentions légales du site Cary : éditeur, hébergeur, protection des données, contact.'

useHead({
  title: pageTitle,
  meta: [
    { name: 'description', content: pageDescription },
    { property: 'og:title', content: pageTitle },
    { property: 'og:description', content: pageDescription },
    { property: 'og:url', content: `${siteOrigin}/mentions-legales` },
  ],
  link: [{ rel: 'canonical', href: `${siteOrigin}/mentions-legales` }],
})
</script>
