<template>
  <form class="space-y-6" @submit.prevent="submit">
    <UCard v-if="!forSelf">
      <template #header>
        <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">1. Patient</h2>
      </template>
      <UFormField v-if="!props.initialPatientId" label="Rechercher un patient" name="patient">
        <UInput
          v-model="patientSearch"
          placeholder="Nom, email, téléphone…"
          icon="i-lucide-search"
          size="md"
        />
      </UFormField>
      <div v-if="patientsLoading" class="mt-3 flex justify-center py-4">
        <UIcon name="i-lucide-loader-2" class="h-6 w-6 animate-spin text-primary" />
      </div>
      <ul v-else-if="patientItems.length" class="mt-3 max-h-48 space-y-1 overflow-y-auto rounded-lg border border-default/60 p-1">
        <li v-for="item in patientItems" :key="item.id">
          <button
            type="button"
            class="w-full rounded-md px-3 py-2 text-left text-sm transition-colors hover:bg-muted/50"
            :class="selectedPatientId === item.patient_id ? 'bg-primary-50 text-primary-700 dark:bg-primary-950/40' : ''"
            @click="selectPatient(item)"
          >
            <span class="font-medium">{{ patientLabel(item) }}</span>
            <span v-if="item.email" class="mt-0.5 block text-xs text-muted">{{ item.email }}</span>
          </button>
        </li>
      </ul>
      <p v-if="selectedPatientLabel" class="mt-3 text-sm text-muted">
        Sélectionné : <span class="font-medium text-foreground">{{ selectedPatientLabel }}</span>
      </p>
    </UCard>

    <UCard v-else>
      <template #header>
        <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">1. Pour qui</h2>
      </template>
      <UFormField label="Bénéficiaire" name="beneficiary">
        <USelect
          v-model="beneficiarySelectValue"
          :items="beneficiaryOptions"
          value-key="value"
          class="w-full"
        />
      </UFormField>
    </UCard>

    <UCard>
      <template #header>
        <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">2. Pharmacie et mode</h2>
      </template>
      <div class="grid gap-4 sm:grid-cols-2">
        <UFormField label="Code postal (filtre)" name="postal">
          <UInput v-model="postalCode" placeholder="Ex. 75001" @blur="loadPharmacies" />
        </UFormField>
        <UFormField label="Mode de retrait" name="mode">
          <USelect
            v-model="fulfillmentMode"
            :items="modeOptions"
            value-key="value"
            class="w-full"
            @update:model-value="loadPharmacies"
          />
        </UFormField>
      </div>
      <div v-if="pharmaciesLoading" class="mt-3 flex justify-center py-4">
        <UIcon name="i-lucide-loader-2" class="h-6 w-6 animate-spin text-primary" />
      </div>
      <UFormField v-else-if="!isOwnPharmacy" label="Pharmacie" name="pharmacy" class="mt-3">
        <div class="flex flex-col gap-2">
          <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <UInput
              v-model="pharmacySearch"
              icon="i-lucide-search"
              placeholder="Rechercher une pharmacie par nom"
              aria-label="Rechercher une pharmacie par nom"
              class="min-w-0 flex-1"
            />
            <div class="flex gap-1 rounded-lg bg-elevated p-1" role="radiogroup" aria-label="Trier les pharmacies">
              <UButton
                v-for="option in [
                  { value: 'arrondissement', label: 'Arrondissement', icon: 'i-lucide-map-pin' },
                  { value: 'distance', label: 'À proximité', icon: 'i-lucide-locate-fixed' },
                ] as const"
                :key="option.value"
                type="button"
                size="sm"
                :icon="option.icon"
                :color="pharmacySort === option.value ? 'primary' : 'neutral'"
                :variant="pharmacySort === option.value ? 'soft' : 'ghost'"
                role="radio"
                :aria-checked="pharmacySort === option.value"
                :loading="option.value === 'distance' && geoStatus === 'loading'"
                @click="selectPharmacySort(option.value)"
              >
                {{ option.label }}
              </UButton>
            </div>
          </div>
          <p v-if="pharmacySortNotice" class="text-xs text-muted">{{ pharmacySortNotice }}</p>
          <p v-if="pharmacySearch.trim() && !visiblePharmacyRows.length" class="text-sm text-muted">
            Aucune pharmacie ne correspond à « {{ pharmacySearch.trim() }} ».
          </p>
          <div v-for="pharmacy in visiblePharmacyRows" :key="pharmacy.id" class="flex items-center gap-2">
          <button
            type="button"
            class="flex min-w-0 flex-1 items-center gap-3 rounded-xl border px-3 py-2 text-left"
            :class="pharmacyId === pharmacy.id ? 'border-primary bg-primary/5' : 'border-default'"
            :aria-pressed="pharmacyId === pharmacy.id"
            @click="choosePharmacy(pharmacy.id)"
          >
            <img
              v-if="profileImageUrl(pharmacy.profile_image_url)"
              :src="profileImageUrl(pharmacy.profile_image_url)"
              alt=""
              class="h-10 w-10 shrink-0 rounded-full object-cover"
            />
            <span
              v-else
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-elevated text-sm font-medium"
            >
              {{ pharmacy.display_name.slice(0, 1) }}
            </span>
            <span class="min-w-0 flex-1">
              <span class="block truncate text-sm font-medium">{{ pharmacy.display_name }}</span>
              <span v-if="pharmacy.id === pinnedPharmacyId" class="block text-xs text-primary">Pharmacie du QR code</span>
              <span v-else-if="pharmacy.postal_code" class="block text-xs text-muted">{{ pharmacy.postal_code }}</span>
              <span v-if="pharmacyMeta(pharmacy)" class="block text-xs text-muted">{{ pharmacyMeta(pharmacy) }}</span>
            </span>
            <UIcon
              v-if="pharmacyId === pharmacy.id"
              name="i-lucide-check"
              class="h-5 w-5 shrink-0 text-primary"
              aria-hidden="true"
            />
          </button>
          <UButton
            type="button"
            color="neutral"
            variant="ghost"
            :icon="pharmacy.is_favorite ? 'i-heroicons-star-solid' : 'i-heroicons-star'"
            :class="pharmacy.is_favorite ? 'text-amber-500' : 'text-muted'"
            :loading="favoritePendingId === pharmacy.id"
            :aria-label="pharmacy.is_favorite ? `Retirer ${pharmacy.display_name} des favoris` : `Ajouter ${pharmacy.display_name} aux favoris`"
            :aria-pressed="pharmacy.is_favorite === true"
            @click="toggleFavorite(pharmacy)"
          />
          </div>
          <p v-if="pinnedPharmacyMissing" class="text-sm text-muted">
            {{ pinnedPharmacyName || 'La pharmacie du QR code' }} ne propose pas ce mode de retrait.
          </p>
          <UButton
            type="button"
            color="neutral"
            variant="outline"
            icon="i-lucide-store"
            :disabled="!pharmacyId"
            @click="openPharmacyProfile"
          >
            Voir la fiche
          </UButton>
        </div>
        <UButton
          v-if="otherPharmacyCount > 0 && !showOtherPharmacies"
          type="button"
          class="mt-3"
          color="neutral"
          variant="outline"
          @click="revealOtherPharmacies"
        >
          Voir les autres pharmacies
        </UButton>
      </UFormField>
      <p v-else class="mt-3 text-sm text-ink-soft">
        Cette commande sera préparée par <span class="font-semibold text-ink dark:text-white">{{ ownPharmacyName || 'votre pharmacie' }}</span>.
      </p>
      <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <UFormField label="Date souhaitée" name="desired_date" required>
          <UInput v-model="desiredDate" type="date" :min="todayIso" :max="maximumDateIso" />
        </UFormField>
        <UFormField
          v-if="fulfillmentMode === 'home_delivery'"
          label="Adresse de livraison"
          name="delivery_address"
          required
        >
          <UInput v-model="deliveryAddress" placeholder="Adresse complète du patient" />
        </UFormField>
      </div>
    </UCard>

    <UCard>
      <template #header>
        <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">3. Ordonnances (optionnel)</h2>
      </template>
      <div class="space-y-4">
        <p class="text-sm text-muted">
          Ajoutez toutes les pages, notamment pour une ordonnance recto-verso. Vous pouvez aussi joindre une ordonnance déjà au dossier.
        </p>
        <p v-if="!selectedPatientId" class="text-sm text-muted">
          Sélectionnez d’abord un patient pour joindre une ordonnance.
        </p>
        <div v-else-if="docsLoading" class="flex justify-center py-4">
          <UIcon name="i-lucide-loader-2" class="h-6 w-6 animate-spin text-primary" />
        </div>
        <div v-else-if="ordonnanceOptions.length" class="space-y-2">
          <p class="text-xs font-medium uppercase tracking-wide text-muted">Déjà au dossier</p>
          <label
            v-for="doc in ordonnanceOptions"
            :key="doc.value"
            class="flex items-start gap-3 rounded-lg border border-default/60 px-3 py-2.5 text-sm"
          >
            <UCheckbox
              :model-value="selectedDocIds.includes(doc.value)"
              @update:model-value="(checked) => toggleDoc(doc.value, checked)"
            />
            <span>{{ doc.label }}</span>
          </label>
        </div>
        <div v-if="pendingFiles.length" class="space-y-2">
          <p class="text-xs font-medium uppercase tracking-wide text-muted">Pages à envoyer</p>
          <div
            v-for="(file, index) in pendingFiles"
            :key="pendingFileKey(file, index)"
            class="flex items-center justify-between gap-3 rounded-lg border border-default/60 px-3 py-2 text-sm"
          >
            <span class="min-w-0 truncate">Page {{ index + 1 }} · {{ file.name }}</span>
            <UButton
              type="button"
              variant="ghost"
              color="error"
              size="xs"
              icon="i-lucide-trash-2"
              @click="removePendingFile(index)"
            >
              Retirer
            </UButton>
          </div>
        </div>
        <input
          ref="fileInputRef"
          type="file"
          class="hidden"
          :accept="MEDICAL_DOCUMENT_ACCEPT"
          multiple
          @change="onOrdonnanceFilesChange"
        >
        <UButton
          type="button"
          color="neutral"
          variant="outline"
          icon="i-lucide-file-plus-2"
          :disabled="totalPrescriptionCount >= 10"
          @click="openOrdonnancePicker"
        >
          {{ pendingFiles.length ? 'Ajouter une autre page' : 'Ajouter une ordonnance' }}
        </UButton>
        <p
          v-if="selectedPatientId && !docsLoading && ordonnanceOptions.length === 0 && pendingFiles.length === 0"
          class="text-sm text-muted"
        >
          Aucune ordonnance pour l’instant — vous pouvez envoyer la commande sans document.
        </p>
      </div>
      <div v-if="selectedPatientId && coverageAvailable" class="mt-6 space-y-3 border-t border-default/60 pt-4">
        <div>
          <h3 class="text-sm font-medium">Carte Vitale et mutuelle</h3>
          <p class="text-sm text-muted">
            Enregistrées dans la fiche patient : la pharmacie y a accès et vous n’aurez pas à les remettre.
          </p>
        </div>
        <div
          v-for="slot in COVERAGE_SLOTS"
          :key="slot.type"
          class="flex items-center justify-between gap-3 rounded-lg border border-default/60 px-3 py-2 text-sm"
        >
          <div class="flex min-w-0 items-center gap-3">
            <UIcon
              :name="coverageTypes.has(slot.type) ? 'i-lucide-circle-check' : 'i-lucide-credit-card'"
              :class="coverageTypes.has(slot.type) ? 'h-5 w-5 text-success' : 'h-5 w-5 text-muted'"
            />
            <div class="min-w-0">
              <p class="font-medium">{{ slot.label }}</p>
              <p class="text-xs text-muted">
                {{ coverageTypes.has(slot.type) ? 'Dans la fiche patient' : 'Non fournie' }}
              </p>
            </div>
          </div>
          <UButton
            type="button"
            size="xs"
            :variant="coverageTypes.has(slot.type) ? 'ghost' : 'outline'"
            color="neutral"
            :loading="coverageUploading === slot.type"
            :disabled="coverageUploading !== null"
            @click="openCoveragePicker(slot.type)"
          >
            {{ coverageTypes.has(slot.type) ? 'Remplacer' : 'Ajouter' }}
          </UButton>
        </div>
        <input
          ref="coverageInputRef"
          type="file"
          class="hidden"
          :accept="MEDICAL_DOCUMENT_ACCEPT"
          @change="onCoverageFileChange"
        >
      </div>
      <UFormField label="Commentaire (optionnel)" name="comment" class="mt-4">
        <UTextarea v-model="comment" :rows="3" placeholder="Instructions pour la pharmacie…" />
      </UFormField>
    </UCard>

    <PharmacyPublicProfileModal :open="profileOpen" :pharmacy-id="pharmacyId || null" @close="profileOpen = false" />

    <div class="flex justify-end gap-2">
      <UButton variant="ghost" color="neutral" :to="roleBase">
        Annuler
      </UButton>
      <UButton type="submit" color="primary" :loading="submitting" icon="i-lucide-send">
        Envoyer la commande
      </UButton>
    </div>
  </form>
