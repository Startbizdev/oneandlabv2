<template>
  <div>
    <span class="mb-5 inline-flex size-12 items-center justify-center rounded-full bg-mint text-ink" aria-hidden="true">
      <UIcon name="i-lucide-check" class="size-5" />
    </span>
    <h1 class="text-[clamp(2rem,3.4vw,2.75rem)] font-medium leading-[1.1] tracking-[-0.03em] text-ink">C’est bien reçu</h1>
    <p class="mt-3 text-[15px] leading-relaxed text-ink-soft">Merci. Votre demande est entre nos mains.</p>
    <div class="mt-8 rounded-2xl bg-mist p-5">
      <p class="text-[15px] leading-relaxed text-ink">
        Nous vérifions votre dossier, puis nous vous écrivons pour ouvrir votre accès. Comptez quelques jours ouvrés.
      </p>
      <p v-if="invitation" class="mt-2 text-sm text-ink-soft">
        {{ invitation.kind === 'opinion' ? 'La demande d’avis' : 'La fiche patient' }} qui vous a été partagée vous attend :
        l’e-mail d’ouverture de votre compte vous y mènera directement, après connexion.
      </p>
      <p v-else class="mt-2 text-sm text-ink-soft">Vous recevrez un email dès que votre compte sera ouvert.</p>
    </div>
    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
      <UButton to="/" color="neutral" size="lg" class="justify-center rounded-full font-semibold">Retour à l'accueil</UButton>
      <UButton :to="{ path: '/login', query: shareReturnQuery(route.query.returnTo) }" color="neutral" variant="soft" size="lg" class="justify-center rounded-full font-semibold">Aller à la connexion</UButton>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'auth',
});

useHead({
  title: 'Demande reçue | Cary',
  meta: [{ name: 'robots', content: 'noindex, nofollow' }],
});

import { shareInvitationFromReturnTo, shareReturnQuery } from '~/utils/share-invitation';

const route = useRoute();
const type = computed(() => (route.query.type as string) || '');
/** Arrivée par un lien de partage : la fiche ou la demande s'ouvrira après validation du compte. */
const invitation = computed(() => shareInvitationFromReturnTo(route.query.returnTo));
</script>
