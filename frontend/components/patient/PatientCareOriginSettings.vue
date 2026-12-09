<template>
  <UCard v-if="items.length" class="overflow-hidden min-w-0">
    <template #header>
      <CardHeader title="Mes donneurs de soins" description="Les professionnels qui vous suivent." />
    </template>
    <ul class="-my-2 divide-y divide-line">
      <li v-for="item in items" :key="item.id" class="flex items-center gap-3 py-3">
        <span
          class="flex size-10 shrink-0 items-center justify-center rounded-full bg-mist font-display text-[13px] font-bold text-ink-soft"
          aria-hidden="true"
        >{{ initials(item.display_name) }}</span>
        <div class="min-w-0 flex-1">
          <p class="truncate text-[15px] font-semibold text-ink" :class="{ 'text-ink-faint': item.hidden_by_patient }">{{ item.display_name }}</p>
          <p class="truncate text-[13px] text-ink-soft">{{ roleLabel(item) }}</p>
        </div>
        <UButton
          v-if="bookingHref(item)"
          :to="bookingHref(item)!"
          size="sm"
          color="neutral"
          variant="outline"
          icon="i-lucide-calendar-plus"
          :aria-label="`Prendre rendez-vous avec ${item.display_name}`"
          class="shrink-0"
        />
        <USwitch
          :model-value="!item.hidden_by_patient"
          :aria-label="`${item.display_name} reçoit mes demandes`"
          class="shrink-0"
          @update:model-value="(visible) => updateVisibility(item, visible)"
        />
      </li>
    </ul>
    <template #footer>
      <p class="text-[13px] leading-relaxed text-ink-soft">
        Un professionnel désactivé ne reçoit plus vos demandes ni vos résultats. Le bouton calendrier réserve uniquement avec lui.
      </p>
    </template>
  </UCard>
</template>

<script setup lang="ts">
import { ROLE_LABELS } from '@oneandlab/shared-constants';
import { directedProviderTypeForRole } from '@oneandlab/shared-utils';
import { apiFetch } from '~/utils/api';

type CareOrigin = {
  id: string;
  professional_id: string;
  display_name: string;
  role?: string | null;
  emploi?: string | null;
  hidden_by_patient: boolean;
};

function bookingHref(item: CareOrigin): string | null {
  if (item.hidden_by_patient) return null;
  const providerType = directedProviderTypeForRole(item.role);
  if (!providerType || !item.professional_id) return null;
  const params = new URLSearchParams({
    provider_id: item.professional_id,
    provider_type: providerType,
  });
  return `/rendez-vous/nouveau?${params.toString()}`;
}

/** Même règle que l'app mobile : métier saisi, sinon libellé du rôle. */
function roleLabel(item: CareOrigin): string {
  return item.emploi?.trim() || (item.role && item.role !== 'pro' ? ROLE_LABELS[item.role] : null) || 'Professionnel de santé';
}

function initials(name: string): string {
  return name.split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]?.toUpperCase() ?? '').join('');
}

const items = ref<CareOrigin[]>([]);
const toast = useAppToast();

async function load() {
  const response = await apiFetch('/patient/professional-access', { method: 'GET' }) as {
    success?: boolean;
    data?: CareOrigin[];
  };
  items.value = response.data ?? [];
}

async function updateVisibility(item: CareOrigin, visible: boolean) {
  const previous = item.hidden_by_patient;
  item.hidden_by_patient = !visible;
  try {
    await apiFetch('/patient/professional-access', {
      method: 'PATCH',
      body: { id: item.id, hidden: !visible },
    });
  } catch (error) {
    item.hidden_by_patient = previous;
    toast.add({
      title: 'Modification impossible',
      description: error instanceof Error ? error.message : undefined,
      color: 'error',
    });
  }
}

onMounted(() => void load());
</script>
