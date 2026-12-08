<template>
  <AppPageShell max-width="7xl" class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Attribution"
        description="Qui a créé chaque rendez-vous, à qui il a été proposé et qui l’a accepté."
      >
        <template #actions>
          <UButton color="neutral" variant="outline" icon="i-lucide-refresh-cw" :loading="loading" @click="reload">Actualiser</UButton>
        </template>
      </AppPageHeader>
    </template>

    <UAlert v-if="error" color="error" variant="subtle" :title="error">
      <template #actions><UButton color="neutral" variant="outline" @click="reload">Réessayer</UButton></template>
    </UAlert>

    <StatTiles :items="kpiCards" :loading="!dashboardData && loading" />

    <!-- Filtres : recherche et menus, puis la période. -->
    <div class="space-y-2">
      <div class="flex flex-col gap-2 lg:flex-row lg:items-center">
        <ListSearchInput v-model="filters.search" placeholder="Patient, créateur, référence" label="Rechercher une attribution" class="w-full lg:max-w-sm" />
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:flex">
          <USelect v-model="filters.type" :items="typeOptions" value-key="value" aria-label="Type de soin" class="min-w-0 lg:w-40" />
          <USelect v-model="filters.status" :items="statusOptions" value-key="value" aria-label="Statut du rendez-vous" class="min-w-0 lg:w-40" />
          <USelect v-model="filters.dispatch_mode" :items="dispatchModeOptions" value-key="value" aria-label="Mode d’envoi" class="col-span-2 min-w-0 sm:col-span-1 lg:w-48" />
        </div>
      </div>
      <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
        <div class="flex min-w-0 items-center gap-2">
          <span class="text-[13px] text-ink-soft">Du</span>
          <UInput v-model="filters.date_from" type="date" aria-label="Date de début" class="min-w-0 flex-1 sm:w-40 sm:flex-none" />
          <span class="text-[13px] text-ink-soft">au</span>
          <UInput v-model="filters.date_to" type="date" aria-label="Date de fin" class="min-w-0 flex-1 sm:w-40 sm:flex-none" />
        </div>
        <UButton color="neutral" variant="ghost" size="sm" class="self-start sm:self-auto" @click="clearFilters">Réinitialiser les filtres</UButton>
      </div>
    </div>

    <ListSkeleton v-if="loading && !tableRows.length" variant="cards" label="Chargement des attributions" />

    <UEmpty
      v-else-if="!loading && !error && tableRows.length === 0"
      icon="i-lucide-radio-tower"
      title="Aucun rendez-vous"
      description="Aucun rendez-vous ne correspond à ces filtres. Élargissez la période."
      :actions="[{ label: 'Réinitialiser les filtres', color: 'neutral', variant: 'outline', onClick: clearFilters }]"
    />

    <template v-else-if="!error">
      <p class="text-[13px] tabular-nums text-ink-soft">
        {{ pagination.total }} rendez-vous<span v-if="pagination.total_pages > 1"> · page {{ pagination.page }} sur {{ pagination.total_pages }}</span>
      </p>

      <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,20rem),1fr))] gap-3">
        <button
          v-for="row in tableRows"
          :key="row.id"
          type="button"
          class="flex flex-col gap-3 rounded-[18px] bg-white p-4 text-left ring-1 ring-line transition-shadow hover:ring-[#c9d3d0] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900 dark:bg-gray-950 dark:ring-gray-800"
          :aria-label="`Voir l’historique d’attribution de ${row.patient_display_name || 'ce rendez-vous'}`"
          @click="openDetail(row.id)"
        >
          <div class="flex w-full items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="font-display text-[13px] font-bold tabular-nums text-ink dark:text-white">{{ whenLabel(row) }}</p>
              <p class="truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ row.patient_display_name || 'Patient inconnu' }}</p>
              <p class="text-[13px] text-ink-soft">{{ typeLabel(row.type) }}</p>
            </div>
            <div class="flex shrink-0 flex-col items-end gap-1">
              <UBadge v-if="statusAttention(row.status)" :color="statusAttention(row.status)!.color" variant="subtle" :label="statusAttention(row.status)!.label" />
              <UBadge v-if="row.has_redispatch" color="info" variant="subtle" label="Relancé" />
            </div>
          </div>

          <dl class="grid w-full grid-cols-[6.5rem_minmax(0,1fr)] gap-x-3 gap-y-1.5 border-t border-line pt-3 text-[13px] dark:border-gray-800">
            <dt class="text-ink-soft">Créé par</dt>
            <dd class="min-w-0 truncate text-ink dark:text-gray-200">{{ row.created_by_display_name || '—' }}<span class="text-ink-soft"> · {{ roleLabel(row.created_by_role) }}</span></dd>
            <dt class="text-ink-soft">Envoi</dt>
            <dd class="min-w-0 truncate text-ink dark:text-gray-200">{{ dispatchModeLabel(row.dispatch_mode) }}<template v-if="row.preferred_lab_brand_name"> · {{ row.preferred_lab_brand_name }}</template></dd>
            <dt class="text-ink-soft">Propositions</dt>
            <dd class="min-w-0 truncate tabular-nums text-ink dark:text-gray-200">{{ row.pending_offers_count }} en cours<span v-if="row.last_event_at" class="text-ink-soft"> · {{ formatDateShort(row.last_event_at) }}</span></dd>
            <dt class="text-ink-soft">Assigné à</dt>
            <dd class="min-w-0 truncate text-ink dark:text-gray-200">{{ assignedSummary(row) }}</dd>
          </dl>
        </button>
      </div>

      <div v-if="pagination.total_pages > 1" class="flex items-center justify-between">
        <UButton color="neutral" variant="outline" size="sm" icon="i-lucide-chevron-left" :disabled="pagination.page <= 1 || loading" @click="goPage(pagination.page - 1)">Précédent</UButton>
        <span class="text-[13px] tabular-nums text-ink-soft">Page {{ pagination.page }} sur {{ pagination.total_pages }}</span>
        <UButton color="neutral" variant="outline" size="sm" trailing-icon="i-lucide-chevron-right" :disabled="pagination.page >= pagination.total_pages || loading" @click="goPage(pagination.page + 1)">Suivant</UButton>
      </div>
    </template>

    <!-- Détail -->
    <USlideover
      v-model:open="detailOpen"
      :title="detailTitle"
      description="Parcours complet : création, envois, propositions et acceptation."
      :ui="{ content: 'max-w-2xl', body: 'space-y-4 overflow-y-auto' }"
      @update:open="onDetailOpenChange"
    >
      <template #body>
        <div v-if="detailLoading" class="py-12 text-center text-muted">Chargement…</div>
        <UAlert
          v-else-if="detailError"
          color="error"
          variant="subtle"
          :title="detailError"
          :actions="[{ label: 'Réessayer', onClick: () => { if (selectedId) return fetchDetail(selectedId) } }]"
        />
        <template v-else-if="detailData">
          <UAlert
            v-if="detailData.history_incomplete"
            color="warning"
            variant="subtle"
            icon="i-lucide-info"
            :title="detailData.history_incomplete_message || 'Historique partiel'"
          />
          <div class="flex flex-wrap gap-2">
            <UButton
              color="primary"
              size="sm"
              icon="i-lucide-external-link"
              :to="`/admin/appointments/${detailData.identity.appointment_id}`"
            >
              Ouvrir le rendez-vous
            </UButton>
            <UButton
              v-if="detailData.identity.creator?.id"
              variant="outline"
              size="sm"
              :to="`/admin/users?user_id=${detailData.identity.creator.id}`"
            >
              Voir le créateur
            </UButton>
          </div>
          <AdminDispatchActorsCard :identity="detailData.identity" />
          <AdminDispatchOffersPanel
            :active-offers="detailData.active_offers"
            :dispatch-waves="detailData.dispatch_waves"
            :share-tokens="detailData.share_tokens"
          />
          <AdminDispatchTimeline :items="detailData.timeline" />
        </template>
      </template>
    </USlideover>
  </AppPageShell>
