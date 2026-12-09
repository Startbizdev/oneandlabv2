<template>
  <UCard class="overflow-hidden" :ui="embedded ? EMBEDDED_CARD_UI : undefined">
    <template v-if="!embedded" #header>
      <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">
        Carnet de santé
      </h2>
    </template>

    <div v-if="loading" class="flex justify-center py-10">
      <UIcon name="i-lucide-loader-2" class="w-8 h-8 animate-spin text-primary" />
    </div>

    <UAlert
      v-else-if="error"
      color="error"
      variant="soft"
      title="Carnet inaccessible"
      :description="error"
    />

    <template v-else-if="recap">
      <!-- En-tête : avancement et origine des données, sans bandeau d'alerte (ce n'est pas une erreur). -->
      <div class="flex items-center gap-4 border-b border-line pb-4 dark:border-gray-800">
        <div class="relative flex size-12 shrink-0 items-center justify-center">
          <svg width="48" height="48" class="absolute inset-0 -rotate-90" aria-hidden="true">
            <circle cx="24" cy="24" r="20" fill="none" stroke="currentColor" stroke-width="4" class="text-mist dark:text-gray-800" />
            <circle
              cx="24"
              cy="24"
              r="20"
              fill="none"
              stroke="currentColor"
              stroke-width="4"
              :stroke-dasharray="`${smallRingCirc} ${smallRingCirc}`"
              :stroke-dashoffset="smallRingOffset"
              stroke-linecap="round"
              class="text-ink dark:text-white"
            />
          </svg>
          <span class="relative text-[12px] font-bold tabular-nums text-ink dark:text-white">{{ percent }}%</span>
        </div>
        <div class="min-w-0">
          <p class="text-sm font-semibold text-ink dark:text-white">{{ heroSubtitle }}</p>
          <p class="text-[13px] text-ink-soft">
            Déclaré par le patient · {{ editable ? 'vous pouvez compléter ou corriger' : 'à confirmer en consultation' }}
          </p>
        </div>
      </div>

      <PatientClinicalVitalsPanel
        v-if="clinicalVitals"
        class="mt-4"
        :patient-id="patientId"
        :context="clinicalVitalContext"
      />

      <div class="divide-y divide-line dark:divide-gray-800">
        <section
          v-for="section in recap.sections ?? []"
          :key="section.id"
          class="py-4 last:pb-0"
          :aria-label="section.label_fr"
        >
          <div class="mb-2 flex items-center justify-between gap-3">
            <h3 class="text-sm font-semibold text-ink dark:text-white">
              {{ section.label_fr }}
              <span class="ml-1.5 text-[13px] font-normal tabular-nums text-ink-faint">
                {{ sectionFilled(section) }}/{{ section.items.length }}
              </span>
            </h3>
            <UButton
              v-if="editable"
              color="neutral"
              variant="ghost"
              size="xs"
              :icon="sectionFilled(section) ? 'i-lucide-pencil' : 'i-lucide-plus'"
              :aria-label="`${sectionFilled(section) ? 'Modifier' : 'Compléter'} : ${section.label_fr}`"
              @click="openSection(section.id)"
            >
              {{ sectionFilled(section) ? 'Modifier' : 'Compléter' }}
            </UButton>
          </div>
          <dl class="grid grid-cols-1 gap-x-6 gap-y-1.5 sm:grid-cols-[minmax(0,15rem)_minmax(0,1fr)]">
            <template v-for="item in section.items" :key="item.key">
              <dt class="text-[13px] text-ink-soft sm:py-0.5">{{ item.label_fr }}</dt>
              <dd
                class="mb-2 text-sm sm:mb-0 sm:py-0.5"
                :class="isEmptyDisplay(item.display) ? 'text-ink-faint' : 'font-medium text-ink dark:text-white'"
              >
                <template v-if="isEmptyDisplay(item.display)">
                  —<span class="sr-only">{{ HEALTH_RECORD_EMPTY_LABEL }}</span>
                </template>
                <template v-else>{{ formatItemDisplay(item.display) }}</template>
              </dd>
            </template>
          </dl>
        </section>
      </div>

      <p v-if="recap.disclaimer_fr" class="mt-4 border-t border-line pt-3 text-[12px] text-ink-faint dark:border-gray-800">
        {{ recap.disclaimer_fr }}
      </p>
    </template>

    <PatientHealthRecordSectionModal
      v-if="editable"
      v-model:open="sectionModalOpen"
      :patient-id="patientId"
      :section-id="editSectionId"
      @saved="load"
    />
  </UCard>
