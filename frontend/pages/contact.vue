<template>
  <div>
    <LandingMaquetteHero seo-heading="Contacter Cary" audience="contact"
      eyebrow="Assistance Cary"
      :title-lines="['Une question ?']"
      highlight="Écrivez-nous"
      description="Rendez-vous, partenariat, réclamation : choisissez un motif, envoyez votre message. Nous répondons sous 24 heures ouvrées."
      image-src="/images/landing/pexels/contact-hero.webp"
      image-alt="Conseillère avec un casque, en ligne avec un patient"
      image-object-class="object-[40%_center]"
      :primary-cta="{ label: 'Écrire un message', to: '#message', icon: 'i-lucide-mail' }"
      :secondary-cta="{ label: 'Voir l’adresse', to: '#coordonnees', icon: 'i-lucide-map-pin' }"
      :stats="contactStats"
      hide-quote
    />
  <LandingMaquetteMarketingBackdrop>

    <section id="message" class="scroll-mt-24 px-4 py-16 sm:px-6 lg:px-10 lg:py-24">
      <div class="mx-auto max-w-[1600px]">
        <div
          v-if="sent"
          class="mx-auto max-w-md rounded-[22px] bg-mist p-10 text-center"
        >
          <div
            class="mx-auto mb-4 inline-flex size-12 items-center justify-center rounded-full bg-mint text-ink"
          >
            <UIcon name="i-lucide-check" class="h-6 w-6" />
          </div>
          <h2 class="mb-2 text-2xl font-medium tracking-[-0.02em] text-ink">Message bien reçu</h2>
          <p class="mb-8 text-sm leading-relaxed text-ink-soft dark:text-gray-300">
            Nous vous répondons à l’adresse indiquée, sous 24 heures ouvrées.
          </p>
          <UButton color="neutral" variant="soft" size="lg" class="rounded-full font-semibold" @click="($event) => { sent = false }">
            Envoyer un autre message
          </UButton>
        </div>

        <div v-else class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-16">
          <div class="order-2 space-y-8 lg:order-1 lg:col-span-5">
            <div>
              <h2 class="mb-4 text-xl font-medium tracking-[-0.02em] text-ink">Motif de contact</h2>
              <div class="grid gap-2">
                <label
                  v-for="opt in contactOptions"
                  :key="opt.value"
                  class="flex min-h-14 cursor-pointer items-center gap-3 rounded-2xl px-4 transition-colors has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-primary-900"
                  :class="
                    form.contactType === opt.value
                      ? 'bg-mint ring-1 ring-primary-500/50'
                      : 'bg-mist hover:bg-line'
                  "
                >
                  <input
                    v-model="form.contactType"
                    type="radio"
                    :value="opt.value"
                    name="contactType"
                    class="sr-only"
                  />
                  <span class="flex size-5 shrink-0 items-center justify-center rounded-full ring-1" :class="form.contactType === opt.value ? 'bg-ink ring-ink' : 'bg-white ring-line'" aria-hidden="true"><span v-if="form.contactType === opt.value" class="size-2 rounded-full bg-white" /></span>
                  <span class="text-sm font-semibold text-ink">{{ opt.label }}</span>
                  <UIcon v-if="opt.icon" :name="opt.icon" class="ml-auto h-4 w-4 text-ink-faint dark:text-gray-500" />
                </label>
              </div>
            </div>

            <div
              id="coordonnees"
              class="scroll-mt-[88px] rounded-[22px] bg-mist p-6"
            >
              <h2 class="mb-4 text-xl font-medium tracking-[-0.02em] text-ink">Nos coordonnées</h2>
              <address class="not-italic text-sm leading-relaxed text-ink-soft dark:text-gray-300">
                <p class="font-medium text-ink dark:text-white">Cary — ZENFACT SAS</p>
                <p class="mt-3">
                  230 B avenue Corot<br />
                  13014 Marseille
                </p>
                <p class="mt-3">
                  <a
                    href="mailto:contact@cary.bio"
                    class="font-semibold text-ink underline underline-offset-4"
                  >
                    contact@cary.bio
                  </a>
                </p>
                <p class="mt-2">
                  <a
                    href="tel:+33491234567"
                    class="font-semibold text-ink underline underline-offset-4"
                  >
                    04 91 23 45 67
                  </a>
                </p>
                <p class="mt-4 border-t border-line pt-4 text-xs text-ink-faint dark:border-gray-800 dark:text-gray-500">
                  Lun–Ven 9h–18h, Sam 9h–12h
                </p>
              </address>
              <p class="mt-4 text-xs text-ink-faint dark:text-gray-500">
                <NuxtLink to="/mentions-legales" class="text-ink underline underline-offset-4">
                  Mentions légales
                </NuxtLink>
              </p>
            </div>
          </div>

          <div class="order-1 lg:order-2 lg:col-span-7">
            <div
              class="rounded-[22px] bg-mist p-6 sm:p-10"
            >
              <h2 class="mb-6 text-xl font-medium tracking-[-0.02em] text-ink">Votre message</h2>
              <form class="space-y-5" @submit.prevent="onSubmit">
                <UFormField label="Nom" name="name" required>
                  <UInput
                    v-model="form.name"
                    type="text"
                    placeholder="Votre nom"
                    size="lg"
                    class="w-full"
                    :disabled="loading"
                    autocomplete="name"
                  >
                    <template #leading>
                      <UIcon name="i-lucide-user" class="h-5 w-5 text-gray-400" />
                    </template>
                  </UInput>
                </UFormField>

                <UFormField label="Email" name="email" required>
                  <UInput
                    v-model="form.email"
                    type="email"
                    placeholder="votre@email.com"
                    size="lg"
                    class="w-full"
                    :disabled="loading"
                    autocomplete="email"
                  >
                    <template #leading>
                      <UIcon name="i-lucide-mail" class="h-5 w-5 text-gray-400" />
                    </template>
                  </UInput>
                </UFormField>

                <UFormField label="Message" name="message" required>
                  <UTextarea
                    v-model="form.message"
                    placeholder="Dites-nous comment vous aider"
                    :rows="5"
                    size="lg"
                    class="min-h-[140px] w-full resize-y"
                    :disabled="loading"
                  />
                </UFormField>

                <div class="flex justify-end pt-2">
                  <UButton
                    type="submit"
                    color="neutral"
                    size="lg"
                    :loading="loading"
                    :disabled="!canSubmit"
                    class="min-w-[160px] justify-center rounded-full font-semibold"
                  >
                    Envoyer le message
                    <template #trailing>
                      <UIcon name="i-lucide-send" class="h-4 w-4" />
                    </template>
                  </UButton>
                </div>
              </form>
            </div>
          </div>
        </div>

        <p v-if="!sent" class="mt-14 text-center text-sm text-ink-faint dark:text-gray-500">
          Vous pouvez aussi nous écrire directement à
          <a
            href="mailto:contact@cary.bio"
            class="font-medium text-primary-600 underline decoration-primary-600/40 underline-offset-2 hover:text-primary-700 dark:text-primary-400"
          >
            contact@cary.bio
          </a>
        </p>
      </div>
    </section>
  </LandingMaquetteMarketingBackdrop>
  </div>
