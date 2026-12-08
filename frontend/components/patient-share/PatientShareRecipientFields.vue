<template>
  <div class="space-y-3">
    <div class="grid gap-3 sm:grid-cols-2">
      <UFormField label="Prénom" required>
        <UInput v-model="model.first_name" autocomplete="off" class="w-full" />
      </UFormField>
      <UFormField label="Nom" required>
        <UInput v-model="model.last_name" autocomplete="off" class="w-full" />
      </UFormField>
    </div>
    <UFormField label="Profession" required>
      <USelect v-model="model.profession" :items="professionItems" value-key="value" placeholder="Choisir" class="w-full" />
    </UFormField>
    <UFormField label="Téléphone portable" required hint="Numéro français">
      <UInput v-model="model.phone" type="tel" inputmode="tel" autocomplete="off" placeholder="06 12 34 56 78" class="w-full" @blur="lookup" />
    </UFormField>
    <UAlert
      v-if="match"
      color="primary"
      variant="subtle"
      icon="i-lucide-user-check"
      :title="`${match.label} est inscrit(e) sur Cary`"
      description="Envoyer dans Cary : une notification lui est adressée, sans lien à transmettre."
    >
      <template #actions>
        <UCheckbox v-model="useInApp" label="Envoyer dans Cary" />
      </template>
    </UAlert>
  </div>
</template>

<script setup lang="ts">
import { PATIENT_SHARE_PROFESSIONS } from '@oneandlab/shared-constants';
import { apiFetch } from '~/utils/api';

export type ShareRecipientForm = {
  first_name: string;
  last_name: string;
  profession: string;
  phone: string;
  recipient_profile_id: string | null;
};

const model = defineModel<ShareRecipientForm>({ required: true });
const professionItems = PATIENT_SHARE_PROFESSIONS.map((p) => ({ label: p.label, value: p.value as string }));
const match = ref<{ id: string; label: string } | null>(null);
const useInApp = ref(true);
let lastLookup = '';

async function lookup() {
  const digits = model.value.phone.replace(/\D/g, '');
  if (digits.length < 10 || digits === lastLookup) return;
  lastLookup = digits;
  try {
    const res = await apiFetch('/shares/lookup', { method: 'POST', body: { phone: digits } });
    match.value = (res.data as { id: string; label: string } | null) ?? null;
  } catch {
    match.value = null;
  }
}

watch([match, useInApp], () => {
  model.value.recipient_profile_id = match.value && useInApp.value ? match.value.id : null;
});
watch(
  () => model.value.phone,
  (phone) => {
    if (phone.replace(/\D/g, '') !== lastLookup) match.value = null;
  },
);
</script>
