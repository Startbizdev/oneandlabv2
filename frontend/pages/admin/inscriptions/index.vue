<template>
  <AppPageShell max-width="7xl" class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Inscriptions"
        description="Les demandes des laboratoires, professionnels et infirmiers à valider."
      />
    </template>

    <!-- Filtres : barre commune ; le statut (« à valider ») reste la vue principale, en onglets. -->
    <ListFilterBar
      v-model="filterValues"
      v-model:search="searchQuery"
      :fields="filterFields"
      search-label="Rechercher une demande"
      search-placeholder="Nom, email, SIRET, RPPS, Adeli"
      :result-count="filteredTotal"
    >
      <template #leading>
        <SegmentedTabs v-model="statusFilter" fill :options="statusTabs" label="Statut des demandes" />
      </template>
    </ListFilterBar>

    <ListSkeleton v-if="loading" variant="cards" label="Chargement des demandes" />

    <ListLoadError
      v-else-if="loadError"
      title="Inscriptions indisponibles"
      description="Impossible de charger les demandes. Vos filtres sont conservés."
      @retry="fetchRequests"
    />

    <UEmpty
      v-else-if="filteredRequests.length === 0"
      :icon="emptyState.icon"
      :title="emptyState.title"
      :description="emptyState.description"
      :actions="emptyState.actions"
    />

    <template v-else>
      <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,20rem),1fr))] gap-3">
        <article
          v-for="req in paginatedRequests"
          :key="req.id"
          class="flex flex-col rounded-[18px] bg-white ring-1 ring-line dark:bg-gray-950 dark:ring-gray-800"
        >
          <div class="flex flex-1 flex-col gap-3 p-4">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <h2 class="truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ fullName(req) }}</h2>
                <p class="text-[13px] text-ink-soft">{{ getRoleLabel(req.role) }} · reçue le {{ formatDate(req.created_at) }}</p>
              </div>
              <UBadge v-if="statusFilter === 'all' && statusAttention(req.status)" :color="statusAttention(req.status)!.color" variant="subtle" :label="statusAttention(req.status)!.label" class="shrink-0" />
            </div>

            <p v-if="req.invited_via_share" class="rounded-xl bg-mist px-3 py-2 text-[13px] text-ink-soft dark:bg-gray-900">
              {{ req.invited_via_share }}. À la validation, le partage est rattaché au compte.
            </p>

            <dl class="grid grid-cols-[6.5rem_minmax(0,1fr)] gap-x-3 gap-y-1.5 text-[13px]">
              <dt class="text-ink-soft">Email</dt>
              <dd class="min-w-0 break-all text-ink dark:text-gray-200">{{ req.email || '—' }}</dd>
              <template v-if="req.phone">
                <dt class="text-ink-soft">Téléphone</dt>
                <dd class="tabular-nums text-ink dark:text-gray-200">{{ req.phone }}</dd>
              </template>
              <template v-if="req.role === 'lab' && req.company_name">
                <dt class="text-ink-soft">Entreprise</dt>
                <dd class="min-w-0 text-ink dark:text-gray-200">{{ req.company_name }}</dd>
              </template>
              <template v-if="req.role === 'lab' && req.siret">
                <dt class="text-ink-soft">SIRET</dt>
                <dd class="tabular-nums text-ink dark:text-gray-200">{{ req.siret }}</dd>
              </template>
              <template v-if="(req.role === 'pro' || req.role === 'nurse') && req.rpps">
                <dt class="text-ink-soft">RPPS</dt>
                <dd class="tabular-nums text-ink dark:text-gray-200">{{ req.rpps }}</dd>
              </template>
              <template v-if="req.role === 'nurse' && req.adeli">
                <dt class="text-ink-soft">Adeli</dt>
                <dd class="tabular-nums text-ink dark:text-gray-200">{{ req.adeli }}</dd>
              </template>
              <template v-if="req.role === 'pro' && req.emploi">
                <dt class="text-ink-soft">Profession</dt>
                <dd class="text-ink dark:text-gray-200">{{ req.emploi }}</dd>
              </template>
              <template v-if="req.role === 'nurse' && req.gender">
                <dt class="text-ink-soft">Genre</dt>
                <dd class="text-ink dark:text-gray-200">{{ genderLabel(req.gender) }}</dd>
              </template>
              <template v-if="formatRegistrationAddress(req.address) !== '—'">
                <dt class="text-ink-soft">Adresse</dt>
                <dd class="min-w-0 text-ink dark:text-gray-200">{{ formatRegistrationAddress(req.address) }}</dd>
              </template>
            </dl>
          </div>

          <div v-if="req.status === 'accepted' && req.user_id" class="flex justify-end border-t border-line px-4 py-3 dark:border-gray-800">
            <UButton color="neutral" variant="outline" size="sm" icon="i-lucide-user-cog" :to="userProfileHref(req.user_id)">
              Configurer le compte
            </UButton>
          </div>

          <div v-else-if="req.status === 'pending'" class="flex justify-end gap-2 border-t border-line px-4 py-3 dark:border-gray-800">
            <UButton
              color="neutral"
              variant="ghost"
              size="sm"
              :loading="rejectingId === req.id"
              :disabled="acceptingId === req.id"
              @click="rejectRequest(req.id)"
            >
              Refuser
            </UButton>
            <UButton
              color="primary"
              size="sm"
              icon="i-lucide-check"
              :loading="acceptingId === req.id"
              :disabled="rejectingId === req.id"
              @click="acceptRequest(req.id)"
            >
              Accepter
            </UButton>
          </div>
        </article>
      </div>

      <div v-if="filteredTotal > 0" class="flex flex-col items-center justify-between gap-3 sm:flex-row">
        <p class="text-[13px] tabular-nums text-ink-soft">
          <template v-if="totalPages > 1">{{ rangeStart }}–{{ rangeEnd }} sur </template>{{ filteredTotal }} demande{{ filteredTotal > 1 ? 's' : '' }}
        </p>
        <UPagination
          v-if="totalPages > 1"
          v-model:page="currentPage"
          :total="filteredTotal"
          :items-per-page="pageSize"
          :sibling-count="1"
          show-edges
        />
      </div>
    </template>
  </AppPageShell>
