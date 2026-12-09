<template>
  <UCard class="min-h-0 overflow-hidden" :ui="embedded ? EMBEDDED_CARD_UI : undefined">
    <template v-if="!embedded" #header>
      <div class="flex items-start justify-between gap-3">
        <div class="flex min-w-0 items-center gap-2">
          <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-2xl bg-primary-50 text-primary-600 ring-1 ring-primary-100 dark:bg-primary-950/40 dark:text-primary-300 dark:ring-primary-900/50">
            <UIcon name="i-lucide-pill" class="h-4 w-4" />
          </span>
          <div class="min-w-0">
            <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">
              Commandes pharmacie
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400">
              Commandes de ce dossier auxquelles vous avez participé, les plus récentes d'abord.
            </p>
          </div>
        </div>
        <UBadge v-if="pagination.total > 0" color="primary" variant="subtle" class="w-fit shrink-0">
          {{ pagination.total }}
        </UBadge>
      </div>
    </template>

    <div v-if="loading" class="flex items-center justify-center py-10">
      <UIcon name="i-lucide-loader-2" class="h-5 w-5 animate-spin text-primary-500" />
    </div>

    <UEmpty
      v-else-if="loadError"
      icon="i-lucide-cloud-off"
      title="Commandes indisponibles"
      :description="loadError"
      variant="naked"
      class="py-8"
      :actions="[{ label: 'Réessayer', color: 'neutral', variant: 'outline', onClick: () => loadOrders(pagination.page) }]"
    />

    <UEmpty
      v-else-if="!orders.length"
      icon="i-lucide-pill"
      title="Aucune commande pharmacie"
      description="Les commandes de ce patient apparaîtront ici."
      variant="naked"
      class="py-8"
    />

    <div v-else class="space-y-4">
      <ul class="divide-y divide-gray-100 overflow-hidden rounded-2xl border border-default bg-white dark:divide-gray-800 dark:bg-gray-900/50">
        <li v-for="order in orders" :key="order.id">
          <component
            :is="orderPath(order) ? NuxtLink : 'div'"
            :to="orderPath(order) ?? undefined"
            class="flex items-center justify-between gap-3 p-3.5 sm:p-4"
            :class="orderPath(order) ? 'transition-colors hover:bg-gray-50/80 dark:hover:bg-gray-800/35' : ''"
          >
            <div class="min-w-0 space-y-1">
              <div class="flex flex-wrap items-center gap-2">
                <UBadge :color="statusColor(order.status)" variant="subtle" size="sm">
                  {{ statusLabel(order.status) }}
                </UBadge>
                <span class="text-xs text-muted">{{ fulfillmentLabel(order.fulfillment_mode) }}</span>
              </div>
              <p class="text-sm font-semibold text-gray-950 dark:text-white">
                {{ formatDate(order.created_at) }}
              </p>
              <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                {{ order.pharmacy_display_name || 'Pharmacie' }}
              </p>
            </div>
            <UIcon v-if="orderPath(order)" name="i-lucide-chevron-right" class="h-5 w-5 shrink-0 text-muted" />
          </component>
        </li>
      </ul>

      <div
        v-if="totalPages > 1"
        class="flex flex-col gap-3 border-t border-gray-100 pt-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between sm:pt-3"
      >
        <p class="text-center text-xs text-gray-500 dark:text-gray-400 sm:text-left">
          Page {{ pagination.page }} sur {{ totalPages }}
        </p>
        <div class="flex w-full items-stretch justify-center gap-2 sm:w-auto sm:items-center sm:justify-end">
          <UButton
            color="neutral"
            variant="outline"
            size="sm"
            class="min-h-10 flex-1 sm:min-h-0 sm:flex-initial"
            icon="i-lucide-chevron-left"
            :disabled="pagination.page <= 1 || loading"
            @click="loadOrders(pagination.page - 1)"
          >
            Précédent
          </UButton>
          <UButton
            color="neutral"
            variant="outline"
            size="sm"
            class="min-h-10 flex-1 sm:min-h-0 sm:flex-initial"
            trailing-icon="i-lucide-chevron-right"
            :disabled="pagination.page >= totalPages || loading"
            @click="loadOrders(pagination.page + 1)"
          >
            Suivant
          </UButton>
        </div>
      </div>
    </div>
  </UCard>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, resolveComponent, watch } from 'vue';
