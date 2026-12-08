<script setup lang="ts">
import { apiFetch, apiFetchBlob } from '~/utils/api';

type FunnelStats = {
  scans: number;
  visits: number;
  conversions: number;
  conversion_rate: number;
};

type QrPayload = {
  qr: {
    id: string;
    token: string;
    scan_url: string;
    short_url: string;
    effective_tagline: string;
    marketing_tagline?: string | null;
    display_name?: string;
    profile_image_url?: string | null;
  };
  analytics: {
    days_7: FunnelStats;
    days_30: FunnelStats;
    all_time: FunnelStats;
  };
};

const loading = ref(true);
const saving = ref(false);
const downloadingPoster = ref(false);
const downloadingRaw = ref(false);
const loadError = ref('');
const toast = useToast();
const linkCopied = ref(false);
const payload = ref<QrPayload | null>(null);
const taglineDraft = ref('');
const posterUrl = ref<string | null>(null);

function revokePosterUrl() {
  if (posterUrl.value) {
    URL.revokeObjectURL(posterUrl.value);
    posterUrl.value = null;
  }
}

function triggerBlobDownload(blob: Blob, filename: string) {
  const url = URL.createObjectURL(blob);
  const anchor = document.createElement('a');
  anchor.href = url;
  anchor.download = filename;
  anchor.click();
  URL.revokeObjectURL(url);
}

async function load() {
  loading.value = true;
  loadError.value = '';
  try {
    const res = await apiFetch<{ success: boolean; data: QrPayload }>('/qr/me', { method: 'GET' });
    if (res.success && res.data) {
      payload.value = res.data;
      taglineDraft.value = res.data.qr.marketing_tagline ?? '';
      await refreshPoster();
    }
  } catch (e: unknown) {
    loadError.value = e instanceof Error ? e.message : 'Impossible de charger le QR code';
  } finally {
    loading.value = false;
  }
}

async function refreshPoster() {
  revokePosterUrl();
  try {
    const { blob } = await apiFetchBlob('/qr/me/png?format=a4');
    posterUrl.value = URL.createObjectURL(blob);
  } catch {
    /* affiche vide — le bouton télécharger affichera l’erreur */
  }
}

async function saveTagline() {
  saving.value = true;
  try {
    await apiFetch('/qr/me', {
      method: 'PATCH',
      body: { marketing_tagline: taglineDraft.value.trim() || null },
    });
    if (payload.value) payload.value.qr.marketing_tagline = taglineDraft.value.trim() || null;
    await refreshPoster();
    toast.add({ title: 'Message enregistré', color: 'success' });
  } catch (e: unknown) {
    toast.add({ title: e instanceof Error ? e.message : 'Enregistrement impossible', color: 'error' });
  } finally {
    saving.value = false;
  }
}

async function downloadPng(raw: boolean, format = 'a4') {
  const q = raw ? '&raw=1' : '';
  const path = `/qr/me/png?format=${format}${q}`;
  const filename = raw ? 'cary-qr-code.png' : 'cary-qr-affiche.png';
  if (raw) {
    downloadingRaw.value = true;
  } else {
    downloadingPoster.value = true;
  }
  try {
    const { blob } = await apiFetchBlob(path);
    triggerBlobDownload(blob, filename);
  } catch (e: unknown) {
    toast.add({ title: e instanceof Error ? e.message : 'Téléchargement impossible', color: 'error' });
  } finally {
    downloadingPoster.value = false;
    downloadingRaw.value = false;
  }
}

async function copyLink() {
  const link = payload.value?.qr.scan_url;
  if (!link) return;
  try {
    await navigator.clipboard.writeText(link);
    linkCopied.value = true;
    setTimeout(() => {
      linkCopied.value = false;
    }, 2000);
  } catch {
    toast.add({ title: 'Copie impossible : sélectionnez le lien affiché sous l’affiche.', color: 'error' });
  }
}

type Period = 'days_7' | 'days_30' | 'all_time';
const period = ref<Period>('days_30');
const periodOptions: { value: Period; label: string }[] = [
  { value: 'days_7', label: '7 jours' },
  { value: 'days_30', label: '30 jours' },
  { value: 'all_time', label: 'Depuis le début' },
];
const statItems = computed(() => {
  const s = payload.value?.analytics[period.value];
  if (!s) return [];
  return [
    { key: 'scans', label: 'Scans', value: s.scans },
    { key: 'visits', label: 'Visites', value: s.visits },
    { key: 'conversions', label: 'Rendez-vous pris', value: s.conversions },
    { key: 'rate', label: 'Conversion', value: `${s.conversion_rate} %` },
  ];
});
const taglineChanged = computed(() => taglineDraft.value.trim() !== (payload.value?.qr.marketing_tagline ?? '').trim());

