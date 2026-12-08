<template>
  <div>
    <div>
      <RegisterForm
        ref="formRef"
        role="pro"
        :initial-email="(route.query.email as string) ?? ''"
        title="Compte professionnel de santé"
        subtitle="Médecin, sage-femme, pharmacien, dentiste, infirmier IPA… Choisissez votre profession : notre équipe valide votre dossier."
        header-icon="i-lucide-stethoscope"
        header-icon-bg="bg-amber-600"
        submit-label="Envoyer ma demande"
        submit-color="warning"
        @submit="onSubmit"
      >
        <template #notice>
          <div class="mb-8 flex flex-wrap items-center justify-between gap-x-3 gap-y-2 rounded-2xl bg-mist p-2 pl-4 sm:rounded-full sm:p-1.5 sm:pl-4 text-[13px] text-ink-soft">
            <span>Infirmier ou laboratoire ?</span>
            <span class="flex gap-1.5">
              <NuxtLink
                v-for="link in receiverLinks"
                :key="link.label"
                :to="link.to"
                class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-white px-3 font-semibold text-ink transition-colors hover:bg-mint"
              >
                <UIcon :name="link.icon" class="size-3.5 text-primary-700" aria-hidden="true" />{{ link.label }}
              </NuxtLink>
            </span>
          </div>
        </template>
      </RegisterForm>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'auth',
});

useHead({
  title: 'Inscription professionnel | Cary',
  meta: [{ name: 'robots', content: 'noindex, nofollow' }],
});

import { apiFetch } from '~/utils/api';
import { shareInvitationFromReturnTo, shareReturnQuery } from '~/utils/share-invitation';
const route = useRoute();
// Arrivée par un lien de partage : la destination suit vers l'inscription infirmier et la confirmation.
const invitation = shareInvitationFromReturnTo(route.query.returnTo);
const receiverLinks = [
  { label: 'Infirmier', to: { path: '/nurse/register', query: shareReturnQuery(route.query.returnTo) }, icon: 'i-lucide-syringe' },
  { label: 'Laboratoire', to: { path: '/lab/register' }, icon: 'i-lucide-flask-conical' },
];
const toast = useAppToast();
const formRef = ref<{ setLoading: (v: boolean) => void } | null>(null);

async function onSubmit(payload: Record<string, string>) {
  formRef.value?.setLoading(true);
  try {
    const response = await apiFetch('/registration-requests', {
      method: 'POST',
      body: invitation ? { ...payload, share_token: invitation.token } : payload,
    });
    if (response?.success) {
      await navigateTo({ path: '/register/merci', query: { type: payload.role ?? 'pro', ...shareReturnQuery(route.query.returnTo) } });
    } else {
      toast.add({
        title: 'Erreur',
        description: (response as any)?.error ?? 'Impossible d\'envoyer la demande.',
        color: 'error',
      });
    }
  } catch (e: any) {
    toast.add({
      title: 'Erreur',
      description: e?.message ?? 'Une erreur est survenue.',
      color: 'error',
    });
  } finally {
    formRef.value?.setLoading(false);
  }
}
</script>
