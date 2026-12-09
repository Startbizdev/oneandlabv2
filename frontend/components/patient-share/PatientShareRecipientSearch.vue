<template>
  <div class="space-y-3">
    <div v-if="model" class="flex items-center gap-3 rounded-lg bg-primary-50 p-3 dark:bg-primary-950/40">
      <UIcon name="i-lucide-user-check" class="h-5 w-5 shrink-0 text-primary-600" />
      <div class="min-w-0 flex-1">
        <p class="text-sm font-medium text-ink">{{ model.label }}</p>
        <p class="text-xs text-ink-soft">{{ details(model) }} · notification dans Cary, aucun lien à transmettre</p>
      </div>
      <UButton size="xs" variant="ghost" label="Changer" @click="() => { model = null }" />
    </div>
    <template v-else>
      <div class="grid gap-3 sm:grid-cols-2">
        <UFormField label="Nom ou prénom">
          <UInput v-model="query" autocomplete="off" placeholder="Ex. Benoit" class="w-full" />
        </UFormField>
        <UFormField label="Profession">
          <USelect v-model="profession" :items="professionItems" value-key="value" class="w-full" />
        </UFormField>
      </div>
      <p v-if="!enabled" class="text-xs text-ink-soft">Tapez au moins 2 lettres, ou choisissez une profession.</p>
      <p v-else-if="loading" class="text-sm text-ink-soft">Recherche…</p>
      <p v-else-if="error" class="text-sm text-error">{{ error }}</p>
      <p v-else-if="results.length === 0" class="text-sm text-ink-soft">
        Aucun professionnel trouvé. Choisissez « Par téléphone » pour l’inviter par WhatsApp.
      </p>
      <ul v-else class="divide-y divide-gray-100 rounded-lg border border-gray-100 dark:divide-gray-800 dark:border-gray-800">
        <li v-for="r in results" :key="r.id">
          <button type="button" class="w-full px-3 py-2 text-left hover:bg-gray-50 dark:hover:bg-gray-800" @click="() => { model = r }">
            <p class="text-sm text-ink">{{ r.label }}</p>
            <p class="text-xs text-ink-soft">{{ details(r) }}</p>
          </button>
        </li>
      </ul>
    </template>
  </div>
</template>

<script setup lang="ts">
import { PATIENT_SHARE_PROFESSIONS, type PatientShareRecipientResult } from '@oneandlab/shared-constants';
import { apiFetch } from '~/utils/api';

/** Professionnel inscrit cherché par nom, prénom et/ou profession (la saisie part dans le corps, pas dans l'URL). */
const model = defineModel<PatientShareRecipientResult | null>({ required: true });
const professionItems = [{ label: 'Toutes', value: 'all' }, ...PATIENT_SHARE_PROFESSIONS.map((p) => ({ label: p.label, value: p.value as string }))];
const query = ref('');
const profession = ref('all');
const results = ref<PatientShareRecipientResult[]>([]);
const loading = ref(false);
const error = ref<string | null>(null);
const enabled = computed(() => query.value.trim().length >= 2 || profession.value !== 'all');
let timer: ReturnType<typeof setTimeout> | null = null;
let request = 0;

function details(r: PatientShareRecipientResult): string {
  return [r.profession_label, r.city].filter(Boolean).join(' · ');
}

async function search() {
  const current = ++request;
  loading.value = true;
  error.value = null;
  try {
    const res = await apiFetch('/shares/search', {
      method: 'POST',
      body: { query: query.value.trim(), profession: profession.value === 'all' ? '' : profession.value },
    });
    if (current === request) results.value = (res.data as PatientShareRecipientResult[]) ?? [];
  } catch (e) {
    if (current === request) error.value = e instanceof Error ? e.message : 'Recherche indisponible.';
  } finally {
    if (current === request) loading.value = false;
  }
}

watch([query, profession], () => {
  if (timer) clearTimeout(timer);
  if (!enabled.value) {
    results.value = [];
    return;
  }
  timer = setTimeout(() => void search(), 350);
});
onBeforeUnmount(() => {
  if (timer) clearTimeout(timer);
});
</script>