onMounted(() => {
  void load();
});

onBeforeUnmount(() => {
  revokePosterUrl();
});
</script>

<template>
  <div v-if="loading" class="grid gap-8 lg:grid-cols-[minmax(0,24rem)_minmax(0,1fr)]" aria-busy="true" aria-label="Chargement du QR code">
    <div class="aspect-[1/1.414] animate-pulse rounded-[18px] bg-mist" />
    <div class="space-y-3">
      <div class="h-5 w-32 animate-pulse rounded-md bg-mist" />
      <div class="h-24 animate-pulse rounded-[18px] bg-mist" />
    </div>
  </div>

  <UAlert v-else-if="loadError" color="error" variant="subtle" :title="loadError" />

  <div v-else-if="payload" class="grid gap-8 lg:grid-cols-[minmax(0,24rem)_minmax(0,1fr)] lg:items-start">
    <!-- Affiche : l'aperçu, son lien court, puis les trois actions. -->
    <section aria-labelledby="qr-poster-title" class="flex flex-col gap-4">
      <h2 id="qr-poster-title" class="sr-only">Votre affiche</h2>
      <div class="rounded-[18px] bg-mist p-4 dark:bg-gray-900">
        <img
          v-if="posterUrl"
          :src="posterUrl"
          alt="Aperçu de votre affiche QR code"
          class="mx-auto w-full max-w-[15rem] rounded-xl bg-white object-contain shadow-sm sm:max-w-sm"
        />
        <div v-else class="flex aspect-[1/1.414] items-center justify-center text-[13px] text-ink-soft">Aperçu indisponible</div>
      </div>
      <p class="truncate text-center text-[13px] text-ink-soft" :title="payload.qr.short_url">{{ payload.qr.short_url }}</p>
      <div class="flex flex-wrap justify-center gap-2">
        <UButton icon="i-lucide-download" :loading="downloadingPoster" label="Télécharger l’affiche" @click="downloadPng(false, 'a4')" />
        <UButton variant="outline" color="neutral" icon="i-lucide-qr-code" :loading="downloadingRaw" label="QR seul" @click="downloadPng(true)" />
        <UButton
          variant="ghost"
          color="neutral"
          :icon="linkCopied ? 'i-lucide-check' : 'i-lucide-link'"
          :label="linkCopied ? 'Lien copié' : 'Copier le lien'"
          @click="copyLink"
        />
      </div>
    </section>

    <div class="flex min-w-0 flex-col gap-10">
      <!-- Statistiques : une seule rangée de chiffres, la période se choisit au-dessus. -->
      <section aria-labelledby="qr-stats-title" class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 id="qr-stats-title" class="font-display text-[15px] font-bold text-ink dark:text-white">Statistiques</h2>
          <SegmentedTabs v-model="period" label="Période" :options="periodOptions" />
        </div>
        <StatTiles :items="statItems" />
        <p class="text-[13px] text-ink-soft">Un scan compte chaque passage du QR code ; une visite, chaque ouverture de votre page de réservation.</p>
      </section>

      <!-- Message imprimé sur l'affiche. -->
      <section aria-labelledby="qr-message-title" class="flex flex-col gap-3">
        <div>
          <h2 id="qr-message-title" class="font-display text-[15px] font-bold text-ink dark:text-white">Message de l’affiche</h2>
          <p class="mt-1 text-[13px] text-ink-soft">Une phrase courte, imprimée au-dessus du QR code.</p>
        </div>
        <UTextarea
          v-model="taglineDraft"
          :rows="3"
          :maxlength="120"
          autoresize
          aria-labelledby="qr-message-title"
          placeholder="Ex. : Scannez pour réserver un rendez-vous avec moi"
          class="w-full"
        />
        <div class="flex items-center justify-between gap-3">
          <span class="text-[13px] tabular-nums text-ink-faint">{{ taglineDraft.length }}/120</span>
          <UButton :loading="saving" :disabled="!taglineChanged" label="Enregistrer" @click="saveTagline" />
        </div>
      </section>
    </div>
  </div>
</template>
