<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        title="Renvoi d’emails"
        description="Choisissez des rendez-vous, puis l’email à renvoyer aux personnes concernées."
        :edge-bleed="false"
      />
    </template>

    <!-- Filtres : appliqués dès qu'ils changent ; la référence se cherche à la frappe. -->
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
      <ListSearchInput v-model="filters.search" placeholder="Référence du rendez-vous" label="Rechercher par référence" class="w-full sm:max-w-sm" />
      <div class="grid grid-cols-2 gap-2 sm:flex">
        <USelect v-model="filters.type" :items="typeFilterOptions" value-key="value" aria-label="Type de rendez-vous" class="min-w-0 sm:w-44" />
        <USelect v-model="filters.status" :items="statusFilterOptions" value-key="value" aria-label="Statut" class="min-w-0 sm:w-44" />
      </div>
    </div>

    <section class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
      <div class="min-w-0 space-y-3">
        <div class="flex items-center justify-between gap-3">
          <p class="text-[13px] tabular-nums text-ink-soft">
            {{ selectedIds.length }} sélectionné{{ selectedIds.length > 1 ? 's' : '' }} sur {{ pagination.total }}
          </p>
          <UButton color="neutral" variant="ghost" size="sm" :disabled="listLoading || !!listError || !rows.length" @click="toggleSelectAllPage">
            {{ allPageSelected ? 'Tout désélectionner' : 'Tout sélectionner' }}
          </UButton>
        </div>

        <ListSkeleton v-if="listLoading" label="Chargement des rendez-vous" />
        <UAlert v-else-if="listError" color="error" variant="subtle" title="Impossible de charger les rendez-vous" :description="listError">
          <template #actions><UButton color="neutral" variant="outline" @click="loadAppointments(requestedPage)">Réessayer</UButton></template>
        </UAlert>
        <UEmpty v-else-if="rows.length === 0" icon="i-lucide-calendar-x" title="Aucun rendez-vous" description="Aucun rendez-vous ne correspond à ces critères." />
        <ul v-else class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
          <li v-for="row in rows" :key="row.id">
            <label class="flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-mist/60 dark:hover:bg-gray-900/40">
              <UCheckbox :model-value="selectedIds.includes(String(row.id))" @update:model-value="(v) => toggleRow(row.id, v === true)" />
              <span class="min-w-0 flex-1">
                <span class="block truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ row.patient_display_name || 'Patient' }}</span>
                <span class="block truncate text-[13px] tabular-nums text-ink-soft">{{ formatRowMeta(row) }}</span>
                <span class="block truncate text-[12px] tabular-nums text-ink-faint">Réf. {{ String(row.id).slice(0, 8) }}</span>
              </span>
              <UBadge v-if="statusAttention(row.status)" :color="statusAttention(row.status)!.color" variant="subtle" :label="statusAttention(row.status)!.label" class="shrink-0" />
            </label>
          </li>
        </ul>

        <div v-if="pagination.pages > 1 && !listError" class="flex items-center justify-between">
          <UButton color="neutral" variant="outline" size="sm" icon="i-lucide-chevron-left" :disabled="listLoading || pagination.page <= 1" @click="loadAppointments(pagination.page - 1)">
            Précédent
          </UButton>
          <span class="text-[13px] tabular-nums text-ink-soft">Page {{ pagination.page }} sur {{ pagination.pages }}</span>
          <UButton color="neutral" variant="outline" size="sm" trailing-icon="i-lucide-chevron-right" :disabled="listLoading || pagination.page >= pagination.pages" @click="loadAppointments(pagination.page + 1)">
            Suivant
          </UButton>
        </div>
      </div>

      <aside class="h-fit min-w-0 space-y-4 rounded-[18px] bg-mist p-4 xl:sticky xl:top-24 dark:bg-gray-900">
        <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">Email à renvoyer</h2>
        <UFormField label="Type d’email">
          <USelect v-model="notificationType" :items="notificationTypeOptions" value-key="value" class="w-full" />
        </UFormField>
        <UFormField
          v-if="notificationType === 'new_appointment_pro'"
          label="Professionnels destinataires"
          help="Sans sélection, l’email part aux professionnels de la zone et aux personnes assignées."
        >
          <USelectMenu
            v-model="recipientProfileIds"
            :items="recipientSelectItems"
            value-key="value"
            multiple
            :loading="recipientsLoading"
            :disabled="recipientsLoading || !!recipientsError"
            placeholder="Tous les professionnels concernés"
            class="w-full"
            :filter-fields="['label']"
            :search-input="{ placeholder: 'Filtrer' }"
          />
          <div v-if="recipientsError" role="alert" class="mt-2 space-y-2">
            <p class="text-[13px] text-error">{{ recipientsError }}</p>
            <UButton color="neutral" variant="outline" size="sm" :loading="recipientsLoading" @click="loadRecipients">Recharger les destinataires</UButton>
          </div>
        </UFormField>
        <p class="text-[13px] tabular-nums text-ink-soft">
          {{ selectedIds.length || 0 }} rendez-vous<template v-if="notificationType === 'new_appointment_pro' && recipientProfileIds.length"> × {{ recipientProfileIds.length }} destinataire{{ recipientProfileIds.length > 1 ? 's' : '' }}</template>
        </p>
        <UButton
          block
          color="primary"
          icon="i-lucide-send"
          :loading="sending"
          :disabled="!selectedIds.length || !notificationType || sending || (notificationType === 'new_appointment_pro' && (recipientsLoading || !!recipientsError))"
          @click="submitResend"
        >
          Renvoyer l’email
        </UButton>
      </aside>
    </section>
  </AppPageShell>
