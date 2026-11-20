<template>
  <UCard
    v-if="loadError || phones.length || editable"
    id="patient-phones"
    class="overflow-hidden ring-1 ring-default/60"
  >
    <template #header>
      <div class="flex items-center justify-between gap-2">
        <h2 class="flex items-center gap-2 text-lg font-normal">
          <UIcon name="i-lucide-phone" class="size-5 shrink-0 text-primary" />
          Autres numéros
        </h2>
        <UButton
          v-if="editable && !loadError && !adding"
          size="sm"
          icon="i-lucide-plus"
          @click="startAdd"
        >
          Ajouter
        </UButton>
      </div>
    </template>

    <div v-if="loading && !phones.length" class="flex justify-center py-6">
      <UIcon name="i-lucide-loader-2" class="size-6 animate-spin text-primary" />
    </div>

    <UAlert
      v-else-if="loadError"
      color="error"
      variant="soft"
      title="Numéros indisponibles"
      :description="loadError"
    >
      <template #actions><UButton variant="outline" color="neutral" @click="load">Réessayer</UButton></template>
    </UAlert>

    <div v-else class="space-y-3">
      <p v-if="!phones.length && !adding" class="text-sm text-muted">
        Ajoutez le numéro d'un proche, d'un aidant ou un fixe pour joindre le patient.
      </p>

      <ul v-if="phones.length" class="divide-y divide-default/60">
        <li v-for="entry in phones" :key="entry.id" class="flex items-center justify-between gap-3 py-2">
          <a :href="`tel:${entry.phone.replace(/\s/g, '')}`" class="min-w-0 hover:underline">
            <span class="block font-medium text-default">{{ formatFrenchPhoneDisplay(entry.phone) }}</span>
            <span class="block text-xs text-muted">{{ labelFr(entry.label) }}</span>
          </a>
          <template v-if="editable">
            <div v-if="confirmDeleteId === entry.id" class="flex shrink-0 items-center gap-1">
              <UButton size="xs" color="error" :loading="deletingId === entry.id" @click="remove(entry)">
                Supprimer
              </UButton>
              <UButton size="xs" variant="ghost" color="neutral" :disabled="deletingId === entry.id" @click="() => { confirmDeleteId = null }">
                Annuler
              </UButton>
            </div>
            <UButton
              v-else
              size="sm"
              variant="ghost"
              color="neutral"
              icon="i-lucide-trash-2"
              :aria-label="`Supprimer le numéro ${labelFr(entry.label)}`"
              @click="() => { confirmDeleteId = entry.id }"
            />
          </template>
        </li>
      </ul>

      <form v-if="adding" class="space-y-3 rounded-xl border border-default/60 p-3" @submit.prevent="add">
        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Type de numéro">
          <UButton
            v-for="item in PATIENT_PHONE_LABELS"
            :key="item.value"
            type="button"
            size="sm"
            :color="newLabel === item.value ? 'primary' : 'neutral'"
            :variant="newLabel === item.value ? 'solid' : 'outline'"
            role="radio"
            :aria-checked="newLabel === item.value"
            @click="() => { newLabel = item.value }"
          >
            {{ item.label_fr }}
          </UButton>
        </div>
        <UFormField label="Numéro" :error="formError ?? undefined">
          <UInput
            v-model="newPhone"
            type="tel"
            autocomplete="tel"
            placeholder="06 12 34 56 78"
            size="lg"
            class="w-full"
            @update:model-value="formError = null"
          />
        </UFormField>
        <div class="flex justify-end gap-2">
          <UButton type="button" variant="ghost" color="neutral" :disabled="saving" @click="() => { adding = false }">Annuler</UButton>
          <UButton type="submit" :loading="saving">Ajouter</UButton>
        </div>
      </form>

      <p v-if="actionError" class="text-sm text-error" role="alert">{{ actionError }}</p>
    </div>
  </UCard>
</template>

<script setup lang="ts">
import { PATIENT_PHONE_LABELS, type PatientPhone, type PatientPhoneLabel } from '@oneandlab/shared-types';
import { formatFrenchPhoneDisplay } from '@oneandlab/shared-utils';
import { apiFetch } from '~/utils/api';

/** Numéros en plus du téléphone principal (même API que l'app mobile) : appel au clic, ajout et suppression. */
const props = defineProps<{ patientId: string; editable: boolean }>();

const phones = ref<PatientPhone[]>([]);
const loading = ref(false);
const loadError = ref<string | null>(null);
const actionError = ref<string | null>(null);
const adding = ref(false);
const newLabel = ref<PatientPhoneLabel>('mobile');
const newPhone = ref('');
const formError = ref<string | null>(null);
const saving = ref(false);
const confirmDeleteId = ref<string | null>(null);
const deletingId = ref<string | null>(null);

const basePath = computed(() => `/patients/${encodeURIComponent(props.patientId)}/phones`);

function labelFr(label: PatientPhoneLabel): string {
  return PATIENT_PHONE_LABELS.find((item) => item.value === label)?.label_fr ?? 'Autre';
}

function errorMessage(e: unknown, fallback: string): string {
  return e instanceof Error && e.message ? e.message : fallback;
}

async function load() {
  if (!props.patientId) return;
  loading.value = true;
  loadError.value = null;
  try {
    const res = await apiFetch<{ success: boolean; data?: PatientPhone[]; error?: string }>(basePath.value);
    if (!res.success || !res.data) throw new Error(res.error ?? 'Numéros indisponibles');
    phones.value = res.data;
  } catch (e) {
    loadError.value = errorMessage(e, 'Numéros indisponibles');
  } finally {
    loading.value = false;
  }
}

function startAdd() {
  newLabel.value = 'mobile';
  newPhone.value = '';
  formError.value = null;
  actionError.value = null;
  adding.value = true;
}

async function add() {
  if (!newPhone.value.trim()) {
    formError.value = 'Saisissez un numéro.';
    return;
  }
  saving.value = true;
  actionError.value = null;
  try {
    const res = await apiFetch<{ success: boolean; data?: PatientPhone; error?: string }>(basePath.value, {
      method: 'POST',
      body: { label: newLabel.value, phone: newPhone.value.trim() },
    });
    if (!res.success || !res.data) throw new Error(res.error ?? 'Ajout du numéro impossible');
    phones.value = [...phones.value, res.data];
    adding.value = false;
  } catch (e) {
    formError.value = errorMessage(e, 'Ajout du numéro impossible');
  } finally {
    saving.value = false;
  }
}

async function remove(entry: PatientPhone) {
  deletingId.value = entry.id;
  actionError.value = null;
  try {
    const res = await apiFetch<{ success: boolean; error?: string }>(
      `${basePath.value}?phone_id=${encodeURIComponent(entry.id)}`,
      { method: 'DELETE' },
    );
    if (!res.success) throw new Error(res.error ?? 'Suppression du numéro impossible');
    phones.value = phones.value.filter((p) => p.id !== entry.id);
    confirmDeleteId.value = null;
  } catch (e) {
    actionError.value = errorMessage(e, 'Suppression du numéro impossible');
  } finally {
    deletingId.value = null;
  }
}

watch(() => props.patientId, () => {
  phones.value = [];
  adding.value = false;
  void load();
}, { immediate: true });
</script>
