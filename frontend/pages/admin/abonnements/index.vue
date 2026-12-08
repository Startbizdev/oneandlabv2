<template>
  <AppPageShell max-width="7xl" class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Abonnements"
        description="Les formules des infirmiers et des laboratoires : essais, actifs, retards et annulations."
      >
        <template #actions>
          <UButton color="neutral" variant="outline" icon="i-lucide-refresh-cw" :loading="loading" label="Actualiser" :ui="{ label: 'max-sm:sr-only' }" @click="loadSubscriptions" />
        </template>
      </AppPageHeader>
    </template>

    <!-- Chiffres clés cliquables : « À traiter » filtre directement ce qui demande une action. -->
    <StatTiles v-model="tileFilter" selectable neutral-key="total" label="Filtrer par statut" :items="kpiCards" :loading="loading || loadError" />

    <!-- Répartition : une ligne de texte suffit. -->
    <p v-if="!loading && !loadError && stats.total > 0" class="text-[13px] tabular-nums text-ink-soft">
      {{ stats.nurses }} infirmier{{ stats.nurses > 1 ? 's' : '' }} · {{ stats.labs }} laboratoire{{ stats.labs > 1 ? 's' : '' }}<template v-if="planBreakdown.length"> · {{ planBreakdown.map(p => `${p.label} ${p.count}`).join(' · ') }}</template>
    </p>

    <ListFilterBar
      v-model="listFilters"
      v-model:search="searchQuery"
      :fields="filterFields"
      search-label="Rechercher un abonnement"
      search-placeholder="Email ou offre"
      :result-count="filteredSubscriptions.length"
    />

    <ListSkeleton v-if="loading" label="Chargement des abonnements" />

    <ListLoadError v-else-if="loadError" title="Abonnements indisponibles" description="Impossible de charger les abonnements." @retry="loadSubscriptions" />

    <UEmpty
      v-else-if="filteredSubscriptions.length === 0"
      icon="i-lucide-credit-card"
      title="Aucun abonnement"
      :description="subscriptions.length ? 'Aucun abonnement ne correspond à ces critères.' : 'Aucun infirmier ni laboratoire n’a encore souscrit.'"
      :actions="subscriptions.length ? [{ label: 'Réinitialiser les filtres', color: 'neutral', variant: 'outline', onClick: resetFilters }] : undefined"
    />

    <template v-else>
      <p class="text-[13px] tabular-nums text-ink-soft">
        {{ filteredSubscriptions.length }} abonnement{{ filteredSubscriptions.length > 1 ? 's' : '' }}
      </p>
      <ul class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
        <li v-for="sub in filteredSubscriptions" :key="sub.id">
          <article class="flex items-center gap-3 px-4 py-3">
          <div class="min-w-0 flex-1">
            <h2 class="truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ sub.email || 'Email inconnu' }}</h2>
            <p class="truncate text-[13px] text-ink-soft">{{ roleLabel(sub.role) }} · {{ planLabel(sub.plan_slug) }} · {{ billingSourceLabel(sub.billing_source) }}</p>
            <p class="truncate text-[13px] tabular-nums text-ink-faint">{{ periodLine(sub) }}</p>
          </div>
          <div class="flex shrink-0 flex-col items-end gap-1">
            <UBadge v-if="statusAttention(sub.effective_status ?? sub.status)" :color="statusAttention(sub.effective_status ?? sub.status)!.color" variant="subtle" :label="statusAttention(sub.effective_status ?? sub.status)!.label" />
            <UBadge v-if="sub.needs_resync" color="warning" variant="subtle" label="À synchroniser" />
          </div>
          </article>
        </li>
      </ul>
    </template>
  </AppPageShell>
</template>

<script setup lang="ts">
import type { ListFilterField } from '~/utils/list-filters'
definePageMeta({ layout: 'dashboard', middleware: ['auth', 'role'], role: ['super_admin'] })

useHead({ title: 'Abonnements – Cary' })

