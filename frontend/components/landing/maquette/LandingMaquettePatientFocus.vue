<template>
  <section id="pour-les-patients" class="scroll-mt-24 px-4 py-20 sm:px-6 lg:px-10 lg:py-28" aria-labelledby="patient-focus-heading">
    <div class="mx-auto max-w-[1600px]">
      <div v-reveal>
        <LandingStatement
          :parts="[
            { text: 'Avant le rendez-vous, ' },
            { text: 'les bonnes informations', strong: true },
            { text: '', icon: 'i-lucide-file-text', tone: 'sun' },
            { text: 'dès le départ', strong: true },
            { text: '.' },
          ]"
        />
        <p id="patient-focus-heading" class="mx-auto mt-5 max-w-[44ch] text-center text-xs leading-relaxed text-ink-faint">
          Une demande complète aide le professionnel à préparer votre visite. Vous retrouvez ensuite les informations dans votre espace.
        </p>
      </div>
      <ol class="mt-14 grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-4">
        <li v-reveal class="flex">
          <LandingMiniTile class="w-full min-h-[180px] sm:min-h-[240px]" :icon="items[0].icon" :title="items[0].title" :description="items[0].description" tone="mint" />
        </li>
        <li v-reveal="80" class="relative min-h-[180px] sm:min-h-[240px] overflow-hidden rounded-[18px]">
          <img src="/images/landing/pexels/soin-domicile-patiente.webp" alt="Infirmière auprès d’une patiente à domicile" class="absolute inset-0 size-full object-cover" loading="lazy" width="700" height="1050" />
        </li>
        <li v-reveal="160" class="flex">
          <LandingMiniTile class="w-full min-h-[180px] sm:min-h-[240px]" :icon="items[1].icon" :title="items[1].title" :description="items[1].description" />
        </li>
        <li v-reveal="240" class="relative min-h-[180px] sm:min-h-[240px] overflow-hidden rounded-[18px]">
          <img src="/images/landing/pexels/prise-de-sang.webp" alt="Prise de sang réalisée par une infirmière" class="absolute inset-0 size-full object-cover" loading="lazy" width="700" height="1050" />
          <div class="absolute inset-x-3 bottom-3 flex items-start gap-2.5 rounded-xl bg-white/95 p-3 backdrop-blur">
            <UIcon :name="items[2].icon" class="mt-0.5 size-4 shrink-0 text-ink" aria-hidden="true" />
            <span><span class="block text-sm font-semibold text-ink">{{ items[2].title }}</span><span class="mt-0.5 block text-xs leading-snug text-ink-soft">{{ items[2].description }}</span></span>
          </div>
        </li>
      </ol>
    </div>
  </section>
</template>

<script setup lang="ts">
const items = [
  { icon: 'i-lucide-map-pin', title: 'Une adresse précise', description: 'Ajoutez l’étage, le bâtiment et les indications d’accès utiles.' },
  { icon: 'i-lucide-file-text', title: 'Vos documents utiles', description: 'Joignez votre ordonnance et les documents demandés dans le parcours.' },
  { icon: 'i-lucide-calendar-check', title: 'La confirmation du professionnel', description: 'Vérifiez le statut de votre demande et les disponibilités retenues.' },
];
</script>
