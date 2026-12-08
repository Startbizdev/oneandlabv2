<template>
  <AppPageShell max-width="7xl" class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Avis"
        description="Les avis des patients sur les professionnels, à modérer si besoin."
      />
    </template>

    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
      <ListSearchInput v-model="searchQuery" placeholder="Patient, professionnel, commentaire" label="Rechercher un avis" class="w-full sm:max-w-md" />
      <div class="grid grid-cols-2 gap-2 sm:flex">
        <USelect v-model="statusFilter" :items="statusOptions" aria-label="Visibilité" class="min-w-0 sm:w-44" />
        <USelect v-model="ratingFilter" :items="ratingOptions" aria-label="Note" class="min-w-0 sm:w-40" />
      </div>
    </div>

    <UAlert v-if="loadError" title="Impossible de charger les avis" color="error" variant="subtle">
      <template #actions><UButton color="neutral" variant="outline" @click="fetchReviews">Réessayer</UButton></template>
    </UAlert>
    <ListSkeleton v-else-if="loading" label="Chargement des avis" />
    <UEmpty
      v-else-if="!filteredReviews.length"
      icon="i-lucide-star"
      title="Aucun avis"
      description="Aucun avis ne correspond à ces critères."
      :actions="[{ label: 'Réinitialiser les filtres', color: 'neutral', variant: 'outline', onClick: () => { statusFilter = 'all'; ratingFilter = 'all'; searchQuery = ''; } }]"
    />

    <!-- Liste commune : toute la ligne ouvre l'avis ; masquer ou afficher à droite. -->
    <ul v-else class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
      <li v-for="row in filteredReviews" :key="row.id" class="flex items-center gap-3 px-4 py-3 hover:bg-mist/60 dark:hover:bg-gray-900/40">
        <button
          type="button"
          class="min-w-0 flex-1 rounded-md text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900"
          @click="viewReview(row)"
        >
          <span class="block truncate font-display text-[15px] font-bold" :class="row.is_visible ? 'text-ink dark:text-white' : 'text-ink-soft'">{{ row.reviewee_name || 'Professionnel' }}</span>
          <span class="flex items-center gap-2 text-[13px] tabular-nums text-ink-soft">
            <span class="flex items-center gap-0.5" :aria-label="`${row.rating} sur 5`">
              <UIcon v-for="i in 5" :key="i" name="i-lucide-star" class="size-3.5" :class="i <= row.rating ? 'fill-ink text-ink dark:fill-white dark:text-white' : 'text-line'" aria-hidden="true" />
            </span>
            <span class="truncate">{{ row.reviewer_name || 'Patient' }} · {{ formatDate(row.created_at) }}</span>
          </span>
          <span v-if="row.comment" class="block truncate text-[13px] text-ink-faint">{{ row.comment }}</span>
        </button>
        <UBadge v-if="!row.is_visible" color="neutral" variant="subtle" label="Masqué" class="shrink-0" />
        <UButton
          color="neutral"
          variant="ghost"
          size="sm"
          :loading="moderatingId === row.id"
          :disabled="!!moderatingId"
          @click="toggleVisibility(row)"
        >
          {{ row.is_visible ? 'Masquer' : 'Afficher' }}
        </UButton>
      </li>
    </ul>

    <UModal v-model:open="showDetailsModal" title="Avis" :dismissible="!moderatingId">
      <template #body>
        <dl v-if="selectedReview" class="grid grid-cols-[7.5rem_minmax(0,1fr)] gap-x-3 gap-y-3 text-[13px]">
          <dt class="text-ink-soft">Professionnel</dt>
          <dd class="text-ink dark:text-white">{{ selectedReview.reviewee_name }}</dd>
          <dt class="text-ink-soft">Patient</dt>
          <dd class="text-ink dark:text-white">{{ selectedReview.reviewer_name }}</dd>
          <dt class="text-ink-soft">Note</dt>
          <dd class="flex items-center gap-0.5" :aria-label="`${selectedReview.rating} sur 5`">
            <UIcon v-for="i in 5" :key="i" name="i-lucide-star" class="size-4" :class="i <= selectedReview.rating ? 'fill-ink text-ink dark:fill-white dark:text-white' : 'text-line'" aria-hidden="true" />
          </dd>
          <dt class="text-ink-soft">Date</dt>
          <dd class="tabular-nums text-ink dark:text-white">{{ formatDate(selectedReview.created_at) }}</dd>
          <dt class="text-ink-soft">Commentaire</dt>
          <dd class="whitespace-pre-line text-ink dark:text-white">{{ selectedReview.comment || '—' }}</dd>
          <template v-if="selectedReview.response">
            <dt class="text-ink-soft">Réponse</dt>
            <dd class="whitespace-pre-line rounded-xl bg-mist p-3 text-ink dark:bg-gray-900 dark:text-white">{{ selectedReview.response }}</dd>
          </template>
        </dl>
      </template>
      <template #footer>
        <div v-if="selectedReview" class="flex w-full justify-end gap-2">
          <UButton color="neutral" variant="ghost" :disabled="!!moderatingId" @click="() => { showDetailsModal = false }">Fermer</UButton>
          <UButton
            color="neutral"
            variant="outline"
            :loading="moderatingId === selectedReview.id"
            :disabled="!!moderatingId"
            @click="toggleVisibility(selectedReview)"
          >
            {{ selectedReview.is_visible ? 'Masquer l’avis' : 'Afficher l’avis' }}
          </UButton>
        </div>
      </template>
    </UModal>
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: ['super_admin'],
});

