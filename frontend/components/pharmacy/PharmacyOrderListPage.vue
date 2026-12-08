<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
      <AppPageHeader :edge-bleed="false" :title="title" :description="description">
        <template #actions>
          <slot name="headerActions" />
          <UButton
            v-if="showNewButton"
            color="primary"
            icon="i-lucide-plus"
            :to="`${roleBase}/new`"
          >
            Nouvelle commande
          </UButton>
        </template>
      </AppPageHeader>
    </template>

    <!-- Chiffres clés : seulement quand ils apportent autre chose que les compteurs des onglets (labo reçu, admin). -->
    <StatTiles v-if="statsCards.length" :items="statsCards" :loading="statsLoading" />

    <!-- Barre de filtres commune : onglets (vue principale) puis recherche. -->
    <ListFilterBar
      v-model:search="searchQuery"
      search-label="Rechercher une commande"
      :search-placeholder="scope === 'patient' ? 'Pharmacie, proche' : 'Patient, pharmacie'"
    >
      <template #leading>
        <SegmentedTabs
          :model-value="segment"
          label="Commandes"
          fill
          :options="segmentTabs"
          @update:model-value="selectSegment"
        />
      </template>
    </ListFilterBar>

    <ListSkeleton v-if="loading" label="Chargement des commandes" />
    <UEmpty
      v-else-if="filteredOrders.length === 0"
      icon="i-lucide-pill"
      :title="segmentEmptyTitle"
      :description="segmentEmptyDescription"
    />
    <!-- Une ligne par commande : patient, pharmacie et mode ; état et date à droite. -->
    <ul v-else class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
      <li v-for="order in filteredOrders" :key="order.id">
        <NuxtLink
          :to="`${roleBase}/${order.id}`"
          class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-mist/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink"
        >
          <div class="min-w-0 flex-1">
            <p class="truncate font-display text-[15px] font-bold text-ink dark:text-white">
              {{ rowTitle(order) }}
            </p>
            <p class="truncate text-[13px] text-ink-soft">
              {{ rowMeta(order) }}
            </p>
            <p class="truncate text-[13px] text-ink-soft">
              {{ formatDate(order.created_at) }}<template v-if="order.desired_fulfillment_date"> · souhaitée le {{ formatDesiredDate(order.desired_fulfillment_date) }}</template>
            </p>
          </div>
          <UBadge v-if="statusNeedsAttention(order.status)" :color="statusColor(order.status)" variant="subtle" size="sm" class="shrink-0">
            {{ statusLabel(order.status) }}
          </UBadge>
          <UIcon name="i-lucide-chevron-right" class="size-4 shrink-0 text-ink-faint" aria-hidden="true" />
        </NuxtLink>
      </li>
    </ul>
  </AppPageShell>
</template>

<script setup lang="ts">
import type { PharmacyOrder, PharmacyOrderStatus } from '@oneandlab/shared-types';
import { PHARMACY_FULFILLMENT_LABELS, PHARMACY_ORDER_STATUS_LABELS } from '@oneandlab/shared-constants';
import {
  filterPharmacyOrdersBySegment,
  type PharmacyOrderListSegment,
} from '@oneandlab/shared-utils';
import { parseAppointmentDateFrance } from '@oneandlab/shared-utils';

const props = withDefaults(
  defineProps<{
    roleBase: string;
    scope: 'sent' | 'received' | 'patient' | 'all';
    title: string;
    description?: string;
    showNewButton?: boolean;
    statsVariant?: 'auto' | 'sent' | 'received' | 'admin' | 'none';
    emptyTitle?: string;
    emptyDescription?: string;
  }>(),
  {
    showNewButton: false,
    statsVariant: 'auto',
    emptyTitle: 'Aucune commande',
    emptyDescription: 'Vos commandes apparaîtront ici.',
  },
);

const toast = useAppToast();
const { fetchOrders, fetchSentStats, fetchReceivedStats, fetchAdminStats } = usePharmacyModule();

const loading = ref(true);
const orders = ref<PharmacyOrder[]>([]);
const searchQuery = ref('');
const segment = ref<PharmacyOrderListSegment>('active');
const segmentCounts = ref({ active: 0, history: 0 });
const statsCards = ref<{ key: string; label: string; value: number | string }[]>([]);

const segmentTabs = computed(() => [
  { value: 'active' as const, label: 'En cours', count: segmentCounts.value.active },
  { value: 'history' as const, label: 'Historique', count: segmentCounts.value.history },
]);

function selectSegment(value: PharmacyOrderListSegment): void {
  segment.value = value;
  void load();
}

const segmentEmptyTitle = computed(() =>
  segment.value === 'active' ? 'Aucune commande en cours' : 'Aucune commande dans l’historique',
);

const segmentEmptyDescription = computed(() =>
  segment.value === 'active'
    ? props.emptyDescription
    : 'Les commandes terminées, refusées ou annulées apparaîtront ici.',
);

const filteredOrders = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  const scoped = filterPharmacyOrdersBySegment(orders.value, segment.value);
  if (!q) return scoped;
  return scoped.filter((o) =>
    [
      o.id,
      o.status,
      o.patient_display_name,
      o.relative_display_name,
      o.pharmacy_display_name,
      statusLabel(o.status),
      fulfillmentLabel(o.fulfillment_mode),
    ].join(' ').toLowerCase().includes(q),
  );
});