</template>

<script setup lang="ts">
import type { PharmacyFulfillmentMode } from '@oneandlab/shared-types';
import { PHARMACY_FULFILLMENT_LABELS } from '@oneandlab/shared-constants';
import type { StaffHubPatientItem } from '@oneandlab/shared-types';
import {
  effectivePharmacySort,
  filterPharmaciesByName,
  formatPharmacyDistance,
  lastUsedPharmacyId,
  parisBookingClock,
  pharmacyDistanceKm,
  sortPharmacyCatalog,
  type GeoPoint,
  type PharmacyCatalogSort,
} from '@oneandlab/shared-utils';
import { apiFetch } from '~/utils/api';
import { fetchStaffPatientHubSearch } from '~/utils/staff-patient-hub-search';
import {
  MEDICAL_DOCUMENT_ACCEPT,
  isAllowedMedicalDocumentFile,
  isMedicalDocumentTooLarge,
  medicalDocumentFormatError,
} from '~/utils/medical-document-upload';
import {
  splitPharmacyCatalog,
  withOwnPharmacyOption,
  type PharmacyCatalogRow,
  pharmacyOpenOnDate,
} from '~/utils/pharmacy-catalog-priority';

const props = withDefaults(
  defineProps<{
    roleBase: string;
    redirectToList?: boolean;
    initialPatientId?: string;
    /** Le patient commande pour lui (ou un proche), sans chercher un dossier. */
    forSelf?: boolean;
    /** Pharmacie choisie via son QR code : présélectionnée et toujours listée. */
    initialPharmacyId?: string;
    /** Jeton du QR pharmacie scanné, transmis à la création (attribution). */
    utmQr?: string;
  }>(),
  { redirectToList: true, forSelf: false },
);