</template>

<script setup lang="ts">
import type { ContactClientInfo } from '@oneandlab/shared-api';
definePageMeta({
  layout: 'default',
});

const contactStats = [
  { num: '24 h', rest: ' ouvrées pour vous répondre' },
  { num: 'Lun–Ven 9h–18h', rest: ' équipe joignable' },
  { num: 'Sam 9h–12h', rest: ' permanence courte' },
];

const contactOptions = [
  { value: 'rdv', label: 'Un souci avec un rendez-vous', icon: 'i-lucide-calendar-clock' },
  { value: 'partenariat_labo', label: 'Devenir laboratoire partenaire', icon: 'i-lucide-building-2' },
  { value: 'partenariat_infirmier', label: 'Devenir infirmier partenaire', icon: 'i-lucide-stethoscope' },
  { value: 'question', label: 'Une question', icon: 'i-lucide-help-circle' },
  { value: 'reclamation', label: 'Une réclamation', icon: 'i-lucide-alert-circle' },
  { value: 'autre', label: 'Autre', icon: 'i-lucide-message-square' },
];

const form = reactive({
  name: '',
  email: '',
  contactType: '' as string,
  message: '',
});

const loading = ref(false);
const sent = ref(false);

const canSubmit = computed(
  () =>
    form.name.trim() !== '' &&
    form.email.trim() !== '' &&
    form.contactType !== '' &&
    form.message.trim() !== '',
);

async function onSubmit() {
  if (!canSubmit.value || loading.value) return;
  loading.value = true;
  try {
    const { apiFetch } = await import('~/utils/api');
    const res = (await apiFetch('/contact', {
      method: 'POST',
      body: {
        name: form.name.trim(),
        email: form.email.trim(),
        contactType: form.contactType,
        message: form.message.trim(),
        client: { platform: 'web' } satisfies ContactClientInfo,
      },
    })) as { success?: boolean; error?: string; message?: string };
    if (res?.success) {
      sent.value = true;
      form.name = '';
      form.email = '';
      form.contactType = '';
      form.message = '';
    } else {
      throw new Error(res?.error ?? 'Envoi impossible');
    }
  } catch (e: any) {
    const msg = e?.message ?? 'Une erreur est survenue. Vous pouvez nous écrire à contact@cary.bio.';
    const toast = useToast();
    toast.add({ title: 'Erreur', description: msg, color: 'error' });
  } finally {
    loading.value = false;
  }
}

useHead({
  title: 'Contact — Cary',
  meta: [
    {
      name: 'description',
      content:
        'Contactez Cary : problème RDV, partenariat laboratoire ou infirmier, questions. Adresse : 230 B avenue Corot, 13014 Marseille.',
    },
    { property: 'og:title', content: 'Contactez Cary' },
    { property: 'og:url', content: `${String(useRuntimeConfig().public.siteUrl || 'https://cary.bio').replace(/\/$/, '')}/contact` },
  ],
  link: [{ rel: 'canonical', href: `${String(useRuntimeConfig().public.siteUrl || 'https://cary.bio').replace(/\/$/, '')}/contact` }],
});
</script>
