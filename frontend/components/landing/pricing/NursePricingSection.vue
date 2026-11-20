<template>
  <section id="tarifs" class="scroll-mt-24 px-4 py-20 sm:px-6 lg:px-10 lg:py-28">
    <div class="mx-auto max-w-[1600px]">
      <div v-reveal>
        <LandingStatement :parts="[{ text: 'Des tarifs clairs, ' }, { text: '', icon: 'i-lucide-badge-euro', tone: 'sun' }, { text: 'sans engagement', strong: true }, { text: '.' }]" />
        <p class="mx-auto mt-5 max-w-[48ch] text-center text-xs leading-relaxed text-ink-faint">Commencez gratuitement. Avec Pro, élargissez votre rayon et recevez plus de rendez-vous. Sans engagement.</p>
      </div>
      <div v-reveal class="mt-14">
        <NursePlanCards class="mx-auto" :busy="loadingCheckout" :free-to="isAuthenticated && user?.role === 'nurse' ? '/nurse' : '/nurse/register'" :free-label="isAuthenticated && user?.role === 'nurse' ? 'Accéder à mon espace' : 'Créer mon compte gratuit'" @choose-pro="startCheckout" />
        <p class="mt-8 text-center text-sm text-ink-faint">Vous annulez quand vous voulez, depuis votre espace.</p>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { apiFetch } from '~/utils/api';

/** Tarifs infirmiers (fusionnés dans « Pour les infirmiers ») : offres et souscription Pro via Stripe. */
const { isAuthenticated, user } = useAuth();
const toast = useAppToast();
const loadingCheckout = ref(false);



async function startCheckout() {
  if (loadingCheckout.value) return;
  if (!isAuthenticated.value || !user.value) {
    await navigateTo(`/login?redirect=${encodeURIComponent('/pour-les-infirmiers#tarifs')}`);
    return;
  }
  if (user.value?.role !== 'nurse') {
    toast.add({ title: 'Offre réservée aux infirmiers', description: 'Utilisez votre compte infirmier pour souscrire à Pro.', color: 'info' });
    return;
  }
  loadingCheckout.value = true;
  try {
    const subscription = await apiFetch('/stripe/subscription', { method: 'GET' });
    if (!subscription?.success) throw new Error('Impossible de vérifier votre abonnement. Réessayez.');
    if (['active', 'trialing', 'past_due', 'unpaid', 'incomplete', 'paused'].includes(subscription.data?.status)) {
      await navigateTo('/nurse/abonnement');
      return;
    }
    const base = typeof window !== 'undefined' ? window.location.origin : '';
    const res = await apiFetch('/stripe/create-checkout-session', {
      method: 'POST',
      body: {
        plan_slug: 'nurse_pro',
        success_url: `${base}/nurse/abonnement?success=1`,
        cancel_url: `${base}/pour-les-infirmiers#tarifs`,
      },
    });
    if (res?.success && res?.url) {
      window.location.href = res.url;
    } else {
      const msg = (res as any)?.error || 'Erreur lors de la création de la session';
      toast.add({ title: 'Erreur', description: msg, color: 'red' });
    }
  } catch (e: any) {
    toast.add({ title: 'Erreur', description: e?.message || 'Une erreur est survenue', color: 'red' });
  } finally {
    loadingCheckout.value = false;
  }
}
</script>