</template>

<script setup lang="ts">
import { healthRecordStaffHeroSubtitle } from '~/utils/health-record-display';
import { apiFetch } from '~/utils/api';
import { EMBEDDED_CARD_UI } from '~/utils/embedded-card';
import PatientHealthRecordSectionModal from '~/components/dashboard/PatientHealthRecordSectionModal.vue';
import PatientClinicalVitalsPanel from '~/components/dashboard/PatientClinicalVitalsPanel.vue';
import type { ClinicalVitalContext } from '@oneandlab/shared-types';

const props = defineProps<{
  patientId: string;
  editable?: boolean;
  /** Afficher les constantes médicales (infirmier / pro). */
  clinicalVitals?: boolean;
  clinicalVitalContext?: ClinicalVitalContext;
  /** Dans un onglet de fiche : sans cadre ni titre. */
  embedded?: boolean;
}>();

interface HealthRecordRecap {
  completion?: { percent?: number; missing_count?: number };
  sections?: Array<{
    id: string;
    label_fr: string;
    items: Array<{ key: string; label_fr: string; display: string }>;
  }>;
  open_gaps?: Array<{ gap_key: string; label_fr: string }>;
  disclaimer_fr?: string;
}

const loading = ref(true);
const error = ref<string | null>(null);
const recap = ref<HealthRecordRecap | null>(null);
const sectionModalOpen = ref(false);
const editSectionId = ref<string | null>(null);

const HEALTH_RECORD_EMPTY_LABEL = 'Non renseigné';
/** Anneau compact de l'en-tête (rayon 20). */
const smallRingCirc = 2 * Math.PI * 20;
const smallRingOffset = computed(() => smallRingCirc * (1 - Math.min(100, Math.max(0, percent.value)) / 100));


const percent = computed(() => recap.value?.completion?.percent ?? 0);
const heroSubtitle = computed(() =>
  healthRecordStaffHeroSubtitle(
    percent.value,
    recap.value?.completion?.missing_count ?? 0,
  ),
);

function isEmptyDisplay(display: string | undefined): boolean {
  if (!display?.trim()) return true;
  return display === HEALTH_RECORD_EMPTY_LABEL || display === '—';
}

function formatItemDisplay(display: string | undefined): string {
  if (!display?.trim() || display === '—') return HEALTH_RECORD_EMPTY_LABEL;
  return display;
}

function sectionFilled(section: { items: Array<{ display: string }> }): number {
  return section.items.filter((item) => !isEmptyDisplay(item.display)).length;
}

function openSection(sectionId: string) {
  editSectionId.value = sectionId;
  sectionModalOpen.value = true;
}

async function load() {
  if (!props.patientId) return;
  loading.value = true;
  error.value = null;
  try {
    const res = await apiFetch<{ success: boolean; data?: HealthRecordRecap; error?: string }>(
      `/patients/${encodeURIComponent(props.patientId)}/health-record`,
    );
    if (!res.success || !res.data) {
      throw new Error(res.error ?? 'Carnet indisponible');
    }
    recap.value = res.data;
  } catch (e) {
    recap.value = null;
    error.value = 'Le carnet de santé n’a pas pu être chargé. Réessayez dans un instant.';
  } finally {
    loading.value = false;
  }
}

watch(
  () => props.patientId,
  () => {
    void load();
  },
  { immediate: true },
);
</script>