const router = useRouter();
const toast = useAppToast();
const { user } = useAuth();
const { createOrder, fetchPharmacies, fetchPharmacyProfile, uiFlags, fetchModuleFlags } = usePharmacyModule();
const { profileImageUrl } = useProfileImageUrl();
const isOwnPharmacy = computed(() => uiFlags.value?.is_pharmacy_account === true);
const forSelf = computed(() => props.forSelf);

const patientSearch = ref('');
const debouncedPatientSearch = ref('');
const patientItems = ref<StaffHubPatientItem[]>([]);
const patientsLoading = ref(false);
const selectedPatientId = ref(props.initialPatientId ?? '');
const selectedPatientLabel = ref(props.initialPatientId ? 'Patient présélectionné' : '');

const postalCode = ref('');
const fulfillmentMode = ref<PharmacyFulfillmentMode>('click_collect');
const pharmacyId = ref('');
const pinnedPharmacyId = (props.initialPharmacyId ?? '').trim();
const pinnedPharmacyName = ref('');
/** Un choix manuel n'est plus écrasé par la présélection QR. */
const pharmacyTouched = ref(false);
const pharmaciesLoading = ref(false);
const pharmacyCatalog = ref<PharmacyCatalogRow[]>([]);
const showOtherPharmacies = ref(false);
const profileOpen = ref(false);
const selfRelativeId = ref('');
const selfRelatives = ref<Array<{ id: string; first_name?: string; last_name?: string }>>([]);
// Date du jour à Paris : le serveur valide en Europe/Paris (toISOString donnait la veille entre minuit et 1–2 h).
const desiredDate = ref(parisBookingClock().date);
const deliveryAddress = ref('');
const todayIso = parisBookingClock().date;
const maximumDateIso = parisBookingClock(Date.now() + 90 * 86400000).date;

