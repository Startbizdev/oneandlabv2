<template>
  <AppPageShell class="space-y-6" :header-bleed="layoutBleed">
    <template #pageHeader>
      <AppPageHeader :edge-bleed="false" :title="title" :description="description" />
    </template>

    <div class="flex flex-col gap-6">
      <ListSearchInput
        v-model="search"
        placeholder="Patient, analyse, fichier"
        label="Rechercher un résultat"
        class="w-full lg:max-w-md"
      />

      <ListSkeleton v-if="loading" label="Chargement des résultats" />

      <UEmpty
        v-else-if="items.length === 0"
        icon="i-lucide-flask-conical"
        :title="search.trim() ? 'Aucun résultat trouvé' : emptyTitle"
        :description="search.trim() ? 'Essayez un autre mot-clé.' : emptyDescription"
      />

      <!-- Une ligne par résultat : qui et quoi en titre, quand et quel fichier dessous, actions à droite. -->
      <section v-else class="flex flex-col gap-3" aria-labelledby="results-count">
        <h2 id="results-count" class="text-[13px] font-normal text-ink-soft">
          {{ items.length }} résultat{{ items.length > 1 ? 's' : '' }}
        </h2>
        <ul class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
          <li
            v-for="item in items"
            :key="item.medical_document_id || item.id"
            class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center"
          >
            <div class="flex min-w-0 flex-1 items-center gap-3">
              <span class="grid size-10 shrink-0 place-items-center rounded-full bg-mist text-ink-soft" aria-hidden="true">
                <UIcon name="i-lucide-flask-conical" class="size-[18px]" />
              </span>
              <div class="min-w-0">
                <p class="truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ headline(item) }}</p>
                <p class="truncate text-[13px] text-ink-soft">{{ detail(item) }}</p>
              </div>
            </div>
            <div class="flex shrink-0 gap-2 max-sm:pl-[3.25rem]">
              <UButton size="sm" color="neutral" variant="ghost" :to="appointmentHref(item.appointment_id)">
                Voir le RDV
              </UButton>
              <UButton
                size="sm"
                color="neutral"
                variant="outline"
                icon="i-lucide-download"
                :loading="downloadingId === (item.medical_document_id || item.id)"
                :on-click="() => downloadItem(item)"
              >
                Télécharger
              </UButton>
            </div>
          </li>
        </ul>
      </section>
    </div>
  </AppPageShell>
</template>

<script setup lang="ts">
import type { LabResultListItem } from '@oneandlab/shared-types';
import { apiFetch } from '~/utils/api';

const props = withDefaults(
  defineProps<{
    role: 'patient' | 'nurse' | 'pro';
    appointmentBasePath: string;
    title?: string;
    description?: string;
    emptyTitle?: string;
    emptyDescription?: string;
    layoutBleed?: 'dashboard' | 'patient' | false;
  }>(),
  {
    title: 'Résultats',
    description: 'Consultez et téléchargez vos résultats d’analyses.',
    emptyTitle: 'Aucun résultat',
    emptyDescription: 'Les résultats déposés par le laboratoire apparaîtront ici.',
    layoutBleed: 'dashboard',
  },
);

const toast = useAppToast();
const config = useRuntimeConfig();

const search = ref('');
const loading = ref(true);
const items = ref<LabResultListItem[]>([]);
const downloadingId = ref<string | null>(null);

let searchTimer: ReturnType<typeof setTimeout> | undefined;
watch(search, () => {
  if (searchTimer) clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    void loadResults();
  }, 300);
});

function patientName(item: LabResultListItem): string {
  const n = `${item.patient_first_name ?? ''} ${item.patient_last_name ?? ''}`.trim();
  return n || 'Patient';
}

function formatDate(value?: string | null): string {
  if (!value) return '';
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return '';
  return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' });
}

/** Titre : le patient (côté soignant) et l'analyse. */
function headline(item: LabResultListItem): string {
  const parts: string[] = [];
  if (props.role !== 'patient') parts.push(patientName(item));
  parts.push(item.category_name || 'Résultats d’analyses');
  return parts.join(' · ');
}

/** Détail : date du rendez-vous et nom du fichier. */
function detail(item: LabResultListItem): string {
  const parts: string[] = [];
  const rdvDate = formatDate(item.appointment_scheduled_at ?? item.created_at);
  if (rdvDate) parts.push(`RDV du ${rdvDate}`);
  if (item.file_name?.trim()) parts.push(item.file_name.trim());
  return parts.join(' · ') || 'Document PDF';
}

function appointmentHref(appointmentId: string) {
  return `${props.appointmentBasePath}/${encodeURIComponent(appointmentId)}#resultats`;
}

/** Dernière recherche lancée : une réponse plus ancienne (frappe rapide) est ignorée. */
let resultsRequest = 0;

async function loadResults() {
  const request = ++resultsRequest;
  loading.value = true;
  try {
    const q = search.value.trim();
    const qs = q ? `&q=${encodeURIComponent(q)}` : '';
    const res = await apiFetch(`/lab-results?limit=100${qs}`, { method: 'GET' });
    if (request !== resultsRequest) return;
    items.value = res?.success && res.data?.items ? res.data.items : [];
  } catch (e: any) {
    if (request !== resultsRequest) return;
    items.value = [];
    toast.add({
      title: 'Erreur',
      description: e?.message || 'Impossible de charger les résultats',
      color: 'error',
    });
  } finally {
    if (request === resultsRequest) loading.value = false;
  }
}

async function downloadItem(item: LabResultListItem) {
  const id = item.medical_document_id || item.id;
  if (!id) return;
  downloadingId.value = id;
  try {
    const apiBase = config.public?.apiBase || '';
    const token = typeof localStorage !== 'undefined' ? localStorage.getItem('auth_token') : null;
    const url = `${apiBase}/medical-documents/${encodeURIComponent(id)}/download?t=${Date.now()}`;
    const headers: Record<string, string> = {};
    if (token) headers.Authorization = `Bearer ${token}`;
    const response = await fetch(url, { headers, credentials: 'include' });
    if (!response.ok) throw new Error('Téléchargement impossible');
    const blob = await response.blob();
    const objectUrl = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = objectUrl;
    link.download = item.file_name?.trim() || 'resultats.pdf';
    link.click();
    URL.revokeObjectURL(objectUrl);
    toast.add({ title: 'Téléchargement lancé', color: 'success' });
  } catch (e: any) {
    toast.add({
      title: 'Erreur',
      description: e?.message || 'Téléchargement impossible',
      color: 'error',
    });
  } finally {
    downloadingId.value = null;
  }
}

onMounted(() => {
  void loadResults();
});
</script>