import type { PharmacyOrder, PharmacyOrderStatus } from '@oneandlab/shared-types';
import { PHARMACY_FULFILLMENT_LABELS, PHARMACY_ORDER_STATUS_LABELS } from '@oneandlab/shared-constants';
import { parseAppointmentDateFrance } from '@oneandlab/shared-utils';
import { apiFetch } from '~/utils/api';
import { EMBEDDED_CARD_UI } from '~/utils/embedded-card';

const props = withDefaults(defineProps<{
  patientId?: string | null;
  relativeId?: string | null;
  limit?: number;
  /** Dans un onglet de fiche : sans cadre ni titre. */
  embedded?: boolean;
}>(), {
  patientId: null,
  relativeId: null,
  limit: 5,
  embedded: false,
});

const NuxtLink = resolveComponent('NuxtLink');
const { user } = useAuth();
const loading = ref(false);
const loadError = ref<string | null>(null);
const orders = ref<PharmacyOrder[]>([]);
const pagination = reactive({ page: 1, limit: props.limit, total: 0, pages: 1 });
const totalPages = computed(() => Math.max(1, pagination.pages || 1));

async function loadOrders(page = 1) {
  if (!props.patientId) return;
  loading.value = true;
  loadError.value = null;
  try {
    const query = new URLSearchParams({
      scope: 'patient_file',
      patient_id: String(props.patientId),
      page: String(page),
      limit: String(pagination.limit),
    });
    if (props.relativeId) query.set('relative_id', String(props.relativeId));
    const response = await apiFetch(`/pharmacy-orders?${query.toString()}`, { method: 'GET' });
    if (!response.success) throw new Error(response.error || 'Impossible de charger les commandes');
    orders.value = Array.isArray(response.data) ? response.data : [];
    Object.assign(pagination, {
      page: response.pagination?.page ?? page,
      total: response.pagination?.total ?? orders.value.length,
      pages: response.pagination?.pages ?? 1,
    });
  } catch (error: any) {
    orders.value = [];
    loadError.value = error?.message || 'Impossible de charger les commandes.';
  } finally {
    loading.value = false;
  }
}

/** Détail selon le rôle : la pharmacie ouvre ses commandes reçues, le demandeur ses commandes envoyées. */
function orderPath(order: PharmacyOrder): string | null {
  const role = user.value?.role;
  const me = user.value?.id;
  if (role === 'super_admin') return `/admin/commandes-pharmacie/${order.id}`;
  if (role === 'pro') {
    return order.pharmacy_id === me ? `/pro/commandes-recues/${order.id}` : `/pro/commandes-pharmacie/${order.id}`;
  }
  if (role === 'nurse') return `/nurse/commandes-pharmacie/${order.id}`;
  return null;
}

function statusLabel(status: PharmacyOrderStatus): string {
  return PHARMACY_ORDER_STATUS_LABELS[status] ?? status;
}

function fulfillmentLabel(mode: string): string {
  return PHARMACY_FULFILLMENT_LABELS[mode as keyof typeof PHARMACY_FULFILLMENT_LABELS] ?? mode;
}

function statusColor(status: PharmacyOrderStatus): 'warning' | 'success' | 'info' | 'error' | 'neutral' {
  const map: Record<PharmacyOrderStatus, 'warning' | 'success' | 'info' | 'error' | 'neutral'> = {
    en_attente: 'warning',
    acceptee: 'success',
    en_cours: 'info',
    terminee: 'success',
    refusee: 'error',
    complement_demande: 'warning',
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
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

onMounted(() => void loadOrders(1));
watch(() => [props.patientId, props.relativeId], () => void loadOrders(1));
</script>