const docsLoading = ref(false);
const ordonnanceOptions = ref<{ label: string; value: string }[]>([]);
const selectedDocIds = ref<string[]>([]);
const pendingFiles = ref<File[]>([]);
const fileInputRef = ref<HTMLInputElement | null>(null);
const comment = ref('');
const submitting = ref(false);
const totalPrescriptionCount = computed(() => selectedDocIds.value.length + pendingFiles.value.length);

const COVERAGE_SLOTS = [
  { type: 'carte_vitale', label: 'Carte Vitale' },
  { type: 'carte_mutuelle', label: 'Mutuelle' },
] as const;
type CoverageType = (typeof COVERAGE_SLOTS)[number]['type'];
/** Carte Vitale / mutuelle : rangées dans la fiche patient (pas dans les ordonnances de la commande). */
const coverageTypes = ref(new Set<string>());
const coverageAvailable = ref(false);
const coverageUploading = ref<CoverageType | null>(null);
const coveragePickType = ref<CoverageType | null>(null);
const coverageInputRef = ref<HTMLInputElement | null>(null);
const beneficiaryRelativeId = computed(() => (forSelf.value && selfRelativeId.value ? selfRelativeId.value : null));

const modeOptions = [
  { label: PHARMACY_FULFILLMENT_LABELS.click_collect, value: 'click_collect' },
  { label: PHARMACY_FULFILLMENT_LABELS.home_delivery, value: 'home_delivery' },
];

let patientDebounce: ReturnType<typeof setTimeout> | null = null;
watch(patientSearch, (q) => {
  if (patientDebounce) clearTimeout(patientDebounce);
  patientDebounce = setTimeout(() => {
    debouncedPatientSearch.value = q;
  }, 250);
});

// Déclaré avant le watch immédiat : sinon loadPatients lit la variable avant son initialisation.
let patientsRequest = 0;

watch(debouncedPatientSearch, () => {
  if (forSelf.value) return;
  void loadPatients();
}, { immediate: true });

// Le menu refuse une valeur vide : « Moi » passe par une valeur sentinelle, `selfRelativeId` reste '' pour soi.
const SELF_BENEFICIARY = 'self';
const beneficiarySelectValue = computed({
  get: () => selfRelativeId.value || SELF_BENEFICIARY,
  set: (value: string) => {
    selfRelativeId.value = value === SELF_BENEFICIARY ? '' : value;
  },
});

const beneficiaryOptions = computed(() => [
  { value: SELF_BENEFICIARY, label: 'Moi' },
  ...selfRelatives.value.map((relative) => ({
    value: relative.id,
    label: `${relative.first_name ?? ''} ${relative.last_name ?? ''}`.trim() || 'Proche',
  })),
]);

function selfUserId(): string {
  const current = user.value as { id?: string; user_id?: string } | null;
  return String(current?.id ?? current?.user_id ?? '');
}

