<template>
  <section id="fonctionnalites" class="scroll-mt-24 px-4 py-20 sm:px-6 lg:px-10 lg:py-28">
    <div class="mx-auto max-w-[1600px]">
      <div v-reveal>
        <LandingStatement
          :parts="[
            { text: 'Une seule application, ' },
            { text: '', icon: 'i-lucide-smartphone', tone: 'lilac' },
            { text: 'tout le parcours de soin', strong: true },
            { text: '.' },
          ]"
        />
        <p class="mx-auto mt-5 max-w-[46ch] text-center text-xs leading-relaxed text-ink-faint">Sur le site et dans l’application mobile, chacun retrouve les outils de son rôle.</p>
      </div>

      <div v-reveal class="mt-10 flex justify-center">
        <div class="inline-flex max-w-full gap-1 overflow-x-auto rounded-full bg-mist p-1" role="tablist" aria-label="Fonctionnalités par profil">
          <button
            v-for="tab in tabs"
            :key="tab.value"
            type="button"
            role="tab"
            :aria-selected="active === tab.value"
            class="min-h-10 shrink-0 rounded-full px-5 text-[13px] font-semibold transition-colors"
            :class="active === tab.value ? 'bg-white text-ink shadow-[0_1px_2px_rgb(15_31_29/0.08)]' : 'text-ink-soft hover:text-ink'"
            @click="active = tab.value"
          >
            {{ tab.label }}
          </button>
        </div>
      </div>

      <div class="mt-8 grid gap-3 lg:grid-cols-[1fr_2fr]" role="tabpanel">
        <div class="relative min-h-[300px] overflow-hidden rounded-[18px] lg:min-h-0">
          <img :src="current.image" alt="" class="absolute inset-0 size-full object-cover" loading="lazy" width="900" height="1100" />
          <NuxtLink :to="current.cta.to" class="group absolute bottom-3 left-3 right-3 flex items-center justify-between gap-3 rounded-2xl bg-white p-2 pl-4 text-sm font-semibold text-ink shadow-[0_6px_24px_rgb(15_31_29/0.10)]">
            {{ current.cta.label }}
            <span class="flex size-9 items-center justify-center rounded-full bg-ink text-white transition-transform group-hover:translate-x-0.5" aria-hidden="true"><UIcon name="i-lucide-arrow-right" class="size-4" /></span>
          </NuxtLink>
        </div>
        <ul class="grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-3">
          <li v-for="(f, i) in current.items" :key="f.title" class="flex">
            <LandingMiniTile class="w-full min-h-[150px] sm:min-h-[170px]" :icon="f.icon" :title="f.title" :description="f.description" :tone="i === 0 ? 'mint' : i === 4 ? 'lilac' : 'mist'" />
          </li>
        </ul>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
/**
 * Fonctionnalités réelles par rôle (textes repris des écrans et du tutoriel de l'application).
 * `initial` choisit l'onglet ouvert (page patients, infirmiers ou laboratoires).
 */
const props = withDefaults(defineProps<{ initial?: 'patients' | 'nurses' | 'labs' | 'pros' | 'pharmacies' }>(), { initial: 'patients' });

const { appointmentNewUrl } = useAppointmentNewUrl();
const active = ref(props.initial);

const tabs = [
  { value: 'patients', label: 'Patients' },
  { value: 'nurses', label: 'Infirmiers' },
  { value: 'labs', label: 'Laboratoires' },
  { value: 'pros', label: 'Pros de santé' },
  { value: 'pharmacies', label: 'Pharmacies' },
] as const;