</template>

<script setup lang="ts">
import { apiFetch } from '~/utils/api';
import type { ListFilterField } from '~/utils/list-filters';
import { labelFromAppointmentAddressField } from '~/utils/address-display';

definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: ['super_admin'],
});

useHead({ title: 'Inscriptions – Cary' });

type RegistrationRow = {
  id: string;
  role: string;
  status: string;
  email?: string;
  first_name?: string;
  last_name?: string;
  phone?: string;
  siret?: string;
  company_name?: string;
  rpps?: string;
  adeli?: string;
  emploi?: string;
  gender?: string;
  address?: unknown;
  created_at?: string;
  user_id?: string | null;
  /** « Invité via un partage de Shany A., infirmière » */
  invited_via_share?: string | null;
};

const toast = useAppToast();
const router = useRouter();
const requests = ref<RegistrationRow[]>([]);
const loading = ref(true);
const loadError = ref(false);
let requestVersion = 0;
const searchQuery = ref('');
const debouncedSearch = ref('');
type StatusFilter = 'pending' | 'accepted' | 'rejected' | 'all';
const statusFilter = ref<StatusFilter>('pending');
const roleFilter = ref('all');
const acceptingId = ref<string | null>(null);
const rejectingId = ref<string | null>(null);
const currentPage = ref(1);
const pageSize = 9;

let searchDebounceTimer: ReturnType<typeof setTimeout> | null = null;
watch(searchQuery, (q) => {
  if (searchDebounceTimer) clearTimeout(searchDebounceTimer);
  searchDebounceTimer = setTimeout(() => {
    debouncedSearch.value = q;
  }, 220);
}, { immediate: true });

const filterValues = reactive({ role: roleFilter });

const roleOptions = [
  { label: 'Tous les profils', value: 'all' },
  { label: 'Laboratoires', value: 'lab' },
  { label: 'Professionnels', value: 'pro' },
  { label: 'Infirmiers', value: 'nurse' },
];

const filterFields: ListFilterField[] = [{ key: 'role', label: 'Profil', options: roleOptions }];