type SubscriptionRow = {
  id: string
  user_id: string
  email: string
  role: string
  plan_slug: string | null
  status: string
  effective_status?: string
  is_trialing?: boolean
  needs_resync?: boolean
  billing_source?: string
  trial_ends_at: string | null
  current_period_end: string | null
  updated_at: string | null
}

const loading = ref(true)
const loadError = ref(false)
const subscriptions = ref<SubscriptionRow[]>([])
const roleFilter = ref('all')
const statusFilter = ref('all')
const searchQuery = ref('')

const roleOptions = [
  { label: 'Tous les profils', value: 'all' },
  { label: 'Infirmier', value: 'nurse' },
  { label: 'Laboratoire', value: 'lab' },
]

const statusOptions = [
  { label: 'Tous les statuts', value: 'all' },
  { label: 'Actif', value: 'active' },
  { label: 'Essai gratuit', value: 'trialing' },
  { label: 'Paiement en retard', value: 'past_due' },
  { label: 'Annulé', value: 'canceled' },
  { label: 'Incomplet', value: 'incomplete' },
  { label: 'À traiter', value: 'attention' },
  { label: 'Impayé', value: 'unpaid' },
  { label: 'En pause', value: 'paused' },
  { label: 'Souscription expirée', value: 'incomplete_expired' },
]

const PLAN_LABELS: Record<string, string> = {
  nurse_pro: 'Infirmier Pro',
  lab_starter: 'Labo Starter',
  lab_pro: 'Labo Pro',
}

function roleLabel(role: string) {
  const labels: Record<string, string> = { nurse: 'Infirmier', lab: 'Laboratoire' }
  return labels[role] || role
}

function planLabel(plan: string | null) {
  if (!plan) return 'Offre non renseignée'
  return PLAN_LABELS[plan] || plan
}

function statusLabel(status: string) {
  const labels: Record<string, string> = {
    active: 'Actif',
    trialing: 'Essai gratuit',
    canceled: 'Annulé',
    past_due: 'Paiement en retard',
    incomplete: 'Incomplet',
    unpaid: 'Impayé',
    paused: 'En pause',
    incomplete_expired: 'Souscription expirée',
  }
  return labels[status] || status
}

/** Pastille seulement pour ce qui demande l'attention : un abonnement actif reste silencieux. */
function statusAttention(status: string): { label: string; color: 'warning' | 'info' | 'neutral' } | null {
  if (status === 'active') return null
  if (status === 'trialing') return { label: 'Essai gratuit', color: 'info' }
  if (status === 'canceled' || status === 'paused' || status === 'incomplete_expired') return { label: statusLabel(status), color: 'neutral' }
  return { label: statusLabel(status), color: 'warning' }
}

/** « Essai jusqu’au 12 janv. 2027 · mis à jour le 8 déc. 2026 » */
function periodLine(sub: SubscriptionRow): string {
  const parts: string[] = []
  if (sub.is_trialing && sub.trial_ends_at) parts.push(`Essai jusqu’au ${formatDate(sub.trial_ends_at)}`)
  else if (sub.current_period_end) parts.push(`Fin de période ${formatDate(sub.current_period_end)}`)
  else if (sub.trial_ends_at) parts.push(`Essai terminé le ${formatDate(sub.trial_ends_at)}`)
  if (sub.updated_at) parts.push(`mis à jour le ${formatDate(sub.updated_at)}`)
  return parts.join(' · ') || '—'
}

function billingSourceLabel(source?: string) {
  const labels: Record<string, string> = {
    stripe: 'Carte bancaire (web)',
    apple: 'Apple App Store',
    google: 'Google Play',
  }
  return labels[source ?? ''] || source || '—'
}

function formatTrialEnd(sub: SubscriptionRow) {
  if (sub.is_trialing && sub.trial_ends_at) {
    return formatDate(sub.trial_ends_at)
  }
  if (sub.trial_ends_at) {
    return `Terminé le ${formatDate(sub.trial_ends_at)}`
  }
  return '—'
}