watch(selectedPatientId, (id) => {
  selectedDocIds.value = [];
  pendingFiles.value = [];
  showOtherPharmacies.value = false;
  if (id) void loadDocuments(id);
  else ordonnanceOptions.value = [];
  void loadPharmacies();
});

watch(fulfillmentMode, () => {
  void loadPharmacies();
});

watch(
  [isOwnPharmacy, () => user.value?.id ?? user.value?.user_id],
  ([own, uid]) => {
    if (own && uid) pharmacyId.value = String(uid);
  },
  { immediate: true },
);

/** Pharmacies fermées le jour choisi : non proposées (sinon refus à l'envoi). QR et compte pharmacie gardés. */
const pharmacyCatalogOpen = computed(() => pharmacyCatalog.value.filter((item) => (
  item.id === pinnedPharmacyId || pharmacyOpenOnDate(item, fulfillmentMode.value, desiredDate.value)
)));

const pharmacySearch = ref('');
const pharmacySort = ref<PharmacyCatalogSort>('arrondissement');
const geoOrigin = ref<GeoPoint | null>(null);
const geoStatus = ref<'idle' | 'loading' | 'granted' | 'denied' | 'unavailable'>('idle');
const appliedPharmacySort = computed(() => effectivePharmacySort({ sort: pharmacySort.value, origin: geoOrigin.value }));
const lastUsedId = computed(() => lastUsedPharmacyId(pharmacyCatalogOpen.value));

/** Proximité : position demandée au choix de ce tri ; refusée, la liste reste triée par arrondissement. */
function selectPharmacySort(next: PharmacyCatalogSort) {
  pharmacySort.value = next;
  if (next !== 'distance' || geoOrigin.value || geoStatus.value === 'loading') return;
  if (typeof navigator === 'undefined' || !navigator.geolocation) {
    geoStatus.value = 'unavailable';
    return;
  }
  geoStatus.value = 'loading';
  navigator.geolocation.getCurrentPosition(
    (pos) => {
      geoOrigin.value = { lat: pos.coords.latitude, lng: pos.coords.longitude };
      geoStatus.value = 'granted';
    },
    (err) => {
      geoStatus.value = err.code === err.PERMISSION_DENIED ? 'denied' : 'unavailable';
    },
    { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 },
  );
}

const pharmacySortNotice = computed(() => {
  if (pharmacySort.value !== 'distance') return null;
  if (geoStatus.value === 'loading') return 'Recherche de votre position…';
  if (geoStatus.value === 'denied') {
    return 'Localisation refusée : pharmacies triées par arrondissement. Autorisez-la dans votre navigateur pour trier par proximité.';
  }
  if (geoStatus.value === 'unavailable') return 'Position indisponible : pharmacies triées par arrondissement.';
  return null;
});

function pharmacyMeta(pharmacy: PharmacyCatalogRow): string | null {
  const parts = [
    pharmacy.id === lastUsedId.value ? 'Dernière utilisée' : null,
    appliedPharmacySort.value === 'distance' ? formatPharmacyDistance(pharmacyDistanceKm(pharmacy, geoOrigin.value)) : null,
  ].filter(Boolean);
  return parts.length ? parts.join(' · ') : null;
}

/** Nom de l'officine du pharmacien connecté (si elle figure au catalogue). */
const ownPharmacyName = computed(() => {
  if (!isOwnPharmacy.value) return '';
  const ownId = selfUserId();
  const own = pharmacyCatalogOpen.value.find((pharmacy) => pharmacy.id === ownId);
  return own?.display_name?.trim() || '';
});

const pharmacySplit = computed(() => {
  const ownId = isOwnPharmacy.value ? selfUserId() : '';
  const sorted = sortPharmacyCatalog(pharmacyCatalogOpen.value, {
    sort: pharmacySort.value,
    origin: geoOrigin.value,
    postalCode: postalCode.value,
  });
  return splitPharmacyCatalog(withOwnPharmacyOption(sorted, ownId), ownId, pinnedPharmacyId);
});

watch(desiredDate, () => {
  if (isOwnPharmacy.value || pharmacyId.value === '' || pharmacyId.value === pinnedPharmacyId) return;
  if (visiblePharmacyOptions.value.some((option) => option.value === pharmacyId.value)) return;
  pharmacyId.value = pharmacySplit.value.preferred[0]?.id ?? '';
});

const pinnedPharmacyMissing = computed(() => (
  pinnedPharmacyId !== ''
  && !isOwnPharmacy.value
  && !pharmaciesLoading.value
  && !pharmacyCatalog.value.some((item) => item.id === pinnedPharmacyId)
));

const visiblePharmacyRows = computed(() => {
  // Recherche par nom : sur tout le catalogue ouvert ce jour-là, sans accents ni casse.
  if (pharmacySearch.value.trim()) {
    return filterPharmaciesByName([...pharmacySplit.value.preferred, ...pharmacySplit.value.others], pharmacySearch.value);
  }
  if (pharmacySplit.value.preferred.length > 0 && !showOtherPharmacies.value) {
    return pharmacySplit.value.preferred;
  }
  return [...pharmacySplit.value.preferred, ...pharmacySplit.value.others];
});

