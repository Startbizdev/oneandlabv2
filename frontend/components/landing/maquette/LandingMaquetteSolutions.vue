<template>
  <section id="process" class="scroll-mt-24 px-4 py-20 sm:px-6 lg:px-10 lg:py-28">
    <div class="mx-auto max-w-[1600px]">
      <div v-reveal>
        <LandingStatement
          :parts="[
            { text: 'Du besoin de soin au ' },
            { text: '', icon: 'i-lucide-calendar-check' },
            { text: 'rendez-vous confirmé', strong: true },
            { text: '.' },
          ]"
        />
        <p class="mx-auto mt-5 max-w-[36ch] text-center text-xs leading-relaxed text-ink-faint">Des soins mieux organisés, ensemble. Un espace pour chacun.</p>
      </div>

      <div class="mt-14 grid gap-3 lg:grid-cols-[1.55fr_1fr]">
        <!-- Patients -->
        <div v-reveal class="flex flex-col gap-3">
          <div class="flex items-center justify-center gap-1 rounded-2xl bg-mint p-1.5 text-sm font-medium text-ink">
            <span class="px-4 py-1.5">Patients</span>
            <span class="rounded-xl bg-white px-4 py-1.5 text-primary-800">Comment ça marche</span>
          </div>
          <div class="grid flex-1 grid-cols-2 gap-3 sm:grid-cols-3 sm:grid-rows-2">
            <div class="relative col-span-2 min-h-[280px] overflow-hidden rounded-[18px] sm:col-span-1 sm:row-span-2">
              <img src="/images/landing/pexels/soin-domicile-tension.webp" alt="Infirmière prenant la tension d’un patient à son domicile" class="absolute inset-0 size-full object-cover" loading="lazy" width="700" height="1050" />
              <span class="absolute left-3 top-3 flex size-10 items-center justify-center rounded-full bg-white text-ink" aria-hidden="true"><UIcon name="i-lucide-layers" class="size-4" /></span>
              <div class="absolute inset-x-3 bottom-3 rounded-xl bg-white/95 p-3 backdrop-blur">
                <p class="text-sm font-semibold text-ink">{{ steps[0].title }}</p>
                <p class="mt-0.5 text-xs leading-snug text-ink-soft">{{ steps[0].body }}</p>
              </div>
            </div>
            <LandingMiniTile icon="i-lucide-bell-ring" :title="steps[1].title" :description="steps[1].body" />
            <LandingMiniTile icon="i-lucide-map" :title="steps[2].title" :description="steps[2].body" />
            <LandingMiniTile icon="i-lucide-droplet" title="Prise de sang à domicile" to="/prise-de-sang-a-domicile" tone="mint" />
            <LandingMiniTile icon="i-lucide-stethoscope" title="Soins infirmiers à domicile" to="/soins-infirmiers-a-domicile" />
          </div>
        </div>

        <!-- Professionnels -->
        <div v-reveal="120" class="flex flex-col gap-3">
          <div class="flex items-center justify-center gap-1 rounded-2xl bg-mist p-1.5 text-sm font-medium text-ink">
            <span class="px-4 py-1.5">Professionnels</span>
            <span class="rounded-xl bg-white px-4 py-1.5">Un espace pour chacun</span>
          </div>
          <div class="grid flex-1 grid-cols-2 gap-3">
            <LandingMiniTile :icon="spaces[1].icon" :title="spaces[1].title" :description="spaces[1].description" :to="spaces[1].to" tone="lilac" />
            <LandingMiniTile :icon="spaces[3].icon" :title="spaces[3].title" :description="spaces[3].description" :to="spaces[3].to" />
            <NuxtLink :to="spaces[2].to" class="group relative col-span-2 min-h-[200px] overflow-hidden rounded-[18px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-900">
              <img src="/images/landing/pexels/laboratoire-tubes.webp" alt="" class="absolute inset-0 size-full object-cover transition-transform duration-500 group-hover:scale-[1.03]" loading="lazy" width="900" height="600" />
              <span class="absolute left-3 top-3 flex size-10 items-center justify-center rounded-full bg-white text-ink" aria-hidden="true"><UIcon :name="spaces[2].icon" class="size-4" /></span>
              <span class="absolute bottom-3 left-3 right-3 rounded-xl bg-white/95 p-3 backdrop-blur sm:right-auto sm:max-w-[80%]">
                <span class="block text-sm font-semibold text-ink">{{ spaces[2].title }}</span>
                <span class="mt-0.5 block text-xs leading-snug text-ink-soft">{{ spaces[2].description }}</span>
              </span>
            </NuxtLink>
          </div>
        </div>
      </div>

      <div v-reveal class="mt-3 flex flex-col items-start justify-between gap-4 rounded-2xl bg-mist p-4 pl-5 sm:flex-row sm:items-center">
        <p class="text-sm text-ink-soft"><span class="font-semibold text-ink">{{ spaces[0].title }}</span> — {{ spaces[0].description }}</p>
        <div class="flex flex-wrap gap-2">
          <NuxtLink to="/infirmiers" class="inline-flex min-h-10 items-center rounded-full bg-white px-4 text-sm font-medium text-ink hover:bg-line">Consulter l’annuaire des infirmiers</NuxtLink>
          <NuxtLink :to="spaces[0].to" class="inline-flex min-h-10 items-center gap-2 rounded-full bg-ink px-4 text-sm font-semibold text-white hover:bg-ink/85">{{ spaces[0].cta }}<UIcon name="i-lucide-arrow-right" class="size-4" aria-hidden="true" /></NuxtLink>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
const { appointmentNewUrl } = useAppointmentNewUrl();

const steps = [
  { title: 'Décrivez votre besoin', body: 'Choisissez un ou plusieurs soins, la personne concernée, votre adresse et vos disponibilités.' },
  { title: 'Suivez la confirmation', body: 'Votre demande est transmise selon votre secteur. Vous êtes informé lorsqu’un professionnel confirme le rendez-vous.' },
  { title: 'Préparez la visite', body: 'Retrouvez le créneau, les documents et les informations utiles dans votre espace. Le soin a lieu à l’adresse prévue.' },
];

const spaces = computed(() => [
  { title: 'Patients et proches', icon: 'i-lucide-heart-pulse', description: 'Réservez vos soins à domicile et retrouvez les rendez-vous de votre famille dans un même espace.', cta: 'Prendre rendez-vous', to: appointmentNewUrl.value },
  { title: 'Infirmiers libéraux', icon: 'i-lucide-stethoscope', description: 'Choisissez votre secteur, recevez des demandes et organisez vos passages. Vous gardez la main sur votre activité.', cta: 'Créer mon compte gratuit', to: '/nurse/register' },
  { title: 'Laboratoires', icon: 'i-lucide-flask-conical', description: 'Centralisez les demandes de prélèvement, répartissez les rendez-vous et coordonnez vos équipes.', cta: 'Inscrire mon laboratoire', to: '/lab/register' },
  { title: 'Professionnels de santé', icon: 'i-lucide-users', description: 'Organisez les soins de vos patients et suivez les demandes transmises aux professionnels du secteur.', cta: 'Découvrir l’espace professionnel', to: '/pour-les-professionnels' },
]);
</script>
