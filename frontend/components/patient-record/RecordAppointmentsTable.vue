<template>
  <div>
    <div v-if="loading && !appointments.length" class="flex justify-center py-10">
      <UIcon name="i-lucide-loader-2" class="size-6 animate-spin text-primary" />
    </div>
    <UAlert v-else-if="error" color="error" variant="soft" class="m-4" :title="error">
      <template #actions><UButton variant="outline" color="neutral" label="Réessayer" @click="$emit('retry')" /></template>
    </UAlert>
    <UEmpty
      v-else-if="!appointments.length"
      icon="i-lucide-calendar-x"
      title="Aucun rendez-vous"
      description="Les rendez-vous de ce patient apparaîtront ici."
      variant="naked"
      class="py-10"
    />
    <div v-else role="table" aria-label="Rendez-vous du patient" class="text-sm">
      <div role="row" class="hidden grid-cols-[11rem_minmax(0,1fr)_10rem_8rem] gap-4 border-b border-line bg-mist/60 px-5 py-2.5 text-[13px] font-medium text-ink-soft md:grid dark:bg-gray-900">
        <span role="columnheader">Date</span>
        <span role="columnheader">Acte</span>
        <span role="columnheader">Intervenant</span>
        <span role="columnheader">Statut</span>
      </div>
      <template v-for="group in groups" :key="group.label">
        <p v-if="group.items.length" class="border-b border-line bg-mist/40 px-4 py-2 text-xs font-semibold text-ink-soft md:px-5 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
          {{ group.label }}
        </p>
        <component
          :is="detailBasePath ? NuxtLink : 'div'"
          v-for="apt in visibleItems(group)"
          :key="apt.id"
          :to="detailBasePath ? `${detailBasePath}/${apt.id}` : undefined"
          role="row"
          class="grid grid-cols-[minmax(0,1fr)_auto] gap-x-3 gap-y-1 border-b border-line px-4 py-3 last:border-b-0 md:grid-cols-[11rem_minmax(0,1fr)_10rem_8rem] md:gap-4 md:px-5 md:py-3.5 dark:border-gray-800"
          :class="detailBasePath ? 'transition-colors hover:bg-mist/50 focus-visible:bg-mist/50 focus-visible:outline-none dark:hover:bg-gray-900' : ''"
        >
          <span role="cell" class="min-w-0">
            <span class="block font-medium text-ink tabular-nums dark:text-white">{{ recordDayLabel(apt.scheduled_at) }}</span>
            <span class="block text-[13px] text-ink-soft tabular-nums">{{ recordSlotLabel(apt) }}</span>
          </span>
          <span role="cell" class="col-start-1 min-w-0 md:col-start-auto">
            <span class="block font-medium text-ink dark:text-white">{{ recordCareLabel(apt) }}</span>
            <span class="block text-[13px] text-ink-soft">{{ recordCareContext(apt) }}</span>
          </span>
          <span role="cell" class="hidden min-w-0 truncate md:block" :class="recordAssignee(apt) ? 'text-ink dark:text-gray-200' : 'italic text-ink-faint'">
            {{ recordAssignee(apt) ?? 'À attribuer' }}
          </span>
          <span role="cell" class="col-start-2 row-start-1 justify-self-end md:col-start-auto md:row-start-auto md:justify-self-start">
            <UBadge :color="recordStatus(apt.status).color" variant="subtle" size="sm">{{ recordStatus(apt.status).label }}</UBadge>
          </span>
        </component>
        <div
          v-if="group.items.length > visibleItems(group).length"
          class="border-b border-line px-4 py-2.5 last:border-b-0 md:px-5 dark:border-gray-800"
        >
          <UButton
            color="neutral"
            variant="link"
            size="sm"
            class="px-0"
            trailing-icon="i-lucide-chevron-down"
            @click="() => { expanded[group.label] = true }"
          >
            Afficher les {{ group.items.length - visibleItems(group).length }} autres
          </UButton>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
import {
  recordAssignee,
  recordCareContext,
  recordCareLabel,
  recordDayLabel,
  recordIsUpcoming,
  recordSlotLabel,
  recordStatus,
  type RecordAppointment,
} from '~/utils/patient-record'

/** Rendez-vous du dossier, « À venir » puis « Passés ». Tableau sur ordinateur, blocs compacts sur téléphone. */
const props = defineProps<{
  appointments: RecordAppointment[]
  loading: boolean
  error: string | null
  /** Lien vers le détail du rendez-vous ; null quand le lecteur ne peut pas l'ouvrir (dossier partagé). */
  detailBasePath: string | null
}>()
defineEmits<{ retry: [] }>()

const NuxtLink = resolveComponent('NuxtLink')

/** Au-delà de 8 rendez-vous par groupe (séries de soins), la suite s'affiche à la demande. */
const GROUP_LIMIT = 8
const expanded = reactive<Record<string, boolean>>({})
function visibleItems(group: { label: string; items: RecordAppointment[] }): RecordAppointment[] {
  return expanded[group.label] ? group.items : group.items.slice(0, GROUP_LIMIT)
}

const groups = computed(() => {
  const upcoming = props.appointments.filter((a) => recordIsUpcoming(a))
  const past = props.appointments.filter((a) => !recordIsUpcoming(a))
  // L'API trie du plus récent au plus ancien : les prochains rendez-vous d'abord, dans l'ordre du calendrier.
  return [
    { label: 'À venir', items: [...upcoming].reverse() },
    { label: 'Passés', items: past },
  ]
})
</script>
