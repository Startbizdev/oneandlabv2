<template>
  <!-- Discret par défaut : résumé puis labos qui reçoivent ; seule une alerte (labo bloqué) prend la couleur d'attention. -->
  <div class="min-w-0 space-y-0.5 text-[13px]">
    <p class="flex items-center gap-1.5" :class="status.tone === 'warning' ? 'font-medium text-warning-700 dark:text-warning-400' : 'text-ink-soft'">
      <UIcon v-if="status.tone === 'warning'" name="i-lucide-triangle-alert" class="size-3.5 shrink-0" aria-hidden="true" />
      <span>{{ status.label }}</span>
    </p>
    <p v-if="receivingNames.length" class="break-words text-ink-faint">{{ receivingNames.join(', ') }}</p>
    <ul v-if="status.blocked.length" class="space-y-0.5 text-ink-soft">
      <li v-for="item in status.blocked" :key="item.id" class="break-words">
        {{ item.label }} : {{ item.reason }}
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { brandLabStatus, labBlockReason, type LabAccountOption } from '~/utils/lab-brand-admin';

const props = defineProps<{
  labIds: readonly string[];
  labsById: ReadonlyMap<string, LabAccountOption>;
}>();

const status = computed(() => brandLabStatus(props.labIds, props.labsById));

const receivingNames = computed(() =>
  props.labIds
    .map(id => props.labsById.get(id))
    .filter((lab): lab is LabAccountOption => !!lab && labBlockReason(lab) === null)
    .map(lab => lab.label),
);
</script>
