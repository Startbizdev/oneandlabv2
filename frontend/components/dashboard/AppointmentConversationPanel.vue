<template>
  <UCard
    v-if="basePath"
    id="appointment-conversation"
    class="scroll-mt-28"
    :class="embedded ? 'flex h-full flex-col rounded-none shadow-none ring-0' : fillMode === 'lg' ? 'flex flex-col overflow-hidden lg:h-full' : fillMode === 'xl' ? 'flex flex-col overflow-hidden xl:h-full' : 'overflow-hidden'"
    :ui="{
      header: 'px-4 py-3 sm:px-5',
      body: embedded || fillMode ? 'flex min-h-0 flex-1 flex-col p-0 sm:p-0' : 'p-0 sm:p-0',
    }"
  >
    <template v-if="!embedded" #header>
      <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
          <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">{{ title }}</h2>
          <p class="mt-0.5 text-[13px] text-ink-soft dark:text-gray-400">{{ subtitle }}</p>
        </div>
        <UButton
          size="sm"
          color="neutral"
          variant="ghost"
          icon="i-lucide-refresh-cw"
          :loading="loading"
          aria-label="Actualiser les messages"
          @click="loadMessages()"
        />
      </div>
    </template>

    <!-- Fil : les messages partent du bas, juste au-dessus de la saisie, comme dans une messagerie. -->
    <div
      ref="scrollEl"
      class="flex flex-col overflow-y-auto bg-white px-4 pt-4 pb-2 sm:px-5 dark:bg-gray-900"
      :class="threadSizeClass"
      role="log"
      aria-live="polite"
      :aria-label="title"
    >
      <div class="mt-auto flex flex-col">
        <UAlert v-if="loadError" class="mb-3" color="error" variant="subtle" title="Messages indisponibles" :description="loadError" />
        <UAlert v-if="actionError" class="mb-3" color="error" variant="subtle" title="Action impossible" :description="actionError" />

        <p
          v-if="loading && messages.length === 0"
          class="py-6 text-center text-[13px] text-ink-faint"
        >
          Chargement des messages…
        </p>
        <div
          v-else-if="!loadError && messages.length === 0"
          class="flex flex-col items-center gap-1 py-6 text-center"
        >
          <p class="text-sm font-medium text-ink dark:text-gray-100">Aucun message pour l’instant</p>
          <p class="max-w-xs text-balance text-[13px] text-ink-soft">
            {{ canPost ? 'Posez votre question ci-dessous : la réponse s’affichera ici.' : 'Les échanges apparaîtront ici.' }}
          </p>
        </div>

        <template v-for="row in threadRows" :key="row.key">
          <div v-if="row.kind === 'day'" class="my-3 flex items-center gap-3" role="separator">
            <span class="h-px flex-1 bg-line dark:bg-gray-800" />
            <span class="text-[12px] font-medium text-ink-faint">{{ row.label }}</span>
            <span class="h-px flex-1 bg-line dark:bg-gray-800" />
          </div>
          <div
            v-else
            :id="`conversation-message-${row.msg.id}`"
            class="flex flex-col"
            :class="[row.mine ? 'items-end' : 'items-start', row.firstOfGroup ? 'mt-3' : 'mt-1']"
          >
            <p v-if="row.firstOfGroup && !row.mine" class="mb-1 px-1 text-[12px] font-semibold text-ink-soft">
              {{ row.msg.author_name || 'Utilisateur' }}
            </p>
            <div
              class="max-w-[min(85%,34rem)] rounded-2xl px-3.5 py-2 text-sm"
              :class="[
                row.mine
                  ? 'bg-ink text-white dark:bg-primary-900'
                  : 'bg-mist text-ink dark:bg-gray-800 dark:text-gray-100',
                row.mine && row.lastOfGroup ? 'rounded-br-md' : '',
                !row.mine && row.lastOfGroup ? 'rounded-bl-md' : '',
                highlightedMessageId === row.msg.id ? 'ring-2 ring-primary-400 ring-offset-2' : '',
              ]"
            >
              <p v-if="row.msg.body && row.msg.body !== '[Pièce jointe]'" class="whitespace-pre-wrap break-words leading-relaxed">{{ row.msg.body }}</p>
              <ConversationMessageAttachment
                v-if="row.msg.attachment?.id || row.msg.medical_document_id"
                :document-id="String(row.msg.attachment?.id || row.msg.medical_document_id)"
                :file-name="row.msg.attachment?.file_name"
                :mime-type="row.msg.attachment?.mime_type"
              />
            </div>
            <p v-if="row.lastOfGroup" class="mt-1 px-1 text-[11px] tabular-nums text-ink-faint">
              <span class="sr-only">{{ row.mine ? 'Envoyé' : 'Reçu' }} à </span>{{ formatTime(row.msg.created_at) }}
            </p>
          </div>
        </template>

        <p v-if="shareId && !loading && !loadError && !canPost && messages.length" class="mt-4 text-center text-[12px] text-ink-faint">
          Discussion fermée : plus aucun message ne peut être envoyé.
        </p>
      </div>
    </div>

    <form
      v-if="canPost"
      class="border-t border-line bg-white px-3 py-3 sm:px-4 dark:border-gray-800 dark:bg-gray-900"
      @submit.prevent="sendMessage"
    >
      <div
        v-if="pendingFile"
        class="mb-2 inline-flex max-w-full items-center gap-2 rounded-full bg-mist py-1 pl-3 pr-1 text-xs text-ink dark:bg-gray-800 dark:text-gray-200"
      >
        <UIcon name="i-lucide-paperclip" class="size-3.5 shrink-0" />
        <span class="truncate">{{ pendingFile.name }}</span>
        <UButton
          type="button"
          size="xs"
          color="neutral"
          variant="ghost"
          icon="i-lucide-x"
          aria-label="Retirer la pièce jointe"
          @click="clearFile"
        />
      </div>
      <div class="flex items-end gap-1.5">
        <input ref="fileInputRef" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="hidden" @change="onFileChange" />
        <UButton
          type="button"
          color="neutral"
          variant="ghost"
          size="lg"
          icon="i-lucide-paperclip"
          class="shrink-0 rounded-full"
          aria-label="Joindre une photo ou un PDF"
          @click="fileInputRef?.click()"
        />
        <UTextarea
          v-model="draft"
          :rows="1"
          :maxrows="6"
          autoresize
          placeholder="Écrire un message…"
          aria-label="Votre message"
          class="min-w-0 flex-1"
          :ui="{ base: 'rounded-[20px] bg-mist/70 px-4 py-2.5 text-sm ring-0 focus-visible:ring-2 focus-visible:ring-ink/20 dark:bg-gray-800' }"
          @keydown.enter.exact.prevent="sendMessage"
        />
        <UButton
          type="submit"
          color="neutral"
          size="lg"
          icon="i-lucide-send-horizontal"
          class="shrink-0 rounded-full bg-ink text-white hover:bg-ink/90 disabled:bg-mist disabled:text-ink-faint"
          :loading="sending"
          :disabled="!draft.trim() && !pendingFile"
          aria-label="Envoyer"
        />
      </div>
      <p class="mt-1.5 hidden px-12 text-[11px] text-ink-faint md:block">Entrée pour envoyer · Maj + Entrée pour aller à la ligne</p>
    </form>
  </UCard>