</template>

<script setup lang="ts">
import { apiFetch } from '~/utils/api';
import { formatSlotShortFr } from '~/utils/appointment-datetime-fr';
import { fetchAllUsers, sortUsersByLabel, userDisplayLabel } from '~/utils/fetch-all-users';

definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'super_admin',
});

useHead({ title: 'Renvoi d’emails – Cary' });

const toast = useAppToast();
const route = useRoute();

const notificationTypeOptions = [
  { label: 'Rendez-vous créé (patient)', value: 'appointment_created' },
  { label: 'Confirmation (patient)', value: 'appointment_confirmation' },
  { label: 'Annulation (patient)', value: 'appointment_canceled_patient' },
  { label: 'Nouvelle demande (professionnels)', value: 'new_appointment_pro' },
  { label: 'Assignation préleveur', value: 'assigned_to_preleveur' },
  { label: 'Invitation à donner un avis', value: 'review_invitation' },
  { label: 'Résultats disponibles', value: 'results_ready' },
];

const typeFilterOptions = [
  { label: 'Tous les types', value: 'all' },
  { label: 'Soins infirmiers', value: 'nursing' },
  { label: 'Prélèvement', value: 'blood_test' },
];

const statusFilterOptions = [
  { label: 'Tous les statuts', value: 'all' },
  { label: 'En attente', value: 'pending' },
  { label: 'Confirmé', value: 'confirmed' },
  { label: 'Planifié', value: 'planned' },
  { label: 'En cours', value: 'inProgress' },
  { label: 'Terminé', value: 'completed' },
  { label: 'Annulé', value: 'canceled' },
];

const filters = reactive({ type: 'all', status: 'all', search: '' });
const rows = ref<any[]>([]);
const listLoading = ref(false);
const listError = ref('');
const requestedPage = ref(1);
let listRequestVersion = 0;
const pagination = ref({ page: 1, pages: 1, total: 0, limit: 20 });
const selectedIds = ref<string[]>([]);
const notificationType = ref('appointment_created');
const recipientProfileIds = ref<string[]>([]);
const recipientsLoading = ref(false);
const recipientsError = ref('');
const recipientUsers = ref<any[]>([]);
const sending = ref(false);

const recipientSelectItems = computed(() =>
  sortUsersByLabel(recipientUsers.value).map((u) => ({
    value: String(u.id),
    label: `${userDisplayLabel(u)} (${({ pro: 'Professionnel', nurse: 'Infirmier', lab: 'Laboratoire' } as Record<string, string>)[u.role] || u.role})`,
  })),
);

const allPageSelected = computed(
  () => rows.value.length > 0 && rows.value.every((r) => selectedIds.value.includes(String(r.id))),
);

/** « Soins infirmiers · 10 déc. · 19:00–20:00 » (heure France transmise telle quelle). */
function formatRowMeta(row: any): string {
  const parts: string[] = [row.type === 'nursing' ? 'Soins infirmiers' : 'Prélèvement'];
  const raw = row.scheduled_at ? String(row.scheduled_at) : '';
  const m = raw.match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (m) {
    const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
    parts.push(d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' }));
  }
  const slot = formatSlotShortFr(row.creneau, row.scheduled_at ?? null);
  if (slot) parts.push(slot);
  return parts.join(' · ');
}

/** Pastille seulement pour ce qui demande l'attention (règle commune). */
function statusAttention(status: string): { label: string; color: 'warning' | 'info' | 'neutral' } | null {
  const map: Record<string, { label: string; color: 'warning' | 'info' | 'neutral' }> = {
    pending: { label: 'En attente', color: 'warning' },
    inProgress: { label: 'En cours', color: 'info' },
    canceled: { label: 'Annulé', color: 'neutral' },
  };
  return map[status] ?? null;
}

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(() => [filters.type, filters.status], () => loadAppointments(1));
watch(() => filters.search, () => {
  if (searchTimer) clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadAppointments(1), 300);
});