</template>

<script setup lang="ts">
import type { AdminDispatchListRow } from '@oneandlab/shared-types'
import { formatSlotShortFr } from '~/utils/appointment-datetime-fr'
import type { AdminDispatchFilters } from '~/composables/useAdminDispatch'

definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: ['super_admin'],
})

useHead({ title: 'Attribution – Cary' })

const {
  dashboardData,
  detailData,
  loading,
  detailLoading,
  error,
  detailError,
  fetchDashboard,
  fetchDetail,
  clearDetail,
} = useAdminDispatch()

const detailOpen = ref(false)
const selectedId = ref<string | null>(null)
const currentPage = ref(1)

const filters = reactive({
  type: 'all',
  status: 'all',
  dispatch_mode: 'all',
  date_from: '',
  date_to: '',
  search: '',
})

const typeOptions = [
  { label: 'Tous les types', value: 'all' },
  { label: 'Soins infirmiers', value: 'nursing' },
  { label: 'Prélèvement', value: 'blood_test' },
]

const statusOptions = [
  { label: 'Tous les statuts', value: 'all' },
  { label: 'En attente', value: 'pending' },
  { label: 'Confirmé', value: 'confirmed' },
  { label: 'Planifié', value: 'planned' },
  { label: 'En cours', value: 'inProgress' },
  { label: 'Terminé', value: 'completed' },
  { label: 'Annulé', value: 'canceled' },
]

