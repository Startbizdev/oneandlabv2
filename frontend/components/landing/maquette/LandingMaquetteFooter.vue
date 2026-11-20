<template>
  <footer class="text-ink">
    <div class="mx-auto max-w-[1600px] px-4 pb-8 pt-16 sm:px-6 lg:px-10 lg:pt-20">
      <div class="grid gap-12 lg:grid-cols-[1.1fr_2fr]">
        <div class="max-w-xs">
          <NuxtLink to="/" aria-label="Cary, accueil" class="inline-flex"><img src="/images/logo-cary-header.png" alt="Cary" width="120" height="44" class="h-10 w-auto object-contain" loading="lazy" /></NuxtLink>
          <p class="mt-5 text-[0.9375rem] leading-relaxed text-ink-soft">Les soins à domicile, organisés autour des patients et des professionnels qui les accompagnent.</p>
          <LandingAppBadges class="mt-6" />
        </div>
        <nav class="grid grid-cols-2 gap-8 sm:grid-cols-3" aria-label="Liens du pied de page">
          <div v-for="block in footerBlocks" :key="block.title">
            <h2 class="text-sm font-semibold text-ink">{{ block.title }}</h2>
            <ul class="mt-3">
              <li v-for="link in block.links" :key="link.to + link.label">
                <NuxtLink :to="link.to" class="inline-flex min-h-11 items-center text-[0.9375rem] leading-snug text-ink-soft transition-colors hover:text-ink">{{ link.label }}</NuxtLink>
              </li>
            </ul>
          </div>
        </nav>
      </div>
      <div class="mt-14 flex flex-col gap-3 rounded-[20px] bg-mist px-5 py-4 text-sm text-ink-soft sm:flex-row sm:items-center sm:justify-between">
        <span>© {{ year }} Cary. Tous droits réservés. Marque déposée.</span>
        <div class="flex flex-wrap gap-x-5">
          <NuxtLink to="/politique-confidentialite" class="inline-flex min-h-11 items-center hover:text-ink">Confidentialité</NuxtLink>
          <NuxtLink to="/cgv" class="inline-flex min-h-11 items-center hover:text-ink">Conditions d’utilisation</NuxtLink>
          <NuxtLink to="/mentions-legales" class="inline-flex min-h-11 items-center hover:text-ink">Mentions légales</NuxtLink>
        </div>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
const { appointmentNewUrl } = useAppointmentNewUrl();
const year = new Date().getFullYear();

const footerBlocks = computed(() => {
  const rdv = appointmentNewUrl.value;
  return [
    {
    title: 'Services',
    links: [
      { label: 'Prise de sang à domicile', to: '/prise-de-sang-a-domicile', external: false },
      { label: 'Soins infirmiers à domicile', to: '/soins-infirmiers-a-domicile', external: false },
      { label: 'Pour les patients', to: '/pour-les-patients', external: false },
      { label: 'Trouver un infirmier', to: '/infirmiers', external: false },
      { label: 'Trouver un laboratoire', to: '/laboratoires', external: false },
      { label: 'Comment réserver', to: `${rdv}`, external: false },
    ],
  },
  {
    title: 'Professionnels',
    links: [
      { label: 'Infirmiers', to: '/pour-les-infirmiers', external: false },
      { label: 'Laboratoires', to: '/pour-les-laboratoires', external: false },
      { label: 'Créer mon compte infirmier', to: '/nurse/register', external: false },
      { label: 'Pros de santé', to: '/pour-les-professionnels', external: false },
    ],
  },
  {
    title: 'Aide',
    links: [
      { label: 'Guides pratiques', to: '/guides', external: false },
      { label: 'Questions fréquentes', to: '/#faq', external: false },
      { label: 'À propos', to: '/a-propos', external: false },
      { label: 'Contact', to: '/contact', external: false },
    ],
  },
  ];
});
</script>