const visiblePharmacyOptions = computed(() => {
  return visiblePharmacyRows.value.map((pharmacy) => ({
    value: pharmacy.id,
    label: `${pharmacy.display_name}${pharmacy.postal_code ? ` (${pharmacy.postal_code})` : ''}${pharmacy.is_favorite ? ' ★' : ''}`,
  }));
});

const otherPharmacyCount = computed(() => (
  pharmacySplit.value.preferred.length > 0 && !pharmacySearch.value.trim() ? pharmacySplit.value.others.length : 0
));

const favoritePendingId = ref<string | null>(null);

/** Étoile : favori du demandeur (même API que le mobile) ; les favorites remontent dans les pharmacies proposées. */
async function toggleFavorite(pharmacy: PharmacyCatalogRow) {
  if (favoritePendingId.value) return;
  const wasFavorite = pharmacy.is_favorite === true;
  favoritePendingId.value = pharmacy.id;
  try {
    const res = (await apiFetch(`/pharmacy-favorites/${encodeURIComponent(pharmacy.id)}`, {
      method: wasFavorite ? 'DELETE' : 'PUT',
    })) as { success?: boolean; error?: string };
    if (!res?.success) throw new Error(res?.error || 'La mise à jour du favori a échoué.');
    pharmacyCatalog.value = pharmacyCatalog.value.map((item) =>
      item.id === pharmacy.id ? { ...item, is_favorite: !wasFavorite } : item,
    );
    // Une pharmacie retirée des favoris reste visible (sinon elle disparaîtrait dans « autres pharmacies »).
    if (wasFavorite) showOtherPharmacies.value = true;
  } catch (e: unknown) {
    toast.add({
      title: 'Favori',
      description: e instanceof Error ? e.message : 'La mise à jour du favori a échoué.',
      color: 'error',
    });
  } finally {
    favoritePendingId.value = null;
  }
}

function choosePharmacy(id: string) {
  pharmacyTouched.value = true;
  pharmacyId.value = id;
}

/** Mode de retrait proposé par la pharmacie du QR (sinon elle serait filtrée du catalogue). */
async function applyPinnedPharmacyMode() {
  if (!pinnedPharmacyId) return;
  try {
    const profile = await fetchPharmacyProfile(pinnedPharmacyId);
    pinnedPharmacyName.value = profile.display_name;
    if (!profile.accepts_click_collect && profile.accepts_home_delivery) {
      fulfillmentMode.value = 'home_delivery';
    }
  } catch (cause) {
    console.warn('[pharmacie] fiche QR', cause);
  }
}

function openPharmacyProfile() {
  profileOpen.value = true;
}

function revealOtherPharmacies() {
  showOtherPharmacies.value = true;
}

function patientLabel(item: StaffHubPatientItem): string {
  return `${item.first_name} ${item.last_name}`.trim();
}

function selectPatient(item: StaffHubPatientItem) {
  selectedPatientId.value = item.patient_id;
  selectedPatientLabel.value = patientLabel(item);
}

function toggleDoc(id: string, checked: boolean | 'indeterminate') {
  if (checked === true) {
    if (totalPrescriptionCount.value >= 10) {
      toast.add({ title: 'Dix ordonnances maximum', color: 'warning' });
      return;
    }
    if (!selectedDocIds.value.includes(id)) {
      selectedDocIds.value = [...selectedDocIds.value, id];
    }
  } else {
    selectedDocIds.value = selectedDocIds.value.filter((x) => x !== id);
  }
}

function pendingFileKey(file: File, index: number): string {
  return `${file.name}-${file.size}-${file.lastModified}-${index}`;
}

function removePendingFile(index: number) {
  pendingFiles.value = pendingFiles.value.filter((_, i) => i !== index);
}

function openOrdonnancePicker() {
  if (!selectedPatientId.value) {
    toast.add({ title: 'Sélectionnez d’abord un patient', color: 'warning' });
    return;
  }
  fileInputRef.value?.click();
}

function onOrdonnanceFilesChange(event: Event) {
  const input = event.target as HTMLInputElement;
  const files = Array.from(input.files ?? []);
  input.value = '';
  if (files.length === 0) return;

  const next = [...pendingFiles.value];
  for (const file of files) {
    if (next.length + selectedDocIds.value.length >= 10) {
      toast.add({ title: 'Dix pages maximum', color: 'warning' });
      break;
    }
    if (!isAllowedMedicalDocumentFile(file, 'ordonnance')) {
      toast.add({ title: medicalDocumentFormatError('ordonnance'), color: 'warning' });
      continue;
    }
    if (isMedicalDocumentTooLarge(file)) {
      toast.add({ title: 'Fichier trop volumineux (25 Mo max)', color: 'warning' });
      continue;
    }
    next.push(file);
  }
  pendingFiles.value = next;
}

