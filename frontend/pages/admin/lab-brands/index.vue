<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Marques de laboratoires"
        description="Les réseaux proposés aux patients pour une prise de sang, et les comptes labo qui reçoivent leurs rendez-vous."
      >
        <template #actions>
          <UButton color="primary" icon="i-lucide-plus" :on-click="openCreate">Nouvelle marque</UButton>
        </template>
      </AppPageHeader>
    </template>

    <ListSkeleton v-if="loading" label="Chargement des marques" />

    <UAlert v-else-if="loadError" color="error" variant="subtle" title="Impossible de charger les marques">
      <template #actions><UButton color="neutral" variant="outline" @click="loadBrands">Réessayer</UButton></template>
    </UAlert>

    <UEmpty
      v-else-if="brands.length === 0"
      icon="i-lucide-building-2"
      title="Aucune marque"
      description="Ajoutez une marque de laboratoire pour le choix du patient."
      :actions="[{ label: 'Nouvelle marque', icon: 'i-lucide-plus', onClick: openCreate }]"
    />

    <template v-else>
      <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <ListSearchInput v-model="search" placeholder="Nom de la marque" label="Rechercher une marque" class="w-full sm:max-w-sm" />
        <p class="text-[13px] tabular-nums text-ink-soft">
          {{ visibleCount }} visible{{ visibleCount > 1 ? 's' : '' }} sur {{ brands.length }}<template v-if="search.trim()"> · effacez la recherche pour réordonner</template>
        </p>
      </div>

      <UAlert
        v-if="labsError"
        color="warning"
        variant="subtle"
        title="État des comptes labo indisponible"
        description="Les rattachements sont conservés, mais leur capacité à recevoir des rendez-vous ne peut pas être affichée."
      >
        <template #actions><UButton color="neutral" variant="outline" @click="loadLabs">Réessayer</UButton></template>
      </UAlert>

      <UEmpty v-if="filteredBrands.length === 0" icon="i-lucide-search" title="Aucune marque trouvée" description="Modifiez la recherche." />

      <!-- Liste commune : ordre à gauche, visibilité et menu à droite. -->
      <ul v-else class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
        <li v-for="brand in filteredBrands" :key="brand.id" class="flex items-center gap-3 px-4 py-3 hover:bg-mist/60 dark:hover:bg-gray-900/40">
          <div class="-ml-2 hidden shrink-0 flex-col sm:flex">
            <UButton size="xs" variant="ghost" color="neutral" icon="i-lucide-chevron-up" :aria-label="`Monter ${brand.name}`" :disabled="!canMove(brand, -1)" @click="move(brand, -1)" />
            <UButton size="xs" variant="ghost" color="neutral" icon="i-lucide-chevron-down" :aria-label="`Descendre ${brand.name}`" :disabled="!canMove(brand, 1)" @click="move(brand, 1)" />
          </div>
          <div class="flex min-w-0 flex-1 items-center gap-3">
            <AdminLabBrandLogo :brand="brand" />
            <span class="min-w-0 flex-1">
              <span class="block truncate font-display text-[15px] font-bold" :class="brand.is_active ? 'text-ink dark:text-white' : 'text-ink-soft'">{{ brand.name }}</span>
              <span class="block truncate text-[13px] tabular-nums text-ink-soft">{{ appointmentLabel(brand) }}</span>
              <span :data-testid="`brand-labs-${brand.slug}`" class="block">
                <span v-if="labsLoading" class="text-[13px] text-ink-faint">Vérification des comptes labo…</span>
                <AdminLabBrandLabStatus v-else :lab-ids="brand.lab_ids ?? []" :labs-by-id="labsById" />
              </span>
            </span>
          </div>
          <USwitch
            :model-value="!!brand.is_active"
            :aria-label="`${brand.name} visible pour les patients`"
            :disabled="togglingId === brand.id"
            @update:model-value="toggleActive(brand)"
          />
          <div class="hidden shrink-0 items-center sm:flex">
            <UButton color="neutral" variant="ghost" icon="i-lucide-pencil" :aria-label="`Modifier ${brand.name}`" @click="openEdit(brand)" />
            <UButton color="neutral" variant="ghost" icon="i-lucide-trash-2" :aria-label="`Supprimer ${brand.name}`" @click="openDelete(brand)" />
          </div>
          <!-- Mobile : mêmes actions regroupées pour laisser la place au nom. -->
          <UDropdownMenu
            class="sm:hidden"
            :items="[
              [{ label: 'Modifier', icon: 'i-lucide-pencil', onSelect: () => openEdit(brand) }],
              [
                { label: 'Monter', icon: 'i-lucide-arrow-up', disabled: !canMove(brand, -1), onSelect: () => move(brand, -1) },
                { label: 'Descendre', icon: 'i-lucide-arrow-down', disabled: !canMove(brand, 1), onSelect: () => move(brand, 1) },
              ],
              [{ label: 'Supprimer', icon: 'i-lucide-trash-2', color: 'error', onSelect: () => openDelete(brand) }],
            ]"
          >
            <UButton class="sm:hidden" color="neutral" variant="ghost" icon="i-lucide-ellipsis" :aria-label="`Actions sur ${brand.name}`" />
          </UDropdownMenu>
        </li>
      </ul>
    </template>

    <AdminLabBrandFormModal
      v-model:open="formOpen"
      :brand="editingBrand"
      :labs="labOptions"
      :labs-loading="labsLoading"
      :labs-error="labsError"
      :next-sort-order="brands.length + 1"
      @saved="onSaved"
      @retry-labs="loadLabs"
    />
    <AdminLabBrandDeleteModal v-model:open="deleteOpen" :brand="deletingBrand" @deleted="onDeleted" @hide="hideInsteadOfDelete" />
  </AppPageShell>
