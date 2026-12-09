<template>
  <section class="rounded-[18px] bg-white ring ring-line dark:bg-gray-900 dark:ring-gray-800">
    <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
      <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">Compte</h2>
      <UBadge :color="status.color" variant="subtle" size="sm">{{ status.label }}</UBadge>
    </header>
    <dl class="grid grid-cols-[8rem_minmax(0,1fr)] gap-x-3 gap-y-3 px-5 py-4 text-sm">
      <template v-if="createdAt">
        <dt class="text-ink-soft">Inscription</dt>
        <dd class="text-gray-900 tabular-nums dark:text-white">{{ formatDateShort(createdAt) }}</dd>
      </template>
      <dt class="text-ink-soft">Incidents</dt>
      <dd class="text-ink dark:text-white">
        {{ incidents.length ? incidents.length : 'Aucun' }}
        <span v-if="lastIncidentAt" class="block text-[13px] text-ink-soft">Dernier le {{ formatDateShort(lastIncidentAt) }}</span>
      </dd>
    </dl>
    <ul v-if="incidents.length" class="max-h-40 space-y-2 overflow-y-auto border-t border-line px-5 py-3 text-sm" aria-label="Incidents">
      <li v-for="incident in incidents" :key="incident.id">
        <p class="font-medium text-ink dark:text-white">{{ incidentLabel(incident.action) }}</p>
        <p class="text-[13px] text-ink-soft">
          {{ formatDateShort(incident.created_at) }}<template v-if="incident.details?.reason"> · {{ incident.details.reason }}</template>
        </p>
      </li>
    </ul>
    <slot />
    <footer class="flex items-center justify-between gap-2 border-t border-line px-2.5 py-2">
      <UButton v-if="banned" variant="ghost" color="neutral" icon="i-lucide-rotate-ccw" :loading="loading" @click="$emit('unban')">
        Rétablir le compte
      </UButton>
      <template v-else>
        <UButton variant="outline" color="neutral" icon="i-lucide-circle-pause" :loading="loading" @click="$emit('suspend')">Suspendre 7 jours</UButton>
        <UButton variant="ghost" color="error" icon="i-lucide-ban" :loading="loading" @click="$emit('ban')">Bannir</UButton>
      </template>
    </footer>
  </section>
</template>

<script setup lang="ts">
import type { BadgeColor } from '~/utils/patient-record'

/** Carte « Compte » de l'admin : statut, inscription, incidents et modération (suspendre, bannir, rétablir). */
withDefaults(defineProps<{
  status: { label: string; color: BadgeColor }
  createdAt?: string | null
  lastIncidentAt?: string | null
  incidents?: { id: string | number; action: string; created_at: string; details?: { reason?: string } | null }[]
  banned?: boolean
  loading?: boolean
  incidentLabel?: (action: string) => string
}>(), {
  createdAt: null,
  lastIncidentAt: null,
  incidents: () => [],
  banned: false,
  loading: false,
  incidentLabel: (action: string) => action,
})
defineEmits<{ suspend: []; ban: []; unban: [] }>()

function formatDateShort(value: string): string {
  const d = new Date(value.includes('T') ? value : value.replace(' ', 'T'))
  return Number.isNaN(d.getTime()) ? '' : d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' })
}
</script>