async function uploadPendingOrdonnances(patientId: string): Promise<string[]> {
  const ids: string[] = [];
  for (const file of pendingFiles.value) {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('document_type', 'ordonnance');
    formData.append('patient_id', patientId);
    const res = (await apiFetch('/medical-documents', {
      method: 'POST',
      body: formData,
    })) as { success?: boolean; data?: { id?: string }; error?: string };
    const id = res.data?.id ? String(res.data.id) : '';
    if (!res.success || !id) {
      throw new Error(res.error || 'Upload ordonnance échoué');
    }
    ids.push(id);
  }
  return ids;
}


/** Admin : annuaire patients (recherche indexée sur toute la base) — le hub `/search` est réservé aux soignants. */
async function fetchAdminPatientItems(q: string): Promise<StaffHubPatientItem[]> {
  const params = new URLSearchParams({ role: 'patient', limit: '30', page: '1' });
  if (q.trim()) params.set('search', q.trim());
  const response = await apiFetch(`/users?${params.toString()}`, { method: 'GET' });
  const rows = Array.isArray(response?.data) ? response.data : [];
  return rows.map((row: Record<string, unknown>) => ({
    kind: 'patient' as const,
    id: String(row.id),
    patient_id: String(row.id),
    first_name: String(row.first_name ?? ''),
    last_name: String(row.last_name ?? ''),
    email: typeof row.email_display === 'string' ? undefined : (row.email as string | undefined),
    phone: (row.phone as string | null | undefined) ?? null,
  }));
}

async function loadPatients() {
  const request = ++patientsRequest;
  patientsLoading.value = true;
  try {
    const items = user.value?.role === 'super_admin'
      ? await fetchAdminPatientItems(debouncedPatientSearch.value)
      : ((await fetchStaffPatientHubSearch(debouncedPatientSearch.value, 30)).items ?? [])
          .filter((i): i is StaffHubPatientItem => i.kind === 'patient');
    if (request === patientsRequest) patientItems.value = items;
  } catch {
    if (request === patientsRequest) patientItems.value = [];
  } finally {
    if (request === patientsRequest) patientsLoading.value = false;
  }
}

async function loadPharmacies() {
  pharmaciesLoading.value = true;
  try {
    const items = await fetchPharmacies(
      postalCode.value,
      fulfillmentMode.value,
      selectedPatientId.value,
      pinnedPharmacyId,
    );
    pharmacyCatalog.value = items;
    const ownId = isOwnPharmacy.value ? selfUserId() : '';
    if (ownId) {
      pharmacyId.value = ownId;
      return;
    }
    if (pinnedPharmacyId && !pharmacyTouched.value && items.some((item) => item.id === pinnedPharmacyId)) {
      pharmacyId.value = pinnedPharmacyId;
      return;
    }
    // Rappel : la dernière pharmacie utilisée (ouverte ce jour-là), sinon celle du patient.
    const recentId = lastUsedPharmacyId(pharmacyCatalogOpen.value);
    const patientPharmacy = pharmacyCatalogOpen.value.find((item) => item.id === recentId)
      ?? pharmacyCatalogOpen.value.find((item) => item.is_patient_pharmacy === true);
    if (patientPharmacy && (pharmacyId.value === '' || pharmacyId.value === ownId)) {
      pharmacyId.value = patientPharmacy.id;
      return;
    }
    const visibleIds = new Set(visiblePharmacyOptions.value.map((option) => option.value));
    if (pharmacyId.value && visibleIds.has(pharmacyId.value)) return;
    const preferred = pharmacySplit.value.preferred[0];
    pharmacyId.value = preferred?.id ?? '';
  } catch (e: unknown) {
    pharmacyCatalog.value = [];
    if (!visiblePharmacyOptions.value.some((option) => option.value === pharmacyId.value)) {
      pharmacyId.value = pharmacySplit.value.preferred[0]?.id ?? '';
    }
    toast.add({
      title: 'Pharmacies',
      description: e instanceof Error ? e.message : 'Catalogue indisponible',
      color: 'error',
    });
  } finally {
    pharmaciesLoading.value = false;
  }
}

async function loadDocuments(patientId: string) {
  docsLoading.value = true;
  try {
    const res = (await apiFetch(`/patient-documents?user_id=${encodeURIComponent(patientId)}`, {
      method: 'GET',
    })) as { success?: boolean; data?: Array<{ document_type?: string; medical_document_id?: string; file_name?: string }> };
    const docs = (res.data ?? []).filter(
      (d) => d.medical_document_id && d.document_type === 'ordonnance',
    );
    ordonnanceOptions.value = docs.map((d) => ({
      value: String(d.medical_document_id),
      label: d.file_name || `Ordonnance ${String(d.medical_document_id).slice(0, 8)}…`,
    }));
  } catch {
    ordonnanceOptions.value = [];
  } finally {
    docsLoading.value = false;
  }
}

