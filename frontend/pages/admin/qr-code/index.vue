<template>
  <AppPageShell max-width="7xl" class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="QR codes"
        description="Les QR codes des professionnels : scans, rendez-vous obtenus et téléchargement."
      />
    </template>

    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
      <ListSearchInput v-model="searchQuery" placeholder="Nom ou code" label="Rechercher un QR code" class="w-full sm:max-w-md" />
      <USelect v-model="roleFilter" :items="roleOptions" value-key="value" aria-label="Rôle" class="w-full sm:w-44" />
    </div>

    <UAlert v-if="loadError" color="error" variant="subtle" title="Impossible de charger les QR codes" :description="loadError">
      <template #actions><UButton color="neutral" variant="outline" @click="load">Réessayer</UButton></template>
    </UAlert>
    <ListSkeleton v-else-if="loading" label="Chargement des QR codes" />
    <UEmpty
      v-else-if="!paginatedItems.length"
      icon="i-lucide-qr-code"
      title="Aucun QR code"
      description="Aucun professionnel ne correspond à ces critères."
      :actions="[{ label: 'Réinitialiser les filtres', color: 'neutral', variant: 'outline', onClick: resetFilters }]"
    />

    <div v-else class="space-y-3">
      <!-- Liste commune : qui, chiffres du QR code ; téléchargements à droite (sous la ligne sur mobile). -->
      <ul class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
        <li v-for="item in paginatedItems" :key="rowData(item).profile_id" class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:gap-3">
          <div class="min-w-0 flex-1">
            <p class="truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ rowLabel(item, 'display_name') || '—' }}</p>
            <p class="truncate text-[13px] tabular-nums text-ink-soft">
              {{ roleLabel(rowLabel(item, 'user_role')) }} · {{ qrStats(item).scans }} scan{{ qrStats(item).scans > 1 ? 's' : '' }} · {{ qrStats(item).visits }} visite{{ qrStats(item).visits > 1 ? 's' : '' }} · {{ qrStats(item).conversions }} rendez-vous
            </p>
            <p class="truncate text-[12px] tabular-nums text-ink-faint" :title="rowLabel(item, 'token')">Code {{ truncateToken(rowLabel(item, 'token')) }}</p>
          </div>
          <div class="flex shrink-0 items-center gap-1">
            <UButton
              v-if="rowLabel(item, 'scan_url')"
              color="neutral"
              variant="ghost"
              size="sm"
              icon="i-lucide-external-link"
              :to="rowLabel(item, 'scan_url')"
              target="_blank"
            >
              Voir
            </UButton>
            <UButton
              color="neutral"
              variant="ghost"
              size="sm"
              icon="i-lucide-download"
              :loading="downloadingKey === `${rowData(item).profile_id}-poster`"
              @click="downloadPng(rowData(item).profile_id, false)"
            >
              Affiche
            </UButton>
            <UButton
              color="neutral"
              variant="ghost"
              size="sm"
              icon="i-lucide-qr-code"
              :loading="downloadingKey === `${rowData(item).profile_id}-raw`"
              @click="downloadPng(rowData(item).profile_id, true)"
            >
              QR seul
            </UButton>
          </div>
        </li>
      </ul>

      <div v-if="filteredTotal > 0" class="flex flex-col items-center justify-between gap-3 sm:flex-row">
        <p class="text-[13px] tabular-nums text-ink-soft">{{ rangeStart }}–{{ rangeEnd }} sur {{ filteredTotal }}</p>
        <UPagination
          v-if="totalPages > 1"
          v-model:page="currentPage"
          :total="filteredTotal"
          :items-per-page="pageSize"
          :sibling-count="1"
          show-edges
        />
      </div>
    </div>
  </AppPageShell>
</template>

<script setup lang="ts">
import { apiFetch, apiFetchBlob } from '~/utils/api';

definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: ['super_admin'],
});

useHead({ title: 'QR codes – Cary' });

type AdminQrRow = {
  profile_id: string;
  token: string;
  user_role: string;
  display_name?: string;
  scan_url?: string;
  analytics?: { scans?: number; visits?: number; conversions?: number };
};

const loading = ref(true);
const loadError = ref('');
const downloadingKey = ref<string | null>(null);
const items = ref<AdminQrRow[]>([]);
const roleFilter = ref('all');
const searchQuery = ref('');
const debouncedSearch = ref('');
const currentPage = ref(1);
const pageSize = 20;
const toast = useAppToast();

let searchDebounceTimer: ReturnType<typeof setTimeout> | null = null;
watch(searchQuery, (q) => {
  if (searchDebounceTimer) clearTimeout(searchDebounceTimer);
  searchDebounceTimer = setTimeout(() => {
    debouncedSearch.value = q;
  }, 220);
}, { immediate: true });

const roleOptions = [
  { label: 'Tous les rôles', value: 'all' },
  { label: 'Infirmier', value: 'nurse' },
  { label: 'Laboratoire', value: 'lab' },
  { label: 'Sous-compte', value: 'subaccount' },
  { label: 'Professionnel', value: 'pro' },
];

