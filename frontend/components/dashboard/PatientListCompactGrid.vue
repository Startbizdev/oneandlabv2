<template>
  <!-- Même liste de patients que les espaces infirmier et pro : une ligne par patient, initiales, menu ⋯. -->
  <div class="overflow-hidden rounded-[18px] ring-1 ring-line dark:ring-gray-800">
    <ul class="divide-y divide-line dark:divide-gray-800" role="list">
      <li v-for="patient in patients" :key="patient.id" class="flex min-w-0 items-center">
        <component
          :is="patient.id ? NuxtLinkComp : 'div'"
          v-bind="patient.id ? { to: profileHref(patient) } : {}"
          class="flex min-w-0 flex-1 items-center gap-3 py-3 pl-4 pr-2 text-left transition-colors hover:bg-mist/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-900"
        >
          <span class="grid size-10 shrink-0 place-items-center rounded-full bg-mist font-display text-[13px] font-bold text-ink" aria-hidden="true">
            {{ initials(patient) }}
          </span>
          <span class="min-w-0 flex-1">
            <span class="block truncate font-display text-[15px] font-bold text-ink dark:text-white">
              {{ displayName(patient) }}
              <span v-if="ageLabel(patient)" class="font-sans text-[13px] font-normal text-ink-soft"> · {{ ageLabel(patient) }}</span>
            </span>
            <span v-if="contactLine(patient)" class="block truncate text-[13px] text-ink-soft">{{ contactLine(patient) }}</span>
          </span>
        </component>
        <UDropdownMenu :items="patientMenuItems(patient)" :content="{ align: 'end' }" :ui="{ content: 'w-56' }">
          <UButton
            variant="ghost"
            color="neutral"
            icon="i-lucide-ellipsis"
            class="mr-2 shrink-0"
            :aria-label="`Actions pour ${displayName(patient)}`"
          />
        </UDropdownMenu>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { NuxtLink } from '#components';
import { patientUiEmailLine } from '~/utils/patient-address-rdv';

const NuxtLinkComp = NuxtLink;

/** Téléphone puis e-mail, sur une ligne. */
function contactLine(patient: any): string {
  return [patient?.phone, patientEmailLine(patient)].filter(Boolean).join(' · ');
}

function initials(patient: any): string {
  const parts = [patient?.first_name, patient?.last_name].map((p) => String(p ?? '').trim()).filter(Boolean);
  return parts.slice(0, 2).map((p) => p[0]!.toUpperCase()).join('') || '?';
}

function patientEmailLine(patient: any): string {
  return patientUiEmailLine({ email: patient?.email, email_display: patient?.email_display ?? null });
}

const props = withDefaults(
  defineProps<{
    patients: any[];
    basePath: string;
    /** Affiche la corbeille si le patient a été créé par l’utilisateur courant. */
    showDelete?: boolean;
    currentUserId?: string | null;
  }>(),
  {
    showDelete: false,
    currentUserId: null,
  },
);

const emit = defineEmits<{
  delete: [patient: any];
}>();

function canDeletePatient(patient: any): boolean {
  if (!props.currentUserId || !patient?.created_by) return false;
  return String(patient.created_by) === String(props.currentUserId);
}

function profileHref(patient: any): string {
  return `/profile?userId=${encodeURIComponent(String(patient?.id ?? ''))}`;
}

function patientMenuItems(patient: any) {
  const bp = props.basePath;
  const main = [
    {
      label: 'Créer un rendez-vous',
      icon: 'i-lucide-calendar-plus',
      onSelect: () => navigateTo(`${bp}/appointments/new?patient_id=${patient.id}`),
    },
    {
      label: 'Voir les détails',
      icon: 'i-lucide-user',
      onSelect: () => navigateTo(`/profile?userId=${patient.id}`),
    },
  ];
  const groups: any[][] = [main];
  if (props.showDelete && canDeletePatient(patient)) {
    groups.push([
      {
        label: 'Supprimer',
        icon: 'i-lucide-trash-2',
        color: 'error' as const,
        onSelect: () => emit('delete', patient),
      },
    ]);
  }
  return groups;
}

function displayName(item: any): string {
  const name = [String(item.first_name ?? '').trim(), String(item.last_name ?? '').trim()]
    .filter(Boolean)
    .join(' ');
  if (name) return name;
  const line = patientEmailLine(item);
  if (line) return line;
  return '—';
}

function ageLabel(patient: any): string {
  const raw = patient?.birth_date;
  if (!raw) return '';
  const d = new Date(typeof raw === 'string' ? raw : new Date(raw).toISOString());
  if (isNaN(d.getTime())) return '';
  const today = new Date();
  let age = today.getFullYear() - d.getFullYear();
  const m = today.getMonth() - d.getMonth();
  if (m < 0 || (m === 0 && today.getDate() < d.getDate())) age--;
  if (age < 0) return '';
  return age === 0 ? 'Moins d’un an' : `${age} an${age > 1 ? 's' : ''}`;
}
</script>