const dispatchModeOptions = [
  { label: 'Tous les modes d’envoi', value: 'all' },
  { label: 'Zone géographique', value: 'zone' },
  { label: 'Invitation SMS', value: 'external_invite' },
  { label: 'Assignation directe', value: 'direct_assign' },
  { label: 'Manuel (admin)', value: 'manual' },
  { label: 'Réseau labo choisi', value: 'patient_brand_choice' },
]

const tableRows = computed(() => dashboardData.value?.rows ?? [])
const pagination = computed(
  () => dashboardData.value?.pagination ?? { page: 1, limit: 25, total: 0, total_pages: 0 },
)

const kpiCards = computed(() => {
  const kpis = dashboardData.value?.kpis
  return [
    { key: 'pending', label: 'En attente d’attribution', value: kpis?.pending_dispatch ?? 0 },
    { key: 'redispatch', label: 'Relances sur 24 h', value: kpis?.redispatch_24h ?? 0 },
    { key: 'invites', label: 'Invitations SMS sur 7 jours', value: kpis?.external_invites_7d ?? 0 },
    {
      key: 'median',
      label: 'Délai médian d’acceptation',
      value: kpis?.median_accept_minutes != null ? `${kpis.median_accept_minutes} min` : '—',
    },
  ]
})

const detailTitle = computed(() => {
  if (!detailData.value) return 'Historique d’attribution'
  const name = detailData.value.identity.patient?.display_name
  return name ? `Historique · ${name}` : 'Historique d’attribution'
})

function buildFetchFilters(): AdminDispatchFilters {
  const out: AdminDispatchFilters = { page: currentPage.value, limit: 25 }
  if (filters.type && filters.type !== 'all') out.type = filters.type
  if (filters.status && filters.status !== 'all') out.status = filters.status
  if (filters.dispatch_mode && filters.dispatch_mode !== 'all') {
    out.dispatch_mode = filters.dispatch_mode
  }
  if (filters.date_from) out.date_from = filters.date_from
  if (filters.date_to) out.date_to = filters.date_to
  if (filters.search?.trim()) out.search = filters.search.trim()
  return out
}

async function reload() {
  await fetchDashboard(buildFetchFilters())
}

function clearFilters() {
  filters.type = 'all'
  filters.status = 'all'
  filters.dispatch_mode = 'all'
  filters.date_from = ''
  filters.date_to = ''
  filters.search = ''
  currentPage.value = 1
  reload()
}

function goPage(p: number) {
  currentPage.value = p
  reload()
}