</template>

<script setup lang="ts">
import type { LabBrandAdmin, LabBrandLabReachability } from '@oneandlab/shared-types';
import { apiFetch } from '~/utils/api';
import { fetchAllUsers, sortUsersByLabel, userDisplayLabel } from '~/utils/fetch-all-users';
import { filterBrandsByName, moveId, type LabAccountOption } from '~/utils/lab-brand-admin';

definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: ['super_admin'],
});

useHead({ title: 'Marques labo – Cary' });

const toast = useAppToast();
const brands = ref<LabBrandAdmin[]>([]);
const loading = ref(true);
const loadError = ref(false);
const search = ref('');
const togglingId = ref('');
const reordering = ref(false);
const formOpen = ref(false);
const editingBrand = ref<LabBrandAdmin | null>(null);
const deleteOpen = ref(false);
const deletingBrand = ref<LabBrandAdmin | null>(null);

const labOptions = ref<LabAccountOption[]>([]);
const labsLoading = ref(false);
const labsError = ref(false);
const labsById = computed(() => new Map(labOptions.value.map(lab => [lab.id, lab])));

const filteredBrands = computed(() => filterBrandsByName(brands.value, search.value));
const visibleCount = computed(() => brands.value.filter(brand => brand.is_active).length);

function normalizeBrands(rows: LabBrandAdmin[]): LabBrandAdmin[] {
  return rows.map(brand => ({ ...brand, is_active: Number(brand.is_active) === 1 }));
}

function appointmentLabel(brand: LabBrandAdmin): string {
  const count = brand.appointment_count ?? 0;
  if (count === 0) return 'Aucun rendez-vous';
  return count === 1 ? '1 rendez-vous' : `${count} rendez-vous`;
}

