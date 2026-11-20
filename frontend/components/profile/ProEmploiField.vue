<template>
  <div class="space-y-4 w-full">
    <UFormField :label="label" :name="name" :required="required" class="w-full">
      <USelectMenu
        v-model="selectValue"
        :items="proEmploiItems"
        value-key="value"
        :placeholder="placeholder"
        size="lg"
        class="w-full"
        by="value"
        :disabled="disabled"
      >
        <template #default>
          <span v-if="selectValue">{{ selectLabel }}</span>
          <span v-else class="text-dimmed">{{ placeholder }}</span>
        </template>
        <template #item-label="{ item }">
          <span class="block">{{ item.label }}</span>
          <span v-if="item.description" class="block text-xs text-muted">{{ item.description }}</span>
        </template>
      </USelectMenu>
    </UFormField>

    <UFormField
      v-if="selectValue === PRO_EMPLOI_OTHER"
      :label="customLabel"
      :name="`${name}_custom`"
      :required="required"
      class="w-full"
    >
        <UInput
        v-model="customValue"
        :placeholder="customPlaceholder"
        size="lg"
        class="w-full"
        maxlength="120"
        :disabled="disabled"
      />
    </UFormField>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import {
  PRO_EMPLOI_OTHER,
  PRO_SANTE_EMPLOIS,
  proEmploiCustomValue,
  proEmploiSelectValue,
  resolveProEmploiForSave,
} from '~/constants/proEmploi';

const model = defineModel<string>({ default: '' });

withDefaults(
  defineProps<{
    label?: string;
    name?: string;
    required?: boolean;
    placeholder?: string;
    customLabel?: string;
    customPlaceholder?: string;
    disabled?: boolean;
  }>(),
  {
    label: 'Profession (emploi)',
    name: 'emploi',
    required: false,
    placeholder: 'Rechercher votre profession…',
    customLabel: 'Précisez votre profession',
    customPlaceholder: 'Ex. : Podologue, Orthophoniste…',
    disabled: false,
  },
);

/** Précision affichée sous les professions dont le compte fonctionne différemment. */
const emploiHints: Partial<Record<string, string>> = {
  'Infirmier IPA': 'Compte infirmier : vous recevez aussi des demandes de soins',
  Pharmacien: 'Vous recevez les commandes pharmacie',
  [PRO_EMPLOI_OTHER]: 'Vous précisez votre profession',
};
const proEmploiItems: Array<{ label: string; value: string; description?: string }> = PRO_SANTE_EMPLOIS.map((item) => ({
  label: item.label,
  value: item.value,
  description: emploiHints[item.value],
}));
const selectValue = ref('');
const customValue = ref('');
const syncing = ref(false);

watch(
  () => model.value,
  (stored) => {
    syncing.value = true;
    selectValue.value = proEmploiSelectValue(stored);
    customValue.value = proEmploiCustomValue(stored);
    syncing.value = false;
  },
  { immediate: true },
);

watch([selectValue, customValue], () => {
  if (syncing.value) return;
  const next = resolveProEmploiForSave(selectValue.value, customValue.value);
  if (next !== model.value) {
    model.value = next;
  }
});

const selectLabel = computed(() => {
  if (selectValue.value === PRO_EMPLOI_OTHER && customValue.value.trim()) {
    return customValue.value.trim();
  }
  return selectValue.value;
});
</script>
