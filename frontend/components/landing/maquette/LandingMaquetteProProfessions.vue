<template>
  <section id="professions" class="scroll-mt-24 px-4 py-20 sm:px-6 lg:px-10 lg:py-28">
    <div class="mx-auto max-w-[1600px]">
      <div v-reveal>
        <LandingStatement
          :parts="[
            { text: 'Pour qui ? ' },
            { text: '', icon: 'i-lucide-stethoscope' },
            { text: 'Les professions de santé', strong: true },
            { text: ' qui orientent leurs patients.' },
          ]"
        />
        <p class="mx-auto mt-5 max-w-[52ch] text-center text-xs leading-relaxed text-ink-faint">
          Ce sont les professions proposées à l’inscription. Vous choisissez la vôtre, puis notre équipe valide votre dossier.
        </p>
      </div>

      <ul class="mt-14 grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-4">
        <li v-for="(p, i) in professions" :key="p.value" v-reveal="(i % 4) * 70" class="flex">
          <div class="flex w-full min-h-[190px] flex-col rounded-[18px] p-4" :class="p.tone">
            <div class="flex items-start justify-between gap-2">
              <span class="flex size-10 items-center justify-center rounded-full bg-white text-ink" aria-hidden="true">
                <UIcon :name="p.icon" class="size-4" />
              </span>
              <span v-if="p.badge" class="hidden whitespace-nowrap rounded-full bg-white px-2.5 py-1 text-[11px] font-semibold text-ink sm:inline">{{ p.badge }}</span>
            </div>
            <span class="mt-auto pt-6">
              <span class="block text-sm font-semibold leading-snug text-ink">{{ p.label }}</span>
              <span class="mt-1 block text-xs leading-snug text-ink-soft">{{ p.description }}</span>
            </span>
          </div>
        </li>

        <!-- Infirmiers et laboratoires reçoivent des rendez-vous : ils ont leur propre inscription. -->
        <li v-reveal="210" class="flex">
          <div class="flex w-full min-h-[190px] flex-col justify-between gap-5 rounded-[18px] bg-ink p-4 text-white">
            <div>
              <p class="text-sm font-semibold">Infirmier libéral ou laboratoire ?</p>
              <p class="mt-1 text-xs leading-snug text-white/70 sm:hidden">Votre inscription est sur votre page.</p>
              <p class="mt-1 text-xs leading-snug text-white/70 max-sm:hidden">Vous recevez les rendez-vous des patients : votre inscription se fait sur votre page.</p>
            </div>
            <div class="flex flex-wrap gap-2">
              <NuxtLink
                v-for="link in receiverLinks"
                :key="link.to"
                :to="link.to"
                class="inline-flex min-h-9 items-center gap-1.5 rounded-full bg-white px-3 text-[13px] font-semibold text-ink transition-colors hover:bg-mint focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
              >
                <UIcon :name="link.icon" class="size-3.5 text-primary-700" aria-hidden="true" />{{ link.label }}
              </NuxtLink>
            </div>
          </div>
        </li>
      </ul>
    </div>
  </section>
</template>

<script setup lang="ts">
import { PRO_EMPLOI_OTHER, PRO_SANTE_EMPLOIS, type ProEmploiValue } from '~/constants/proEmploi';

/**
 * Même liste que le champ « Profession » de l'inscription pro (PRO_SANTE_EMPLOIS).
 * Le Record typé oblige à décrire toute profession ajoutée à la liste partagée.
 */
const details: Record<ProEmploiValue, { icon: string; description: string; badge?: string }> = {
  'Médecin généraliste': {
    icon: 'i-lucide-stethoscope',
    description: 'Vous orientez vers une prise de sang ou un soin à domicile, ou vous créez le rendez-vous.',
  },
  'Médecin spécialiste': {
    icon: 'i-lucide-heart-pulse',
    description: 'Même espace : rendez-vous à domicile, ordonnances, résultats de vos patients.',
  },
  'Sage-femme': {
    icon: 'i-lucide-baby',
    description: 'Prises de sang et soins à domicile pour vos patientes, suivis depuis votre espace.',
  },
  'Infirmier IPA': {
    icon: 'i-lucide-syringe',
    badge: 'Compte infirmier',
    description: 'Votre compte est un compte infirmier : vous recevez aussi des demandes de soins.',
  },
  Pharmacien: {
    icon: 'i-lucide-pill',
    badge: 'Commandes',
    description: 'Vous recevez les commandes avec ordonnance : retrait en officine ou livraison.',
  },
  'Chirurgien-dentiste': {
    icon: 'i-lucide-smile',
    description: 'Vous orientez vos patients et rédigez vos ordonnances depuis votre espace.',
  },
  [PRO_EMPLOI_OTHER]: {
    icon: 'i-lucide-plus',
    description: 'Kiné, orthophoniste, podologue… vous précisez votre profession à l’inscription.',
  },
};

const tones = ['bg-mint', 'bg-mist', 'bg-mist', 'bg-lilac', 'bg-mist', 'bg-mist', 'bg-mist'];

const professions = PRO_SANTE_EMPLOIS.map((item, i) => ({
  value: item.value,
  label: item.value === PRO_EMPLOI_OTHER ? 'Autre profession de santé' : item.label,
  tone: tones[i % tones.length],
  ...details[item.value],
}));

const receiverLinks = [
  { label: 'Infirmier', to: '/pour-les-infirmiers', icon: 'i-lucide-syringe' },
  { label: 'Laboratoire', to: '/pour-les-laboratoires', icon: 'i-lucide-flask-conical' },
];
</script>