async function openDetail(id: string) {
  selectedId.value = id
  detailOpen.value = true
  await fetchDetail(id)
}

function onDetailOpenChange(open: boolean) {
  if (!open) {
    selectedId.value = null
    clearDetail()
  }
}

function formatDateShort(date: string | null): string {
  if (!date) return '—'
  return new Date(date).toLocaleString('fr-FR', {
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  })
}

function typeLabel(type: string): string {
  if (type === 'blood_test') return 'Prélèvement'
  if (type === 'nursing') return 'Soins infirmiers'
  return type
}

function roleLabel(role: string | null | undefined): string {
  const map: Record<string, string> = {
    pro: 'Professionnel',
    nurse: 'Infirmier',
    lab: 'Laboratoire',
    subaccount: 'Sous-compte labo',
    preleveur: 'Préleveur',
    patient: 'Patient',
    super_admin: 'Administrateur',
  }
  return role ? (map[role] ?? role) : '—'
}

function dispatchModeLabel(mode: string | null | undefined): string {
  if (!mode) return 'Non renseigné'
  const map: Record<string, string> = {
    zone: 'Zone géographique',
    external_invite: 'Invitation SMS',
    direct_assign: 'Assignation directe',
    manual: 'Manuel (admin)',
    patient_brand_choice: 'Réseau labo choisi',
  }
  return map[mode] ?? mode
}

function statusLabel(status: string): string {
  const map: Record<string, string> = {
    pending: 'En attente',
    confirmed: 'Confirmé',
    planned: 'Planifié',
    inProgress: 'En cours',
    completed: 'Terminé',
    canceled: 'Annulé',
    expired: 'Expiré',
    refused: 'Refusé',
  }
  return map[status] ?? status
}

/** Pastille seulement pour ce qui demande l'attention (règle commune). */
function statusAttention(status: string): { label: string; color: 'warning' | 'info' | 'neutral' } | null {
  const map: Record<string, { label: string; color: 'warning' | 'info' | 'neutral' }> = {
    pending: { label: 'En attente', color: 'warning' },
    inProgress: { label: 'En cours', color: 'info' },
    canceled: { label: 'Annulé', color: 'neutral' },
    expired: { label: 'Expiré', color: 'neutral' },
    refused: { label: 'Refusé', color: 'neutral' },
  }
  return map[status] ?? null
}

/** « Jeu. 10 déc. · 19:00–20:00 » (jour lu tel quel, heure France). */
function whenLabel(row: AdminDispatchListRow): string {
  const raw = row.scheduled_at ? String(row.scheduled_at) : ''
  const m = raw.match(/^(\d{4})-(\d{2})-(\d{2})/)
  if (!m) return 'Date à définir'
  const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]))
  const day = d.toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' })
  const dayCap = day.charAt(0).toUpperCase() + day.slice(1)
  const slot = formatSlotShortFr((row as { creneau?: unknown }).creneau, row.scheduled_at ?? null)
  return slot ? `${dayCap} · ${slot}` : dayCap
}

function assignedSummary(row: AdminDispatchListRow): string {
  if (row.assigned_nurse_display_name) return `Infirmier · ${row.assigned_nurse_display_name}`
  if (row.assigned_to_display_name) return `Préleveur · ${row.assigned_to_display_name}`
  if (row.assigned_lab_display_name) return `Laboratoire · ${row.assigned_lab_display_name}`
  if (row.assigned_pro_display_name) return `Professionnel · ${row.assigned_pro_display_name}`
  return 'Personne encore assignée'
}

let debounceTimer: ReturnType<typeof setTimeout> | null = null
watch(
  () => [
    filters.type,
    filters.status,
    filters.dispatch_mode,
    filters.date_from,
    filters.date_to,
    filters.search,
  ],
  () => {
    currentPage.value = 1
    if (debounceTimer) clearTimeout(debounceTimer)
    debounceTimer = setTimeout(() => reload(), 300)
  },
)

onMounted(() => reload())
onBeforeUnmount(() => { if (debounceTimer) clearTimeout(debounceTimer) })
</script>