function statusLabel(status: PharmacyOrderStatus): string {
  return PHARMACY_ORDER_STATUS_LABELS[status] ?? status;
}

function fulfillmentLabel(mode: string): string {
  return PHARMACY_FULFILLMENT_LABELS[mode as keyof typeof PHARMACY_FULFILLMENT_LABELS] ?? mode;
}

/** Patient : la pharmacie en titre (son propre nom n'apprend rien) ; équipes : le patient en titre. */
function rowTitle(order: PharmacyOrder): string {
  if (props.scope === 'patient') return order.pharmacy_display_name || 'Pharmacie';
  return order.relative_display_name || order.patient_display_name || 'Patient';
}

function rowMeta(order: PharmacyOrder): string {
  if (props.scope === 'patient') {
    return [order.relative_display_name ? `Pour ${order.relative_display_name}` : '', fulfillmentLabel(order.fulfillment_mode), orderedByLabel(order)].filter(Boolean).join(' · ');
  }
  return [order.pharmacy_display_name || 'Pharmacie', fulfillmentLabel(order.fulfillment_mode)].filter(Boolean).join(' · ');
}

function orderedByLabel(order: PharmacyOrder): string | null {
  if (props.scope !== 'patient') return null;
  const name = order.requester_display_name?.trim();
  if (!name || order.requester_id === order.patient_id) return null;
  if (order.requester_role === 'nurse') return `Commandé par votre infirmier · ${name}`;
  if (order.requester_role === 'pro') return `Commandé par votre professionnel · ${name}`;
  return `Commandé par ${name}`;
}

/** Pastille seulement pour ce qui demande l'attention : acceptée et terminée restent silencieuses (règle commune). */
function statusNeedsAttention(status: PharmacyOrderStatus): boolean {
  return status !== 'acceptee' && status !== 'terminee';
}

function statusColor(status: PharmacyOrderStatus): 'warning' | 'info' | 'neutral' {
  const map: Partial<Record<PharmacyOrderStatus, 'warning' | 'info' | 'neutral'>> = {
    en_attente: 'warning',
    complement_demande: 'warning',
    en_cours: 'info',
    refusee: 'neutral',
    annulee: 'neutral',
  };
  return map[status] ?? 'neutral';
}

function formatDate(value: string): string {
  const parsed = parseAppointmentDateFrance(value);
  if (Number.isNaN(parsed.getTime())) return '—';
  return parsed.toLocaleString('fr-FR', {
    timeZone: 'Europe/Paris',
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function formatDesiredDate(value: string): string {
  return new Date(`${value}T12:00:00`).toLocaleDateString('fr-FR', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  });
}

function resolvedStatsVariant(): 'sent' | 'received' | 'admin' | 'none' {
  if (props.statsVariant === 'none') return 'none';
  if (props.statsVariant !== 'auto') return props.statsVariant;
  if (props.scope === 'all') return 'admin';
  if (props.scope === 'received') return 'received';
  return 'none';
}

/** Dernier chargement lancé : une réponse plus ancienne (frappe rapide) est ignorée. */
let ordersRequest = 0;

async function load() {
  const request = ++ordersRequest;
  loading.value = true;
  try {
    const loaded = await fetchOrders(props.scope, segment.value, searchQuery.value);
    if (request !== ordersRequest) return;
    orders.value = loaded.orders;
    segmentCounts.value = loaded.counts;
  } catch (e: unknown) {
    if (request !== ordersRequest) return;
    toast.add({
      title: 'Erreur',
      description: e instanceof Error ? e.message : 'Chargement impossible',
      color: 'error',
    });
  } finally {
    if (request === ordersRequest) loading.value = false;
  }
}

/** Chiffres clés chargés une fois à l'ouverture, en parallèle de la liste (pas à chaque recherche). */
const statsLoading = ref(true);
async function loadStats() {
  const variant = resolvedStatsVariant();
  try {
    if (variant === 'sent') {
      const s = await fetchSentStats();
      statsCards.value = [
        { key: 'sent', label: 'Envoyées', value: s.sent },
        { key: 'done', label: 'Terminées', value: s.completed },
      ];
    } else if (variant === 'received') {
      const s = await fetchReceivedStats();
      statsCards.value = [
        { key: 'recv', label: 'Reçues', value: s.received },
        { key: 'acc', label: 'Acceptées', value: s.accepted },
        { key: 'rate', label: 'Taux d’acceptation', value: `${s.acceptance_rate} %` },
      ];
    } else if (variant === 'admin') {
      const s = await fetchAdminStats();
      const byStatus = s.by_status ?? {};
      statsCards.value = [
        { key: 'total', label: 'Total (30 j.)', value: s.total },
        { key: 'pending', label: 'En attente', value: byStatus.en_attente ?? 0 },
        { key: 'active', label: 'En cours', value: (byStatus.acceptee ?? 0) + (byStatus.en_cours ?? 0) },
        { key: 'done', label: 'Terminées', value: byStatus.terminee ?? 0 },
      ];
    } else {
      statsCards.value = [];
    }
  } catch {
    statsCards.value = [];
  } finally {
    statsLoading.value = false;
  }
}

onMounted(() => {
  void load();
  void loadStats();
});

let searchTimer: ReturnType<typeof setTimeout> | undefined;
watch(searchQuery, () => {
  if (searchTimer) clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    void load();
  }, 300);
});
</script>
