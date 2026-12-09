<template>
  <AppPageShell class="space-y-4">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Patients"
        description="Retrouvez un patient, ses documents et vos échanges."
      >
        <template #actions>
          <UButton color="primary" icon="i-lucide-plus" to="/profile?newPatient=1">
            Ajouter un patient
          </UButton>
        </template>
      </AppPageHeader>
    </template>

    <div class="flex flex-col gap-6">
      <ListSearchInput
        v-model="searchQuery"
        placeholder="Patient, document, échange"
        label="Rechercher un patient, un document ou un échange"
        class="w-full lg:max-w-md"
      />

      <ListSkeleton v-if="loading" label="Chargement des patients" />

      <UAlert v-else-if="error" color="error" variant="soft" :title="error" icon="i-lucide-wifi-off">
        <template #actions><UButton variant="outline" color="neutral" @click="reload">Réessayer</UButton></template>
      </UAlert>

      <template v-else>
        <!-- Demandes d'avis reçues : le patient n'entre pas dans la liste, la demande se retrouve ici (prénom, nom si joint). -->
        <section v-if="matchingOpinions.length" class="flex flex-col gap-3" aria-labelledby="received-opinions-title">
          <h2 id="received-opinions-title" class="text-[13px] font-normal text-ink-soft">Demandes d’avis reçues</h2>
          <ul class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
            <li v-for="o in matchingOpinions" :key="o.share_id">
              <NuxtLink
                :to="`/partages/${o.share_id}`"
                class="flex min-w-0 items-center gap-3 px-4 py-3 transition-colors hover:bg-mist/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-900 dark:hover:bg-white/[0.03]"
              >
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-mist text-ink-soft" aria-hidden="true">
                  <UIcon name="i-lucide-stethoscope" class="size-[18px]" />
                </span>
                <div class="min-w-0 flex-1">
                  <p class="flex min-w-0 items-center gap-2">
                    <span class="truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ opinionPatient(o) }}</span>
                    <UBadge :color="o.status === 'waiting' ? 'warning' : o.status === 'answered' ? 'success' : 'neutral'" variant="subtle" size="sm" :label="OPINION_HISTORY_STATUS_LABELS[o.status]" class="shrink-0" />
                  </p>
                  <p class="line-clamp-1 text-[13px] text-ink-soft">{{ o.reason_label || 'Demande d’avis' }} · de {{ o.counterpart }}</p>
                </div>
                <UIcon name="i-lucide-chevron-right" class="size-4 shrink-0 text-ink-faint" aria-hidden="true" />
              </NuxtLink>
            </li>
          </ul>
        </section>

        <UEmpty
          v-if="items.length === 0 && matchingOpinions.length === 0"
          icon="i-lucide-users"
          :title="searchQuery.trim() ? 'Aucun résultat' : 'Votre liste de patients est vide'"
          :description="
            searchQuery.trim()
              ? 'Essayez un autre nom, un type de document ou un mot-clé.'
              : 'Ajoutez votre premier patient pour gérer ses rendez-vous, documents et échanges.'
          "
        >
          <template #actions>
            <UButton v-if="searchQuery.trim()" variant="outline" color="neutral" @click="($event) => { searchQuery = '' }">Effacer la recherche</UButton>
            <UButton v-else to="/profile?newPatient=1" color="primary" icon="i-lucide-plus">
              Ajouter un patient
            </UButton>
          </template>
        </UEmpty>

        <section v-else-if="items.length" class="flex flex-col gap-3" aria-labelledby="patients-list-title">
          <h2 id="patients-list-title" class="text-[13px] font-normal text-ink-soft">{{ listHeader }}</h2>
          <div class="overflow-hidden rounded-[18px] ring-1 ring-line dark:ring-gray-800">
            <StaffPatientHubList :items="items" @select="onSelect" />
          </div>
        </section>
      </template>
    </div>
  </AppPageShell>
</template>

<script setup lang="ts">
import type { StaffHubSearchItem } from '@oneandlab/shared-types';
import { OPINION_HISTORY_STATUS_LABELS, type OpinionHistoryItem } from '@oneandlab/shared-constants';
import { staffHubItemHref, staffHubListHeader } from '~/utils/staff-patient-hub-nav';
import { apiFetch } from '~/utils/api';

const props = defineProps<{
  basePath: '/nurse' | '/pro';
  pageTitle: string;
}>();

useHead({ title: props.pageTitle });

const { searchQuery, items, loading, error, reload } = useStaffPatientHubSearch();

const listHeader = computed(() => staffHubListHeader(searchQuery.value, items.value.length));

/** Demandes d'avis reçues, chargées une fois ; un échec n'empêche pas la liste des patients. */
const receivedOpinions = ref<OpinionHistoryItem[]>([]);
onMounted(async () => {
  try {
    const res = await apiFetch('/shares?scope=received', { method: 'GET' });
    receivedOpinions.value = Array.isArray(res?.data) ? (res.data as OpinionHistoryItem[]) : [];
  } catch {
    receivedOpinions.value = [];
  }
});

/** Minuscules sans accents, comme la recherche des patients côté serveur. */
function plain(value: string): string {
  return value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
}

/** Sans recherche : les demandes encore ouvertes. Avec recherche : toutes celles qui correspondent. */
const matchingOpinions = computed(() => {
  const q = plain(searchQuery.value);
  if (!q) return receivedOpinions.value.filter((o) => o.status === 'waiting' || o.status === 'answered');
  return receivedOpinions.value.filter((o) =>
    plain([opinionPatient(o), o.counterpart, o.reason_label].join(' ')).includes(q),
  );
});

function opinionPatient(o: OpinionHistoryItem): string {
  return [o.patient?.first_name, o.patient?.last_name].filter(Boolean).join(' ').trim() || 'Patient';
}

function onSelect(item: StaffHubSearchItem) {
  navigateTo(staffHubItemHref(item, props.basePath));
}
</script>
