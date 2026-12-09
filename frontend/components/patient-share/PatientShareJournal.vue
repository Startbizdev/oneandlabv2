<template>
  <section class="rounded-xl border border-gray-100 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
    <p class="text-xs uppercase tracking-wide text-ink-soft">Historique du partage</p>
    <p v-if="loading" class="mt-2 text-sm text-ink-soft">Chargement…</p>
    <p v-else-if="error" class="mt-2 text-sm text-error">{{ error }}</p>
    <ol v-else class="mt-3 space-y-3">
      <li v-for="(event, index) in events" :key="index" class="flex gap-3 text-sm">
        <UIcon :name="EVENT_ICONS[event.event] ?? 'i-lucide-dot'" class="mt-0.5 h-4 w-4 shrink-0 text-ink-soft" />
        <div class="min-w-0">
          <p class="text-ink">{{ PATIENT_SHARE_EVENT_LABELS[event.event] ?? event.event }}</p>
          <p class="text-xs text-ink-soft">{{ shareDate(event.created_at) }}<template v-if="event.actor"> · {{ event.actor }}</template></p>
        </div>
      </li>
    </ol>
    <p class="mt-3 text-xs text-ink-soft">Ce journal ne peut être ni modifié ni effacé.</p>
  </section>
</template>

<script setup lang="ts">
import { PATIENT_SHARE_EVENT_LABELS, type PatientShareJournal as ShareJournal, type PatientShareJournalEvent } from '@oneandlab/shared-constants';
import { apiFetch } from '~/utils/api';
import { shareDate } from '~/utils/patient-share';

const props = defineProps<{ shareId: string }>();
const emit = defineEmits<{ loaded: [journal: ShareJournal] }>();

const EVENT_ICONS: Record<string, string> = {
  created: 'i-lucide-send',
  link_viewed: 'i-lucide-eye-off',
  opened: 'i-lucide-eye',
  refused: 'i-lucide-shield-x',
  revoked: 'i-lucide-link-2-off',
  opinion_answered: 'i-lucide-message-square-reply',
  signup_linked: 'i-lucide-user-check',
  added_to_list: 'i-lucide-user-plus',
  viewed: 'i-lucide-file-search',
  declined: 'i-lucide-user-x',
  opinion_closed: 'i-lucide-check-circle',
};

const events = ref<PatientShareJournalEvent[]>([]);
const loading = ref(true);
const error = ref<string | null>(null);

async function load() {
  loading.value = true;
  error.value = null;
  try {
    const res = await apiFetch(`/shares/${encodeURIComponent(props.shareId)}/events`, { method: 'GET' });
    const journal = res.data as ShareJournal;
    events.value = journal.events;
    emit('loaded', journal);
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Journal indisponible.';
  } finally {
    loading.value = false;
  }
}

defineExpose({ reload: load });
onMounted(load);
watch(() => props.shareId, load);
</script>