</template>

<script setup lang="ts">
import type { AppointmentConversationMessage } from '@oneandlab/shared-types';
import { apiFetch } from '~/utils/api';
import ConversationMessageAttachment from '~/components/dashboard/ConversationMessageAttachment.vue';

/**
 * Messagerie d'un rendez-vous, ou (avec `shareId`) discussion d'un partage de fiche / d'une demande d'avis
 * entre deux professionnels : même panneau, fil distinct que le patient ne voit pas.
 */
const props = withDefaults(defineProps<{
  appointmentId?: string;
  shareId?: string;
  title?: string;
  subtitle?: string;
  embedded?: boolean;
  /** Panneau latéral : prend toute la hauteur de sa colonne à partir de ce point de rupture (`true` = lg). */
  fill?: boolean | 'lg' | 'xl';
}>(), {
  embedded: false,
  fill: false,
  appointmentId: '',
  shareId: '',
  title: 'Messages',
  subtitle: 'Vos échanges à propos de ce rendez-vous.',
});
const basePath = computed(() => {
  if (props.shareId) return `/shares/${encodeURIComponent(props.shareId)}/conversation`;
  return props.appointmentId ? `/appointments/${props.appointmentId}/conversation` : '';
});
const { user } = useAuth();
const route = useRoute();