function effectiveStatus(row: SubscriptionRow) {
  return row.effective_status ?? row.status
}

function needsAttention(row: SubscriptionRow) {
  return row.needs_resync || ['past_due', 'unpaid', 'incomplete'].includes(effectiveStatus(row))
}

function formatDate(value: string | null) {
  if (!value) return '—'
  return new Date(value).toLocaleDateString('fr-FR', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  })
}

const stats = computed(() => {
  const rows = subscriptions.value
  return {
    total: rows.length,
    active: rows.filter((r) => effectiveStatus(r) === 'active').length,
    trialing: rows.filter((r) => effectiveStatus(r) === 'trialing').length,
    pastDue: rows.filter((r) => effectiveStatus(r) === 'past_due' || effectiveStatus(r) === 'unpaid').length,
    canceled: rows.filter((r) => effectiveStatus(r) === 'canceled').length,
    needsResync: rows.filter((r) => r.needs_resync).length,
    attention: rows.filter(needsAttention).length,
    nurses: rows.filter((r) => r.role === 'nurse').length,
    labs: rows.filter((r) => r.role === 'lab').length,
  }
})

const kpiCards = computed(() => [
  { key: 'total', label: 'Total', value: stats.value.total },
  { key: 'active', label: 'Actifs', value: stats.value.active },
  { key: 'trialing', label: 'En essai', value: stats.value.trialing },
  { key: 'attention', label: 'À traiter', value: stats.value.attention },
])

/** Tuile choisie ↔ filtre de statut (« Total » = tous). */
const tileFilter = computed({
  get: () => (statusFilter.value === 'all' ? 'total' : statusFilter.value),
  set: (key: string | undefined) => { statusFilter.value = !key || key === 'total' ? 'all' : key },
})

const planBreakdown = computed(() => {
  const counts = new Map<string, number>()
  for (const row of subscriptions.value) {
    const slug = row.plan_slug || 'inconnu'
    counts.set(slug, (counts.get(slug) || 0) + 1)
  }
  return [...counts.entries()]
    .map(([slug, count]) => ({
      slug,
      count,
      label: PLAN_LABELS[slug] || slug,
    }))
    .sort((a, b) => b.count - a.count)
})

const filteredSubscriptions = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  return subscriptions.value.filter((row) => {
    if (roleFilter.value !== 'all' && row.role !== roleFilter.value) return false
    if (statusFilter.value === 'attention' && !needsAttention(row)) return false
    if (!['all', 'attention'].includes(statusFilter.value) && effectiveStatus(row) !== statusFilter.value) return false
    if (!q) return true
    const haystack = [
      row.email,
      row.plan_slug,
      planLabel(row.plan_slug),
      statusLabel(effectiveStatus(row)),
      roleLabel(row.role),
    ]
      .filter(Boolean)
      .join(' ')
      .toLowerCase()
    return haystack.includes(q)
  })
})

function resetFilters() {
  roleFilter.value = 'all'
  statusFilter.value = 'all'
  searchQuery.value = ''
}

async function loadSubscriptions() {
  if (loading.value && subscriptions.value.length) return
  loading.value = true
  loadError.value = false
  try {
    const res = await apiFetch('/admin/subscriptions', { method: 'GET' })
    if (!res?.success || !Array.isArray(res.data)) throw new Error('Chargement impossible')
    subscriptions.value = res.data as SubscriptionRow[]
  } catch {
    loadError.value = true
  } finally {
    loading.value = false
  }
}

onMounted(loadSubscriptions)

/** Barre de filtres commune. */
const listFilters = reactive({ role: roleFilter, status: statusFilter })
const filterFields: ListFilterField[] = [
  { key: 'role', label: 'Profil de l’abonné', options: roleOptions },
  { key: 'status', label: 'Statut de l’abonnement', options: statusOptions },
]
</script>
