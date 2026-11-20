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
      <img src="/images/landing/pexels/soignante-hero.webp" alt="" class="absolute inset-0 size-full object-cover object-[center_30%]" width="1200" height="1600" />
      <div class="absolute bottom-5 right-5 flex w-[19rem] flex-col gap-2">
        <div class="flex items-center gap-3 rounded-2xl bg-white p-2 pr-4 shadow-[0_6px_24px_rgb(15_31_29/0.08)]">
          <img src="/images/landing/pexels/soignante-vignette.webp" alt="" class="size-14 shrink-0 rounded-xl object-cover" width="112" height="112" />
          <div class="min-w-0">
            <p class="text-sm font-semibold leading-tight text-ink">Plusieurs soins</p>
            <p class="text-sm leading-tight text-ink">en une demande</p>
            <span class="mt-1.5 inline-block rounded-full bg-[#fdf3c4] px-2 py-0.5 text-[11px] font-medium text-ink">Votre santé, à domicile</span>
          </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl bg-white p-2 pr-4 shadow-[0_6px_24px_rgb(15_31_29/0.08)]">
          <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-lilac text-ink"><UIcon name="i-lucide-folder-open" class="size-4" /></span>
          <p class="text-sm text-ink"><span class="font-semibold">Vos documents</span> au même endroit</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const year = new Date().getFullYear();
</script>