const messages = ref<AppointmentConversationMessage[]>([]);
const canPost = ref(false);
const loading = ref(false);
const sending = ref(false);
const draft = ref('');
const pendingFile = ref<File | null>(null);
const fileInputRef = ref<HTMLInputElement | null>(null);
const scrollEl = ref<HTMLElement | null>(null);
const loadError = ref('');
const actionError = ref('');

const currentUserId = computed(() => String(user.value?.id ?? ''));
const highlightedMessageId = computed(() =>
  typeof route.query.message === 'string' ? route.query.message.trim() : '',
);

function parseDate(raw?: string): Date | null {
  if (!raw) return null;
  const d = new Date(raw.includes('T') ? raw : raw.replace(' ', 'T'));
  return Number.isNaN(d.getTime()) ? null : d;
}

function formatTime(raw?: string) {
  const d = parseDate(raw);
  return d ? d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) : '';
}

function dayLabel(d: Date): string {
  const today = new Date();
  const yesterday = new Date(today);
  yesterday.setDate(today.getDate() - 1);
  if (d.toDateString() === today.toDateString()) return 'Aujourd’hui';
  if (d.toDateString() === yesterday.toDateString()) return 'Hier';
  return d.toLocaleDateString('fr-FR', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    ...(d.getFullYear() !== today.getFullYear() ? { year: 'numeric' } : {}),
  });
}

const fillMode = computed<'' | 'lg' | 'xl'>(() => (props.fill === true ? 'lg' : props.fill || ''));

/** Hauteur du fil : colonne entière (panneau latéral), sinon bornée pour ne pas dévorer la page. */
const threadSizeClass = computed(() => {
  if (props.embedded) return 'min-h-0 flex-1';
  // Fil vide : pas de hauteur minimale sur mobile (une phrase suffit) ; en colonne latérale, il occupe la hauteur.
  const base = messages.value.length ? 'min-h-64 max-h-[28rem]' : '';
  if (fillMode.value === 'lg') return `${base} lg:max-h-none lg:min-h-0 lg:flex-1`;
  if (fillMode.value === 'xl') return `${base} xl:max-h-none xl:min-h-0 xl:flex-1`;
  return messages.value.length ? 'min-h-64 max-h-[28rem]' : '';
});

type ThreadRow =
  | { kind: 'day'; key: string; label: string }
  | { kind: 'msg'; key: string; msg: AppointmentConversationMessage; mine: boolean; firstOfGroup: boolean; lastOfGroup: boolean };

/** Séparateurs par jour, messages groupés par auteur (nom une fois, heure sous le dernier). */
const threadRows = computed<ThreadRow[]>(() => {
  const rows: ThreadRow[] = [];
  let lastDay = '';
  let lastAuthor = '';
  messages.value.forEach((msg, i) => {
    const d = parseDate(msg.created_at);
    const day = d ? d.toDateString() : '';
    const author = String(msg.author_id ?? '');
    const newDay = day !== '' && day !== lastDay;
    if (newDay && d) rows.push({ kind: 'day', key: `day-${day}`, label: dayLabel(d) });
    const next = messages.value[i + 1];
    const nextDate = parseDate(next?.created_at);
    const nextSameGroup = Boolean(next) && String(next?.author_id ?? '') === author
      && (nextDate ? nextDate.toDateString() : '') === day;
    rows.push({
      kind: 'msg',
      key: String(msg.id),
      msg,
      mine: isMine(msg),
      firstOfGroup: newDay || author !== lastAuthor,
      lastOfGroup: !nextSameGroup,
    });
    lastDay = day || lastDay;
    lastAuthor = author;
  });
  return rows;
});