/** Demandes du profil choisi : sert aux compteurs des onglets et à la liste. */
const roleScoped = computed(() =>
  roleFilter.value === 'all' ? requests.value : requests.value.filter((r) => r.role === roleFilter.value),
);

/** Seul le nombre « à valider » est affiché : c'est le seul qui appelle une action. */
const statusTabs = computed(() => {
  const pending = roleScoped.value.filter((r) => r.status === 'pending').length;
  return [
    { value: 'pending' as const, label: 'À valider', count: pending || undefined },
    { value: 'accepted' as const, label: 'Acceptées' },
    { value: 'rejected' as const, label: 'Refusées' },
    { value: 'all' as const, label: 'Toutes' },
  ];
});

const filteredRequests = computed(() => {
  let list = statusFilter.value === 'all'
    ? [...roleScoped.value]
    : roleScoped.value.filter((r) => r.status === statusFilter.value);
  if (debouncedSearch.value.trim()) {
    const q = debouncedSearch.value.toLowerCase().trim();
    list = list.filter((r) => {
      const addressLabel = formatRegistrationAddress(r.address).toLowerCase();
      return (
        (r.email || '').toLowerCase().includes(q)
        || (r.first_name || '').toLowerCase().includes(q)
        || (r.last_name || '').toLowerCase().includes(q)
        || fullName(r).toLowerCase().includes(q)
        || (r.siret || '').includes(q)
        || (r.adeli || '').includes(q)
        || (r.rpps || '').includes(q)
        || (r.company_name || '').toLowerCase().includes(q)
        || (r.phone || '').includes(q)
        || addressLabel.includes(q)
      );
    });
  }
  return list;
});

const hasNarrowing = computed(() => debouncedSearch.value.trim() !== '' || roleFilter.value !== 'all');

/** État vide adapté : « tout est traité » n'est pas une erreur de filtre. */
const emptyState = computed(() => {
  if (hasNarrowing.value) {
    return {
      icon: 'i-lucide-search-x',
      title: 'Aucune demande',
      description: 'Aucune demande ne correspond à cette recherche.',
      actions: [{ label: 'Effacer la recherche', color: 'neutral' as const, variant: 'outline' as const, onClick: resetFilters }],
    };
  }
  if (statusFilter.value === 'pending') {
    return {
      icon: 'i-lucide-check-check',
      title: 'Aucune demande à valider',
      description: 'Toutes les inscriptions ont été traitées.',
      actions: requests.value.length
        ? [{ label: 'Voir toutes les demandes', color: 'neutral' as const, variant: 'outline' as const, onClick: () => { statusFilter.value = 'all'; } }]
        : undefined,
    };
  }
  return { icon: 'i-lucide-inbox', title: 'Aucune demande', description: 'Aucune demande dans cette catégorie.', actions: undefined };
});

const filteredTotal = computed(() => filteredRequests.value.length);
const totalPages = computed(() => Math.max(1, Math.ceil(filteredTotal.value / pageSize)));
const rangeStart = computed(() => (filteredTotal.value === 0 ? 0 : (currentPage.value - 1) * pageSize + 1));
const rangeEnd = computed(() => Math.min(currentPage.value * pageSize, filteredTotal.value));

const paginatedRequests = computed(() => {
  const start = (currentPage.value - 1) * pageSize;
  return filteredRequests.value.slice(start, start + pageSize);
});

function fullName(req: RegistrationRow) {
  return [req.first_name, req.last_name].filter(Boolean).join(' ') || '—';
}

function userProfileHref(userId: string) {
  return `/profile?userId=${encodeURIComponent(userId)}`;
}

function openUserProfile(userId: string) {
  void router.push(userProfileHref(userId));
}

function formatRegistrationAddress(raw: unknown) {
  const label = labelFromAppointmentAddressField(raw);
  if (label && !label.trim().startsWith('{')) return label;
  const s = typeof raw === 'string' ? raw : '';
  const match = s.match(/"label"\s*:\s*"([^"]+)"/);
  if (match?.[1]) return match[1];
  return label || '—';
}

function genderLabel(gender: string) {
  const labels: Record<string, string> = {
    male: 'Homme',
    female: 'Femme',
    other: 'Autre',
  };
  return labels[gender] || gender;
}