useHead({ title: 'Avis – Cary' });

import { apiFetch } from '~/utils/api';
const toast = useAppToast();

const reviews = ref<any[]>([]);
const loading = ref(true);
const loadError = ref(false);
const searchQuery = ref('');
const statusFilter = ref('all');
const ratingFilter = ref('all');
const showDetailsModal = ref(false);
const selectedReview = ref<any>(null);

const statusOptions = [
  { label: 'Tous les avis', value: 'all' },
  { label: 'Visibles', value: 'visible' },
  { label: 'Masqués', value: 'hidden' },
];

const ratingOptions = [
  { label: 'Toutes les notes', value: 'all' },
  { label: '5 étoiles', value: '5' },
  { label: '4 étoiles', value: '4' },
  { label: '3 étoiles', value: '3' },
  { label: '2 étoiles', value: '2' },
  { label: '1 étoile', value: '1' },
];

const filteredReviews = computed(() => {
  let filtered = reviews.value;
  if (statusFilter.value === 'visible') filtered = filtered.filter(r => r.is_visible);
  else if (statusFilter.value === 'hidden') filtered = filtered.filter(r => !r.is_visible);
  if (ratingFilter.value !== 'all') {
    filtered = filtered.filter(r => r.rating === parseInt(ratingFilter.value));
  }
  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase();
    filtered = filtered.filter(r =>
      r.reviewer_name?.toLowerCase().includes(query) ||
      r.reviewee_name?.toLowerCase().includes(query) ||
      r.comment?.toLowerCase().includes(query)
    );
  }
  return filtered;
});

onMounted(async () => {
  await fetchReviews();
});

const fetchReviews = async () => {
  loading.value = true;
  loadError.value = false;
  try {
    const response = await apiFetch('/reviews', { method: 'GET' });
    if (!response.success || !Array.isArray(response.data)) throw new Error('Chargement impossible');
    reviews.value = response.data;
  } catch (error) {
    loadError.value = true;
    console.error('Erreur chargement avis:', error);
    toast.add({ title: 'Erreur de chargement', color: 'red' });
  } finally {
    loading.value = false;
  }
};

const viewReview = (review: any) => {
  selectedReview.value = review;
  showDetailsModal.value = true;
};

const moderatingId = ref<string | null>(null);
const toggleVisibility = async (review: any) => {
  if (moderatingId.value) return;
  moderatingId.value = review.id;
  try {
    const response = await apiFetch(`/reviews/${review.id}/moderate`, {
      method: 'PUT',
      body: { is_visible: !review.is_visible },
    });
    if (!response?.success) throw new Error(response?.error || 'Modification impossible');
    showDetailsModal.value = false;
    toast.add({
      title: review.is_visible ? 'Avis masqué' : 'Avis affiché',
      color: 'green',
    });
    await fetchReviews();
  } catch (error: any) {
    toast.add({ title: 'Erreur', description: error.message, color: 'red' });
  } finally {
    moderatingId.value = null;
  }
};

const formatDate = (date: string) => {
  if (!date) return '—';
  return new Date(date).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' });
};
</script>
