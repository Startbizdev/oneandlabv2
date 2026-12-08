<template>
  <div>
    <div>
      <RegisterForm
        ref="formRef"
        role="nurse"
        :initial-email="(route.query.email as string) ?? ''"
        title="Devenir infirmier sur Cary"
        subtitle="Recevez des demandes de soins à domicile dans votre rayon."
        header-icon="i-lucide-heart-pulse"
        header-icon-bg="bg-emerald-600"
        submit-label="Envoyer ma demande"
        submit-color="success"
        @submit="onSubmit"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'auth',
});

useHead({
  title: 'Inscription infirmier | Cary',
  meta: [{ name: 'robots', content: 'noindex, nofollow' }],
});

import { apiFetch } from '~/utils/api';
import { shareInvitationFromReturnTo } from '~/utils/share-invitation';
const route = useRoute();
const invitation = shareInvitationFromReturnTo(route.query.returnTo);
const toast = useAppToast();
const formRef = ref<{ setLoading: (v: boolean) => void } | null>(null);

const registerSuccessRedirect = computed(() => {
  const returnTo = typeof route.query.returnTo === 'string' ? route.query.returnTo.trim() : '';
  if (returnTo.startsWith('/')) {
    return { path: '/register/merci', query: { type: 'nurse', returnTo } };
  }
  return { path: '/register/merci', query: { type: 'nurse' } };
});

async function onSubmit(payload: Record<string, string>) {
  formRef.value?.setLoading(true);
  try {
    const response = await apiFetch('/registration-requests', {
      method: 'POST',
      body: invitation ? { ...payload, share_token: invitation.token } : payload,
    });
    if (response?.success) {
      await navigateTo(registerSuccessRedirect.value);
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