function getRoleLabel(role: string) {
  const l: Record<string, string> = { lab: 'Laboratoire', pro: 'Professionnel', nurse: 'Infirmier' };
  return l[role] || role;
}

/** Pastille seulement dans « Toutes » (l'onglet dit déjà le statut) et pour ce qui demande l'attention. */
function statusAttention(status: string): { label: string; color: 'warning' | 'neutral' } | null {
  if (status === 'pending') return { label: 'À valider', color: 'warning' };
  if (status === 'rejected') return { label: 'Refusée', color: 'neutral' };
  return null;
}

function formatDate(d?: string) {
  if (!d) return '—';
  return new Date(d).toLocaleDateString('fr-FR', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  });
}

function resetFilters() {
  searchQuery.value = '';
  debouncedSearch.value = '';
  roleFilter.value = 'all';
  currentPage.value = 1;
}

async function fetchRequests() {
  const version = ++requestVersion;
  loading.value = true;
  loadError.value = false;
  try {
    // Toutes les demandes en une fois : les onglets et le profil filtrent sur place (compteurs justes, pas d'attente).
    const response = await apiFetch<{ success: boolean; data: RegistrationRow[] }>(
      '/registration-requests',
      { method: 'GET' },
    );
    if (version !== requestVersion) return;
    if (!response?.success || !Array.isArray(response.data)) throw new Error('Chargement impossible');
    requests.value = response.data;
  } catch (e) {
    if (version === requestVersion) loadError.value = true;
  } finally {
    if (version === requestVersion) loading.value = false;
  }
}

async function acceptRequest(id: string) {
  acceptingId.value = id;
  try {
    const response = await apiFetch<{
      success: boolean;
      data?: { user_id?: string; linked_existing?: boolean };
      error?: string;
    }>(
      `/registration-requests/${id}/accept`,
      { method: 'PUT' },
    );
    if (response?.success) {
      const userId = response.data?.user_id;
      if (userId) {
        const idx = requests.value.findIndex((r) => r.id === id);
        if (idx >= 0) {
          requests.value[idx] = {
            ...requests.value[idx],
            status: 'accepted',
            user_id: userId,
          };
        }
        toast.add({
          title: 'Demande acceptée',
          description: response.data?.linked_existing
            ? 'Compte existant mis à jour — ouvrez le profil pour finaliser la configuration.'
            : 'Compte créé — ouvrez le profil pour finaliser la configuration.',
          color: 'success',
          duration: 7000,
          actions: [{
            label: 'Voir le profil',
            onClick: () => openUserProfile(userId),
          }],
        });
      } else {
        toast.add({ title: 'Demande acceptée', color: 'success' });
        await fetchRequests();
      }
    } else {
      toast.add({ title: 'Erreur', description: response?.error ?? 'Échec', color: 'error' });
    }
  } catch (e) {
    toast.add({
      title: 'Erreur',
      description: e instanceof Error ? e.message : 'Échec',
      color: 'error',
    });
  } finally {
    acceptingId.value = null;
  }
}

async function rejectRequest(id: string) {
  if (!confirm('Refuser cette demande d\'inscription ?')) return;
  rejectingId.value = id;
  try {
    const response = await apiFetch<{ success: boolean; error?: string }>(
      `/registration-requests/${id}/reject`,
      { method: 'PUT' },
    );
    if (response?.success) {
      const idx = requests.value.findIndex((r) => r.id === id);
      if (idx >= 0) requests.value[idx] = { ...requests.value[idx]!, status: 'rejected' };
      toast.add({ title: 'Demande refusée', color: 'success' });
    } else {
      toast.add({ title: 'Erreur', description: response?.error ?? 'Échec', color: 'error' });
    }
  } catch (e) {
    toast.add({
      title: 'Erreur',
      description: e instanceof Error ? e.message : 'Échec',
      color: 'error',
    });
  } finally {
    rejectingId.value = null;
  }
}

watch([statusFilter, roleFilter, debouncedSearch], () => {
  currentPage.value = 1;
});

watch(filteredTotal, (total) => {
  const maxPage = Math.max(1, Math.ceil(total / pageSize));
  if (currentPage.value > maxPage) currentPage.value = maxPage;
});

onMounted(() => {
  void fetchRequests();
});
</script>
