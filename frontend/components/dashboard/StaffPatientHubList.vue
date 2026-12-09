<template>
  <ul class="divide-y divide-line dark:divide-gray-800" role="list">
    <li v-for="item in items" :key="item.id">
      <button
        type="button"
        class="flex w-full min-w-0 items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-mist/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-900 dark:hover:bg-white/[0.03]"
        @click="emit('select', item)"
      >
        <!-- Initiales pour une personne, pictogramme pour un document ou un échange. -->
        <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-full bg-mist font-display text-[13px] font-bold text-ink" aria-hidden="true">
          <img v-if="item.kind === 'patient' && item.profile_image_url" :src="item.profile_image_url" alt="" class="size-full object-cover" />
          <template v-else-if="initialsFor(item)">{{ initialsFor(item) }}</template>
          <UIcon v-else :name="iconFor(item)" class="size-[18px] text-ink-soft" />
        </span>
        <div class="min-w-0 flex-1">
          <p class="truncate font-display text-[15px] font-bold text-ink dark:text-white">
            {{ titleFor(item) }}
            <span v-if="item.kind === 'patient' && ageLabel(item)" class="font-sans text-[13px] font-normal text-ink-soft"> · {{ ageLabel(item) }}</span>
          </p>
          <p class="line-clamp-1 text-[13px] text-ink-soft">{{ subtitleFor(item) }}</p>
        </div>
        <UIcon name="i-lucide-chevron-right" class="size-4 shrink-0 text-ink-faint" aria-hidden="true" />
      </button>
    </li>
  </ul>
</template>

<script setup lang="ts">
import type { StaffHubSearchItem } from '@oneandlab/shared-types';
import { ageFromBirthDate } from '@oneandlab/shared-utils';

defineProps<{
  items: StaffHubSearchItem[];
}>();

const emit = defineEmits<{
  select: [item: StaffHubSearchItem];
}>();

function initialsFor(item: StaffHubSearchItem): string {
  if (item.kind !== 'patient' && item.kind !== 'relative') return '';
  const words = titleFor(item).split(/\s+/).filter((w) => /^\p{L}/u.test(w));
  return words.slice(0, 2).map((w) => w[0]!.toUpperCase()).join('');
}

function iconFor(item: StaffHubSearchItem): string {
  if (item.kind === 'relative') return 'i-lucide-users';
  if (item.kind === 'document') return 'i-lucide-file-text';
  if (item.kind === 'exchange') return 'i-lucide-message-circle';
  return 'i-lucide-user';
}

function titleFor(item: StaffHubSearchItem): string {
  if (item.kind === 'patient') {
    const name = [item.first_name, item.last_name].filter(Boolean).join(' ').trim();
    return name || 'Patient';
  }
  if (item.kind === 'relative') return item.relative_name || 'Proche';
  if (item.kind === 'document') return item.title;
  return item.patient_name;
}

function subtitleFor(item: StaffHubSearchItem): string {
  if (item.kind === 'patient') return item.shared_by ? `Partagé par ${item.shared_by}` : item.subtitle?.trim() || 'Patient';
  if (item.kind === 'relative') return item.subtitle?.trim() || `Proche de ${item.patient_name}`;
  if (item.kind === 'document') return item.subtitle?.trim() || item.patient_name;
  const msg = item.last_message?.trim();
  return msg ? `${item.counterpart_name} · ${msg}` : item.counterpart_name;
}

function ageLabel(item: StaffHubSearchItem): string | null {
  if (item.kind !== 'patient' || !item.birth_date) return null;
  const age = ageFromBirthDate(item.birth_date);
  return age != null ? `${age} ans` : null;
}
</script>