async function loadCoverage() {
  const patientId = selectedPatientId.value;
  coverageTypes.value = new Set();
  coverageAvailable.value = false;
  if (!patientId) return;
  const qs = new URLSearchParams({ user_id: patientId });
  if (beneficiaryRelativeId.value) qs.set('relative_id', beneficiaryRelativeId.value);
  try {
    const res = (await apiFetch(`/patient-documents?${qs.toString()}`, { method: 'GET' })) as {
      success?: boolean;
      data?: Array<{ document_type?: string }>;
    };
    if (!res.success || patientId !== selectedPatientId.value) return;
    coverageTypes.value = new Set((res.data ?? []).map((d) => d.document_type ?? ''));
    coverageAvailable.value = true;
  } catch (cause) {
    // Dossier hors périmètre (ex. pharmacie qui prépare elle-même) : pas de rubrique.
    console.warn('[pharmacie] documents de couverture', cause);
  }
}

watch([selectedPatientId, beneficiaryRelativeId], () => {
  void loadCoverage();
}, { immediate: true });

function openCoveragePicker(type: CoverageType) {
  coveragePickType.value = type;
  coverageInputRef.value?.click();
}

async function onCoverageFileChange(event: Event) {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  input.value = '';
  const type = coveragePickType.value;
  if (!file || !type || !selectedPatientId.value) return;
  if (!isAllowedMedicalDocumentFile(file, type)) {
    toast.add({ title: medicalDocumentFormatError(type), color: 'warning' });
    return;
  }
  if (isMedicalDocumentTooLarge(file)) {
    toast.add({ title: 'Fichier trop volumineux (25 Mo max)', color: 'warning' });
    return;
  }
  coverageUploading.value = type;
  try {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('document_type', type);
    formData.append('user_id', selectedPatientId.value);
    if (beneficiaryRelativeId.value) formData.append('relative_id', beneficiaryRelativeId.value);
    const res = (await apiFetch('/patient-documents/upload', { method: 'POST', body: formData })) as {
      success?: boolean;
      error?: string;
    };
    if (!res.success) throw new Error(res.error || 'Le document n’a pas été enregistré.');
    coverageTypes.value = new Set([...coverageTypes.value, type]);
    toast.add({ title: 'Ajouté à la fiche patient', color: 'success' });
  } catch (e: unknown) {
    toast.add({
      title: 'Erreur',
      description: e instanceof Error ? e.message : 'Envoi impossible',
      color: 'error',
    });
  } finally {
    coverageUploading.value = null;
  }
}

async function submit() {
  if (!selectedPatientId.value) {
    toast.add({ title: 'Patient requis', color: 'warning' });
    return;
  }
  if (!pharmacyId.value) {
    toast.add({ title: 'Pharmacie requise', color: 'warning' });
    return;
  }
  if (!desiredDate.value) {
    toast.add({ title: 'Date souhaitée requise', color: 'warning' });
    return;
  }
  if (fulfillmentMode.value === 'home_delivery' && !deliveryAddress.value.trim()) {
    toast.add({ title: 'Adresse de livraison requise', color: 'warning' });
    return;
  }
  submitting.value = true;
  try {
    const uploadedIds = await uploadPendingOrdonnances(selectedPatientId.value);
    const order = await createOrder({
      patient_id: selectedPatientId.value,
      relative_id: forSelf.value && selfRelativeId.value ? selfRelativeId.value : null,
      pharmacy_id: pharmacyId.value,
      fulfillment_mode: fulfillmentMode.value,
      desired_fulfillment_date: desiredDate.value,
      delivery_address: fulfillmentMode.value === 'home_delivery'
        ? { formatted_address: deliveryAddress.value.trim(), label: deliveryAddress.value.trim() }
        : null,
      prescription_document_ids: [...selectedDocIds.value, ...uploadedIds],
      requester_comment: comment.value.trim() || null,
      ...(props.utmQr?.trim() ? { utm_qr: props.utmQr.trim() } : {}),
    });
    toast.add({ title: 'Commande créée', color: 'success' });
    await router.push(props.redirectToList ? props.roleBase : `${props.roleBase}/${order.id}`);
  } catch (e: unknown) {
    toast.add({
      title: 'Erreur',
      description: e instanceof Error ? e.message : 'Création impossible',
      color: 'error',
    });
  } finally {
    submitting.value = false;
  }
}

watch(
  () => selfUserId(),
  (id) => {
    if (!forSelf.value || !id) return;
    selectedPatientId.value = id;
    selectedPatientLabel.value = 'Moi';
  },
  { immediate: true },
);

onMounted(() => {
  void fetchModuleFlags().catch(() => {});
  if (forSelf.value) {
    void apiFetch('/patient-relatives', { method: 'GET' }).then((response) => {
      const data = (response as { data?: Array<{ id: string; first_name?: string; last_name?: string }> }).data;
      selfRelatives.value = Array.isArray(data) ? data : [];
    }).catch((cause) => {
      console.warn('[pharmacie] proches', cause);
    });
  }
  void loadPharmacies();
  void applyPinnedPharmacyMode();
  if (selectedPatientId.value) void loadDocuments(selectedPatientId.value);
});
</script>