/** Relecture du fil ; `silent` (intervalle, retour sur l'onglet) ne fait défiler que si un message est arrivé. */
async function loadMessages(options: { silent?: boolean } = {}) {
  if (!basePath.value) return;
  const silent = options.silent === true;
  if (silent && (loading.value || sending.value)) return;
  if (!silent) {
    loading.value = true;
    loadError.value = '';
  }
  const previousLastId = messages.value[messages.value.length - 1]?.id;
  try {
    const res = (await apiFetch(basePath.value, { method: 'GET' })) as {
      success?: boolean;
      error?: string;
      data?: { messages?: AppointmentConversationMessage[]; can_post?: boolean };
    };
    if (res?.success === false) {
      throw new Error(res.error || 'Accès refusé à ces échanges.');
    }
    messages.value = res?.data?.messages ?? [];
    canPost.value = Boolean(res?.data?.can_post);
    loadError.value = '';
    if (silent && messages.value[messages.value.length - 1]?.id === previousLastId) return;
    await nextTick();
    const target = highlightedMessageId.value
      ? document.getElementById(`conversation-message-${highlightedMessageId.value}`)
      : null;
    if (target) target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    else scrollEl.value?.scrollTo({ top: scrollEl.value.scrollHeight, behavior: 'smooth' });
  } catch (error: unknown) {
    // Relecture de fond : une coupure passagère ne remplace pas le fil affiché par une erreur.
    if (silent) return;
    loadError.value = error instanceof Error
      ? error.message
      : 'Impossible de charger les échanges. Réessayez.';
  } finally {
    if (!silent) loading.value = false;
  }
}

async function sendMessage() {
  if (!basePath.value || sending.value) return;
  if (!draft.value.trim() && !pendingFile.value) return;
  sending.value = true;
  actionError.value = '';
  try {
    let response: { success?: boolean; error?: string; data?: AppointmentConversationMessage } | undefined;
    if (pendingFile.value) {
      const fd = new FormData();
      fd.append('file', pendingFile.value);
      if (draft.value.trim()) fd.append('body', draft.value.trim());
      response = await apiFetch(basePath.value, { method: 'POST', body: fd });
    } else {
      response = await apiFetch(basePath.value, {
        method: 'POST',
        body: { body: draft.value.trim() },
      });
    }
    if (!response?.success) {
      throw new Error(response?.error || 'Le message n’a pas été envoyé.');
    }
    draft.value = '';
    pendingFile.value = null;
    if (fileInputRef.value) fileInputRef.value.value = '';
    // Message visible tout de suite, tel qu'enregistré, puis relecture complète du fil.
    const sent = response.data;
    if (sent?.id && !messages.value.some((m) => m.id === sent.id)) {
      messages.value = [...messages.value, sent];
    }
    await loadMessages();
  } catch (error: unknown) {
    actionError.value = error instanceof Error
      ? error.message
      : 'Le message n’a pas été envoyé.';
  } finally {
    sending.value = false;
  }
}

function isMine(msg: AppointmentConversationMessage) {
  return String(msg.author_id ?? '') === currentUserId.value;
}

function clearFile() {
  pendingFile.value = null;
  if (fileInputRef.value) fileInputRef.value.value = '';
}

function onFileChange(ev: Event) {
  const file = (ev.target as HTMLInputElement).files?.[0] ?? null;
  pendingFile.value = file;
}

const REFRESH_INTERVAL_MS = 15_000;
let refreshTimer: ReturnType<typeof setInterval> | null = null;

function refreshWhenVisible() {
  if (document.visibilityState === 'visible') void loadMessages({ silent: true });
}

onMounted(() => {
  void loadMessages();
  // Les autres participants voient les nouveaux messages sans quitter la fiche.
  refreshTimer = setInterval(refreshWhenVisible, REFRESH_INTERVAL_MS);
  document.addEventListener('visibilitychange', refreshWhenVisible);
});
onBeforeUnmount(() => {
  if (refreshTimer) clearInterval(refreshTimer);
  document.removeEventListener('visibilitychange', refreshWhenVisible);
});
watch(basePath, () => void loadMessages());
function scrollConversationIntoView() {
  const el = document.getElementById('appointment-conversation');
  if (!el) return;
  const scroller =
    el.closest('.dashboard-main-scroll') ??
    el.closest('.patient-layout-root') ??
    document.getElementById('workspace-content');
  if (!(scroller instanceof HTMLElement)) {
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    return;
  }
  const headerOffset = 88;
  const top =
    el.getBoundingClientRect().top -
    scroller.getBoundingClientRect().top +
    scroller.scrollTop -
    headerOffset;
  scroller.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
}

watch(
  () => [route.query.conversation, route.query.message, route.query.discussion] as const,
  async ([conversation, , discussion]) => {
    if (conversation !== '1' && !(props.shareId && discussion === '1')) return;
    await nextTick();
    scrollConversationIntoView();
  },
  { immediate: true },
);
</script>
