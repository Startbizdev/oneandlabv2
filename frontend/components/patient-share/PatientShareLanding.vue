<template>
  <div class="mx-auto max-w-lg px-4 py-6 font-display text-ink sm:py-8">
    <div v-if="loading" class="flex flex-col items-center py-10">
      <UIcon name="i-lucide-loader-2" class="mb-2 h-7 w-7 animate-spin text-primary-500" />
      <p class="text-xs text-ink-soft">Chargement…</p>
    </div>

    <UEmpty
      v-else-if="closedMessage"
      icon="i-lucide-link-2-off"
      :title="closedMessage.title"
      :description="closedMessage.description"
      variant="default"
    />

    <template v-else-if="content">
      <h1 class="mb-1 text-2xl font-medium tracking-[-0.02em]">{{ kindTitle }}</h1>
      <p class="mb-4 text-sm text-ink-soft">Partagé par {{ content.sharer }}</p>
      <PatientShareRecordView v-if="content.record" :record="content.record" :sharer="content.sharer" />
      <OpinionRequestPanel
        v-if="content.opinion"
        :opinion="content.opinion"
        :share-id="content.share.id"
        :is-sharer="content.is_sharer"
        @answered="content = $event"
      />
    </template>

    <template v-else-if="publicView">
      <div class="mb-4 text-center">
        <div class="mb-2 inline-flex h-12 w-12 items-center justify-center rounded-full bg-mint">
          <UIcon :name="kind === 'opinion' ? 'i-lucide-message-circle-question' : 'i-lucide-file-heart'" class="h-6 w-6 text-ink" />
        </div>
        <h1 class="text-2xl font-medium tracking-[-0.02em]">{{ kindTitle }}</h1>
        <p class="mt-2 text-sm text-ink-soft">
          {{ publicView.salutation }}, {{ publicView.sharer }}
          {{ kind === 'opinion' ? 'sollicite votre avis pour un patient suivi à domicile.' : 'souhaite partager avec vous la fiche d’un patient.' }}
        </p>
        <p class="mt-2 text-sm text-ink-soft">
          Pour des raisons de confidentialité, {{ kind === 'opinion' ? 'la demande' : 'la fiche' }} est accessible uniquement après connexion.
        </p>
      </div>
      <div class="flex flex-col gap-2">
        <UButton :to="loginUrl" block size="lg" label="Se connecter" />
        <UButton :to="registerUrl" block size="lg" variant="outline" label="Créer mon compte professionnel" />
      </div>
      <PatientShareAppDownload class="mt-6" />
      <p class="mt-6 text-center text-xs text-ink-soft">Lien personnel, valable 7 jours.</p>
    </template>
  </div>
</template>

<script setup lang="ts">
import type { PatientShareContent, PatientSharePublicView } from '@oneandlab/shared-constants';
import { apiFetch, ApiHttpError } from '~/utils/api';

const props = defineProps<{ kind: 'record' | 'opinion' }>();

const route = useRoute();
const { user, isAuthenticated } = useAuth();
const token = computed(() => String(route.params.token ?? ''));
const loading = ref(true);
const publicView = ref<PatientSharePublicView | null>(null);
const content = ref<PatientShareContent | null>(null);
const closedMessage = ref<{ title: string; description: string } | null>(null);

const PRO_ROLES = ['nurse', 'pro', 'preleveur'];
const kindTitle = computed(() => (props.kind === 'opinion' ? 'Demande d’avis' : 'Fiche patient partagée'));
const returnTo = computed(() => `/p/${props.kind === 'opinion' ? 'avis' : 'fiche'}/${token.value}`);
const loginUrl = computed(() => ({ path: '/login', query: { returnTo: returnTo.value } }));
const registerUrl = computed(() => ({ path: '/pro/register', query: { returnTo: returnTo.value } }));

const CLOSED: Record<string, { title: string; description: string }> = {
  invalid: { title: 'Ce lien n’est pas valide', description: 'Vérifiez le lien reçu ou demandez-en un nouveau à la personne qui vous l’a envoyé.' },
  expired: { title: 'Ce lien a expiré', description: 'Demandez un nouveau lien à la personne qui vous l’a envoyé.' },
  revoked: { title: 'Ce partage a été révoqué', description: 'Demandez un nouveau lien à la personne qui vous l’a envoyé.' },
  other: { title: 'Ce lien est réservé à un autre professionnel', description: 'Il a déjà été ouvert avec un autre compte. Demandez un nouveau lien à la personne qui vous l’a envoyé.' },
  patient: { title: 'Lien réservé aux professionnels de santé', description: 'Connectez-vous avec votre compte professionnel pour l’ouvrir.' },
};

const SHARE_ERROR_STATE: Record<string, string> = {
  SHARE_INVALID: 'invalid',
  SHARE_EXPIRED: 'expired',
  SHARE_REVOKED: 'revoked',
  SHARE_OTHER_RECIPIENT: 'other',
  FORBIDDEN: 'patient',
};

async function openShare() {
  const res = await apiFetch('/shares/open', { method: 'POST', body: { token: token.value } });
  content.value = res.data as PatientShareContent;
}

// Une seule ouverture par état (connexion, jeton) : chaque ouverture est tracée dans le journal.
let loadedKey = '';

async function load() {
  const key = `${isAuthenticated.value ? user.value?.id ?? 'auth' : 'anon'}|${token.value}`;
  if (key === loadedKey) return;
  loadedKey = key;
  loading.value = true;
  closedMessage.value = null;
  content.value = null;
  publicView.value = null;
  try {
    if (isAuthenticated.value && user.value) {
      if (!PRO_ROLES.includes(String(user.value.role))) {
        closedMessage.value = CLOSED.patient;
        return;
      }
      await openShare();
      return;
    }
    const res = await apiFetch(`/public/shares/${encodeURIComponent(token.value)}`, { method: 'GET' });
    const view = res.data as PatientSharePublicView;
    if (view.state !== 'valid') {
      closedMessage.value = CLOSED[view.state] ?? CLOSED.invalid;
      return;
    }
    publicView.value = view;
  } catch (e) {
    const code = e instanceof ApiHttpError ? String(e.code ?? '') : '';
    closedMessage.value = CLOSED[SHARE_ERROR_STATE[code] ?? 'invalid'];
  } finally {
    loading.value = false;
  }
}

useHead({ title: kindTitle.value + ' – Cary', meta: [{ name: 'robots', content: 'noindex, nofollow' }, { name: 'referrer', content: 'no-referrer' }] });

onMounted(load);
watch([isAuthenticated, token], () => load());
</script>