function toggleRow(id: string, checked: boolean) {
  const key = String(id);
  if (checked) {
    if (!selectedIds.value.includes(key)) selectedIds.value.push(key);
  } else {
    selectedIds.value = selectedIds.value.filter((x) => x !== key);
  }
}

function toggleSelectAllPage() {
  if (allPageSelected.value) {
    const pageIds = new Set(rows.value.map((r) => String(r.id)));
    selectedIds.value = selectedIds.value.filter((id) => !pageIds.has(id));
  } else {
    for (const r of rows.value) {
      const id = String(r.id);
      if (!selectedIds.value.includes(id)) selectedIds.value.push(id);
    }
  }
}

function resetFilters() {
  filters.type = 'all';
  filters.status = 'all';
  filters.search = '';
  loadAppointments(1);
}

async function loadAppointments(page = 1) {
  const version = ++listRequestVersion;
  requestedPage.value = page;
  listLoading.value = true;
  listError.value = '';
  try {
    const qs = new URLSearchParams({
      page: String(page),
      limit: String(pagination.value.limit),
      view: 'cards',
    });
    if (filters.type !== 'all') qs.set('type', filters.type);
    if (filters.status !== 'all') qs.set('status', filters.status);
    if (filters.search.trim()) qs.set('search', filters.search.trim());
    const res = await apiFetch(`/admin/dispatch?${qs.toString()}`, { method: 'GET' });
    if (version !== listRequestVersion) return;
    if (res?.success) {
      rows.value = Array.isArray(res.data?.rows) ? res.data.rows : [];
      pagination.value = {
        page: Number(res.data?.pagination?.page ?? page),
        pages: Number(res.data?.pagination?.total_pages ?? res.data?.pagination?.pages ?? 1),
        total: Number(res.data?.pagination?.total ?? rows.value.length),
        limit: pagination.value.limit,
      };
    } else {
      throw new Error('Chargement impossible. Réessayez ; votre sélection est conservée.');
    }
  } catch {
    if (version === listRequestVersion) listError.value = 'Chargement impossible. Réessayez ; votre sélection est conservée.';
  } finally {
    if (version === listRequestVersion) listLoading.value = false;
  }
}

async function submitResend() {
  if (sending.value || !selectedIds.value.length || !notificationType.value) return;
  if (notificationType.value === 'new_appointment_pro' && (recipientsLoading.value || recipientsError.value)) return;
  if (!confirm(`Renvoyer « ${notificationTypeOptions.find((o) => o.value === notificationType.value)?.label} » pour ${selectedIds.value.length} RDV ?`)) {
    return;
  }
  sending.value = true;
  try {
    const body: Record<string, unknown> = {
      appointment_ids: selectedIds.value,
      notification_type: notificationType.value,
    };
    if (notificationType.value === 'new_appointment_pro' && recipientProfileIds.value.length) {
      body.recipient_profile_ids = recipientProfileIds.value;
    }
    const res = await apiFetch('/admin/appointments/notifications/resend', { method: 'POST', body });
    if (res?.success) {
      toast.add({
        title: 'Emails en file d\'envoi',
        description: `${res.data?.sent ?? 0} email(s) programmé(s)`,
        color: 'green',
      });
    } else {
      toast.add({ title: 'Erreur', description: (res as any)?.error, color: 'red' });
    }
  } catch (e: any) {
    toast.add({ title: 'Erreur', description: e?.message, color: 'red' });
  } finally {
    sending.value = false;
  }
}

async function loadRecipients() {
  if (recipientsLoading.value) return;
  recipientsLoading.value = true;
  recipientsError.value = '';
  try {
    const [pros, nurses, labs] = await Promise.all([
      fetchAllUsers({ role: 'pro', status: 'active' }),
      fetchAllUsers({ role: 'nurse', status: 'active' }),
      fetchAllUsers({ role: 'lab', status: 'active' }),
    ]);
    recipientUsers.value = [...pros, ...nurses, ...labs];
  } catch {
    recipientsError.value = 'Impossible de charger tous les destinataires. Votre sélection est conservée.';
  } finally {
    recipientsLoading.value = false;
  }
}

onMounted(() => {
  const preselect = typeof route.query.appointment_id === 'string' ? route.query.appointment_id.trim() : '';
  if (preselect) selectedIds.value = [preselect];
  void loadAppointments(1);
  void loadRecipients();
});
</script>