const filteredItems = computed(() => {
  let list = [...items.value];
  if (roleFilter.value && roleFilter.value !== 'all') {
    list = list.filter((r) => r.user_role === roleFilter.value);
  }
  if (debouncedSearch.value.trim()) {
    const q = debouncedSearch.value.toLowerCase().trim();
    list = list.filter((r) =>
      (r.display_name || '').toLowerCase().includes(q)
      || (r.token || '').toLowerCase().includes(q),
    );
  }
  return list;
});

const filteredTotal = computed(() => filteredItems.value.length);
const totalPages = computed(() => Math.max(1, Math.ceil(filteredTotal.value / pageSize)));
const rangeStart = computed(() => (filteredTotal.value === 0 ? 0 : (currentPage.value - 1) * pageSize + 1));
const rangeEnd = computed(() => Math.min(currentPage.value * pageSize, filteredTotal.value));

const paginatedItems = computed(() => {
  const start = (currentPage.value - 1) * pageSize;
  return filteredItems.value.slice(start, start + pageSize);
});

function rowData(row: { original: AdminQrRow } | AdminQrRow): AdminQrRow {
  return 'original' in row ? row.original : row;
}

function rowLabel(row: { original: AdminQrRow } | AdminQrRow, key: keyof AdminQrRow): string {
  const v = rowData(row)[key];
  return v == null ? '' : String(v);
}

function qrStats(row: { original: AdminQrRow } | AdminQrRow) {
  const a = rowData(row).analytics ?? {};
  return {
    scans: a.scans ?? 0,
    visits: a.visits ?? 0,
    conversions: a.conversions ?? 0,
  };
}

function roleLabel(role: string) {
  const labels: Record<string, string> = {
    nurse: 'Infirmier',
    lab: 'Laboratoire',
    subaccount: 'Sous-compte',
    pro: 'Professionnel',
  };
  return labels[role] || role;
}

function truncateToken(token?: string) {
  const t = String(token ?? '');
  if (t.length <= 14) return t || '—';
  return `${t.slice(0, 8)}…${t.slice(-4)}`;
}

function triggerBlobDownload(blob: Blob, filename: string) {
  const url = URL.createObjectURL(blob);
  const anchor = document.createElement('a');
  anchor.href = url;
  anchor.download = filename;
  anchor.click();
  URL.revokeObjectURL(url);
}

async function downloadPng(profileId: string, raw: boolean) {
  const key = `${profileId}-${raw ? 'raw' : 'poster'}`;
  if (downloadingKey.value) return;
  downloadingKey.value = key;
  try {
    const q = raw ? '?raw=1' : '';
    const { blob } = await apiFetchBlob(`/admin/qr/${encodeURIComponent(profileId)}/png${q}`);
    const name = raw ? `cary-qr-${profileId}.png` : `cary-affiche-${profileId}.png`;
    triggerBlobDownload(blob, name);
  } catch (e: unknown) {
    toast.add({
      title: 'Téléchargement impossible',
      description: e instanceof Error ? e.message : 'Accès refusé ou session expirée.',
      color: 'error',
    });
  } finally {
    downloadingKey.value = null;
  }
}

function resetFilters() {
  searchQuery.value = '';
  debouncedSearch.value = '';
  roleFilter.value = 'all';
  currentPage.value = 1;
}

async function load() {
  loading.value = true;
  loadError.value = '';
  try {
    const collected: AdminQrRow[] = [];
    const ids = new Set<string>();
    for (let offset = 0; ; offset += 100) {
      const res = await apiFetch<{ success: boolean; data: { items: AdminQrRow[]; total?: number } | AdminQrRow[] }>(
        `/admin/qr?limit=100&offset=${offset}`, { method: 'GET' },
      );
      const payload = res.data;
      const rows = Array.isArray(payload) ? payload : payload?.items;
      if (!res.success || !Array.isArray(rows)) throw new Error('La liste des QR codes est indisponible. Réessayez.');
      const before = collected.length;
      for (const row of rows) {
        if (!ids.has(row.profile_id)) { ids.add(row.profile_id); collected.push(row); }
      }
      const total = Array.isArray(payload) ? undefined : payload?.total;
      if (typeof total === 'number' ? collected.length >= total : rows.length < 100) break;
      if (collected.length === before) throw new Error('La liste complète des QR codes n’a pas pu être chargée. Réessayez.');
    }
    items.value = collected;
  } catch (e: unknown) {
    items.value = [];
    loadError.value = e instanceof Error ? e.message : 'La liste des QR codes est indisponible. Réessayez.';
  } finally {
    loading.value = false;
  }
}

watch([roleFilter, debouncedSearch], () => {
  currentPage.value = 1;
});

watch(filteredTotal, (total) => {
  const maxPage = Math.max(1, Math.ceil(total / pageSize));
  if (currentPage.value > maxPage) currentPage.value = maxPage;
});

onMounted(() => {
  void load();
});
</script>