const content = computed(() => ({
  patients: {
    image: '/images/landing/pexels/fonctionnalites-patients.webp',
    cta: { label: 'Prendre rendez-vous', to: appointmentNewUrl.value },
    items: [
      { icon: 'i-lucide-calendar-plus', title: 'Réserver prend quelques minutes', description: 'Vous choisissez le soin et l’horaire. Nous trouvons le professionnel.' },
      { icon: 'i-lucide-users', title: 'Vous réservez aussi pour un proche', description: 'Famille ou personne aidée : sa fiche et ses documents restent groupés.' },
      { icon: 'i-lucide-pill', title: 'Vos commandes pharmacie', description: 'Commandez en pharmacie et suivez vos commandes.' },
      { icon: 'i-lucide-file-text', title: 'Vos documents médicaux', description: 'Ordonnance, carte Vitale et mutuelle, au même endroit.' },
      { icon: 'i-lucide-flask-conical', title: 'Vos résultats', description: 'Vos résultats apparaîtront ici dès que le laboratoire les aura mis en ligne.' },
      { icon: 'i-lucide-bell-ring', title: 'On vous prévient', description: 'Confirmation, rappel, résultats : une alerte à chaque étape importante.' },
    ],
  },
  nurses: {
    image: '/images/landing/pexels/fonctionnalites-infirmiers.webp',
    cta: { label: 'Créer mon compte gratuit', to: '/nurse/register' },
    items: [
      { icon: 'i-lucide-inbox', title: 'De nouvelles demandes dans votre rayon', description: 'Vous acceptez, vous refusez, ou vous proposez un autre horaire.' },
      { icon: 'i-lucide-route', title: 'Votre journée, d’un coup d’œil', description: 'Pour enchaîner les passages sans perdre de temps.' },
      { icon: 'i-lucide-repeat', title: 'Plans de soins', description: 'Vos soins récurrents sur plusieurs jours, organisés par passage.' },
      { icon: 'i-lucide-pill', title: 'Commandes pharmacie', description: 'Transmettez une ordonnance à une pharmacie partenaire.' },
      { icon: 'i-lucide-folder-heart', title: 'Vos patients restent sous la main', description: 'Historique, coordonnées, documents.' },
      { icon: 'i-lucide-qr-code', title: 'Vos patients peuvent venir à vous', description: 'Envoyez votre lien ou votre QR. Ils réservent chez vous.' },
      { icon: 'i-lucide-file-signature', title: 'Ordonnances', description: 'Créez une ordonnance ou consultez l’historique complet.' },
      { icon: 'i-lucide-flask-conical', title: 'Résultats', description: 'Résultats d’analyses déposés par les laboratoires pour vos patients.' },
    ],
  },
  labs: {
    image: '/images/landing/pexels/labo-prelevement.webp',
    cta: { label: 'Inscrire mon laboratoire', to: '/lab/register' },
    items: [
      { icon: 'i-lucide-inbox', title: 'Centralisez les demandes', description: 'Les prises de sang à domicile de votre zone arrivent au même endroit.' },
      { icon: 'i-lucide-user-check', title: 'Affectez vos préleveurs', description: 'Chaque visite va au bon préleveur, avec sa tournée.' },
      { icon: 'i-lucide-building-2', title: 'Sous-comptes', description: 'Plusieurs sites ou équipes sous un même laboratoire.' },
      { icon: 'i-lucide-file-check', title: 'Résultats déposés', description: 'Vos résultats sont transmis au patient dans son espace.' },
      { icon: 'i-lucide-bar-chart-3', title: 'Statistiques', description: 'Suivez l’activité de votre laboratoire.' },
      { icon: 'i-lucide-bell-ring', title: 'On vous prévient', description: 'Nouveau rendez-vous, changement de dernière minute.' },
    ],
  },
  pros: {
    image: '/images/landing/landing-bento-pro.jpg',
    cta: { label: 'Découvrir l’espace professionnel', to: '/pour-les-professionnels' },
    items: [
      { icon: 'i-lucide-house-plus', title: 'Le domicile, sans le casse-tête', description: 'Vous lancez une prise de sang ou un soin pour un patient. Il reste chez lui.' },
      { icon: 'i-lucide-folder-heart', title: 'Chaque dossier au même endroit', description: 'Créer, suivre, modifier. Les informations utiles sont sur la visite.' },
      { icon: 'i-lucide-file-signature', title: 'Ordonnances', description: 'Vous rédigez, vous signez, c’est lié au patient ou à la visite.' },
      { icon: 'i-lucide-pill', title: 'Commandes pharmacie', description: 'Ordonnances transmises aux pharmacies pour vos patients.' },
      { icon: 'i-lucide-flask-conical', title: 'Résultats', description: 'Résultats d’analyses déposés par les laboratoires pour vos patients.' },
      { icon: 'i-lucide-bell-ring', title: 'On vous prévient', description: 'Nouveau rendez-vous, message, changement important.' },
    ],
  },
  pharmacies: {
    image: '/images/landing/pexels/pharmacien.webp',
    cta: { label: 'Créer mon compte professionnel', to: '/pro/register' },
    items: [
      { icon: 'i-lucide-inbox', title: 'Commandes reçues', description: 'Ordonnances transmises par les professionnels de santé.' },
      { icon: 'i-lucide-shopping-bag', title: 'Click & collect', description: 'Le patient ou son soignant récupère la commande en officine.' },
      { icon: 'i-lucide-truck', title: 'Livraison à domicile', description: 'Vous proposez la livraison les jours que vous choisissez.' },
      { icon: 'i-lucide-message-circle', title: 'Messages', description: 'Un fil d’échange par commande avec le demandeur.' },
      { icon: 'i-lucide-file-text', title: 'Ordonnances jointes', description: 'Les ordonnances arrivent avec la commande, prêtes à préparer.' },
      { icon: 'i-lucide-store', title: 'Votre fiche pharmacie', description: 'Une page publique et un QR code pour vos patients.' },
    ],
  },
}));

const current = computed(() => content.value[active.value]);
</script>
