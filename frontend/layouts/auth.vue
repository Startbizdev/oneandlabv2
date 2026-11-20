<template>
  <!-- Pages de compte (connexion, mot de passe, inscription) : même identité que l'accueil — formulaire à gauche, photo à droite. -->
  <div class="marketing-app-shell grid min-h-screen bg-white font-display text-ink lg:grid-cols-[1fr_1.04fr]">
    <div class="flex min-h-screen flex-col px-5 pb-8 pt-[max(1.25rem,env(safe-area-inset-top))] sm:px-8 lg:px-10">
      <div class="flex h-14 items-center justify-between">
        <NuxtLink to="/" class="inline-flex" aria-label="Cary — Accueil">
          <img src="/images/logo-cary-header.png" alt="Cary" width="132" height="40" class="h-8 w-auto object-contain sm:h-9" loading="eager" />
        </NuxtLink>
        <NuxtLink to="/" class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-mist px-4 text-[13px] font-medium text-ink-soft transition-colors hover:bg-line hover:text-ink">
          <UIcon name="i-lucide-arrow-left" class="size-4" aria-hidden="true" />Retour au site
        </NuxtLink>
      </div>
      <main class="flex flex-1 flex-col justify-center py-10">
        <div class="mx-auto w-full max-w-[440px] animate-fade-up">
          <slot />
        </div>
      </main>
      <p class="text-center text-xs text-ink-faint lg:text-left">© {{ year }} Cary. Tous droits réservés. Marque déposée.</p>
    </div>

    <div class="relative m-4 ml-0 hidden h-[calc(100vh-2rem)] animate-photo-in overflow-hidden rounded-[22px] bg-mist lg:sticky lg:top-4 lg:block" aria-hidden="true">
      <img :src="panel.image" alt="" class="absolute inset-0 size-full object-cover object-[center_30%]" width="1200" height="1600" />
      <div class="absolute bottom-5 right-5 flex w-[19rem] flex-col gap-2">
        <div class="flex items-center gap-3 rounded-2xl bg-white p-2 pr-4 shadow-[0_6px_24px_rgb(15_31_29/0.08)]">
          <img src="/images/landing/pexels/soignante-vignette.webp" alt="" class="size-14 shrink-0 rounded-xl object-cover" width="112" height="112" />
          <div class="min-w-0">
            <p class="text-sm font-semibold leading-tight text-ink">{{ panel.title[0] }}</p>
            <p class="text-sm leading-tight text-ink">{{ panel.title[1] }}</p>
            <span class="mt-1.5 inline-block rounded-full bg-[#fdf3c4] px-2 py-0.5 text-[11px] font-medium text-ink">{{ panel.tag }}</span>
          </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl bg-white p-2 pr-4 shadow-[0_6px_24px_rgb(15_31_29/0.08)]">
          <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-lilac text-ink"><UIcon :name="panel.icon" class="size-4" /></span>
          <p class="text-sm text-ink"><span class="font-semibold">{{ panel.line[0] }}</span> {{ panel.line[1] }}</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const year = new Date().getFullYear();
const route = useRoute();
// Pages de compte : utiles aux visiteurs, sans intérêt dans les résultats de recherche.
useHead({ meta: [{ name: 'robots', content: 'noindex, follow' }] });

/** Photo et pastilles adaptées à l'inscription en cours (textes repris des fonctionnalités de chaque rôle). */
const panels = {
  patient: { image: '/images/landing/pexels/auth-patient.webp', title: ['Plusieurs soins', 'en une demande'], tag: 'Votre santé, à domicile', icon: 'i-lucide-folder-open', line: ['Vos documents', 'au même endroit'] },
  pro: { image: '/images/landing/pexels/auth-pro.webp', title: ['Vos patients', 'soignés chez eux'], tag: 'Professionnels de santé', icon: 'i-lucide-file-signature', line: ['Ordonnances', 'et résultats au même endroit'] },
  nurse: { image: '/images/landing/pexels/auth-infirmier.webp', title: ['De nouvelles demandes', 'dans votre rayon'], tag: 'Infirmiers libéraux', icon: 'i-lucide-route', line: ['Votre journée', 'd’un coup d’œil'] },
  lab: { image: '/images/landing/pexels/auth-labo.webp', title: ['Les demandes', 'de votre zone'], tag: 'Laboratoires', icon: 'i-lucide-user-check', line: ['Chaque visite', 'au bon préleveur'] },
} as const;
const panel = computed(() => {
  if (route.path.startsWith('/pro/')) return panels.pro;
  if (route.path.startsWith('/nurse/')) return panels.nurse;
  if (route.path.startsWith('/lab/')) return panels.lab;
  return panels.patient;
});
</script>