async function loadLabs() {
  labsLoading.value = true;
  labsError.value = false;
  try {
    const [rows, reachRes] = await Promise.all([
      fetchAllUsers({ role: 'lab', status: 'active' }),
      apiFetch('/admin/lab-brands/labs', { method: 'GET' }) as Promise<{ success?: boolean; data?: LabBrandLabReachability[] }>,
    ]);
    if (!reachRes?.success || !Array.isArray(reachRes.data)) throw new Error('État des comptes labo indisponible');
    const reachById = new Map(reachRes.data.map(item => [String(item.id), item]));
    labOptions.value = sortUsersByLabel(rows).map(lab => {
      const reach = reachById.get(String(lab.id));
      return {
        id: String(lab.id),
        label: userDisplayLabel(lab),
        email: lab.email ? String(lab.email) : undefined,
        hasActiveZone: !!reach?.has_active_zone,
        acceptsAppointments: !!reach?.is_accepting_appointments,
      };
    });
  } catch (error) {
    console.error('Chargement des laboratoires (marques):', error);
    labsError.value = true;
  } finally {
    labsLoading.value = false;
  }
}

async function loadBrands() {
  loading.value = true;
  loadError.value = false;
  try {
    const res = (await apiFetch('/admin/lab-brands', { method: 'GET' })) as { success?: boolean; data?: LabBrandAdmin[] };
    if (!res?.success || !Array.isArray(res.data)) throw new Error('Chargement impossible');
    brands.value = normalizeBrands(res.data);
  } catch (error) {
    console.error('Chargement des marques:', error);
    loadError.value = true;
  } finally {
    loading.value = false;
  }
}

function openCreate() {
  editingBrand.value = null;
  formOpen.value = true;
}

function openEdit(brand: LabBrandAdmin) {
  editingBrand.value = brand;
  formOpen.value = true;
}

function openDelete(brand: LabBrandAdmin) {
  deletingBrand.value = brand;
  deleteOpen.value = true;
}

async function onSaved() {
  await loadBrands();
  toast.add({ title: 'Marque enregistrée', color: 'success' });
}

async function onDeleted() {
  await loadBrands();
  toast.add({ title: 'Marque supprimée', color: 'success' });
}

async function hideInsteadOfDelete(brand: LabBrandAdmin) {
  deleteOpen.value = false;
  if (brand.is_active) await toggleActive(brand);
}

async function toggleActive(brand: LabBrandAdmin) {
  if (togglingId.value) return;
  togglingId.value = brand.id;
  const nextActive = !brand.is_active;
  try {
    const response = (await apiFetch(`/admin/lab-brands/${brand.id}`, {
      method: 'PUT',
      body: { is_active: nextActive ? 1 : 0 },
    })) as { success?: boolean; error?: string };
    if (!response?.success) throw new Error(response?.error || 'La visibilité de la marque n’a pas été modifiée. Réessayez.');
    await loadBrands();
    toast.add({ title: nextActive ? `${brand.name} est visible pour les patients` : `${brand.name} est masquée aux patients`, color: 'success' });
  } catch (error) {
    toast.add({ title: 'Modification non enregistrée', description: error instanceof Error ? error.message : 'Réessayez.', color: 'error' });
  } finally {
    togglingId.value = '';
  }
}

function canMove(brand: LabBrandAdmin, delta: -1 | 1): boolean {
  if (search.value.trim() || reordering.value) return false;
  const index = brands.value.findIndex(item => item.id === brand.id);
  return index + delta >= 0 && index + delta < brands.value.length;
}

async function move(brand: LabBrandAdmin, delta: -1 | 1) {
  if (!canMove(brand, delta)) return;
  reordering.value = true;
  try {
    const ids = moveId(brands.value.map(item => item.id), brand.id, delta);
    const res = (await apiFetch('/admin/lab-brands/reorder', { method: 'POST', body: { ids } })) as {
      success?: boolean;
      data?: LabBrandAdmin[];
      error?: string;
    };
    if (!res?.success || !Array.isArray(res.data)) throw new Error(res?.error || 'L’ordre n’a pas été modifié. Réessayez.');
    brands.value = normalizeBrands(res.data);
  } catch (error) {
    toast.add({ title: 'Ordre non enregistré', description: error instanceof Error ? error.message : 'Réessayez.', color: 'error' });
  } finally {
    reordering.value = false;
  }
}

onMounted(() => {
  void loadBrands();
  void loadLabs();
});
</script>
