<template>
  <section id="tarifs" class="scroll-mt-24 px-4 py-20 sm:px-6 lg:px-10 lg:py-28">
    <div class="mx-auto max-w-[1600px]">
      <div v-reveal>
        <LandingStatement :parts="[{ text: 'Démarrez gratuitement, ' }, { text: '', icon: 'i-lucide-badge-euro', tone: 'sun' }, { text: 'évoluez avec votre équipe', strong: true }, { text: '.' }]" />
        <p class="mx-auto mt-5 max-w-[48ch] text-center text-xs leading-relaxed text-ink-faint">Starter pour une petite équipe, Pro pour plusieurs équipes et sous-comptes. Vous annulez quand vous voulez, depuis votre espace.</p>
      </div>
      <div v-reveal class="mt-14">
        <LabPlanCards class="mx-auto" :free-to="user?.role === 'lab' ? '/lab' : '/lab/register'" :free-label="user?.role === 'lab' ? 'Accéder à mon espace' : 'Démarrer gratuitement'" :busy-plan="loadingStarter ? 'lab_starter' : loadingPro ? 'lab_pro' : null" @choose="startCheckout" />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { apiFetch } from '~/utils/api';

/** Tarifs laboratoires (fusionnés dans « Pour les laboratoires ») : offres et souscription via Stripe. */
const { isAuthenticated, user } = useAuth();
const toast = useAppToast();
const loadingStarter = ref(false);
const loadingPro = ref(false);



async function startCheckout(planSlug: 'lab_starter' | 'lab_pro') {
  if (loadingStarter.value || loadingPro.value) return;
  if (!isAuthenticated.value || !user.value) {
    await navigateTo(`/login?redirect=${encodeURIComponent('/pour-les-laboratoires#tarifs')}`);
    return;
  }
  if (user.value?.role !== 'lab') {
    toast.add({ title: 'Offre réservée aux laboratoires', description: 'Utilisez le compte principal de votre laboratoire pour gérer son offre.', color: 'info' });
    return;
  }
  if (planSlug === 'lab_starter') loadingStarter.value = true;
  else loadingPro.value = true;
  try {
    const subscription = await apiFetch('/stripe/subscription', { method: 'GET' });
    if (!subscription?.success) throw new Error('Impossible de vérifier votre abonnement. Réessayez.');
    if (['active', 'trialing', 'past_due', 'unpaid', 'incomplete', 'paused'].includes(subscription.data?.status)) {
      await navigateTo('/lab/abonnement');
      return;
    }
    const base = typeof window !== 'undefined' ? window.location.origin : '';
    const res = await apiFetch('/stripe/create-checkout-session', {
      method: 'POST',
      body: {
        plan_slug: planSlug,
        success_url: `${base}/lab/abonnement?success=1`,
        cancel_url: `${base}/pour-les-laboratoires#tarifs`,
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
    if (planSlug === 'lab_starter') loadingStarter.value = false;
    else loadingPro.value = false;
  }
}
</script>
