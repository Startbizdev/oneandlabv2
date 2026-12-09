<template>
  <!-- Demandes d'avis sur ce patient : retrouvables une fois l'avis donné. Le détail (message, réponse, discussion) reste dans la demande. -->
  <section class="rounded-[18px] bg-white ring ring-line dark:bg-gray-900 dark:ring-gray-800">
    <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
      <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">Demandes d’avis</h2>
      <span class="text-[13px] text-ink-soft tabular-nums">{{ opinions.length }}</span>
    </header>
    <ul class="divide-y divide-gray-100 dark:divide-gray-800" role="list">
      <li v-for="o in opinions" :key="o.share_id">
        <NuxtLink
          :to="`/partages/${o.share_id}`"
          class="flex items-center gap-3 py-3.5 pl-5 pr-3 transition-colors hover:bg-mist/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-900 dark:hover:bg-white/[0.03]"
        >
          <div class="min-w-0 flex-1 text-sm">
            <p class="flex min-w-0 items-center gap-2">
              <span class="truncate font-medium text-ink dark:text-white">{{ o.reason_label || 'Demande d’avis' }}</span>
              <UBadge :color="statusColor(o.status)" variant="subtle" size="sm" :label="OPINION_HISTORY_STATUS_LABELS[o.status]" class="shrink-0" />
            </p>
            <p class="truncate text-[13px] text-gray-700 dark:text-gray-300">
              {{ o.direction === 'sent' ? 'Envoyée à' : 'Reçue de' }} {{ o.counterpart }}
            </p>
            <p class="text-[13px] text-ink-soft tabular-nums">{{ dateLine(o) }}</p>
          </div>
          <UIcon name="i-lucide-chevron-right" class="size-4 shrink-0 text-ink-faint" aria-hidden="true" />
        </NuxtLink>
      </li>
    </ul>
  </section>
</template>

<script setup lang="ts">
import { OPINION_HISTORY_STATUS_LABELS, type OpinionHistoryItem, type OpinionHistoryStatus } from '@oneandlab/shared-constants'
import { recordDate } from '~/utils/patient-record'

defineProps<{ opinions: OpinionHistoryItem[] }>()

function statusColor(status: OpinionHistoryStatus) {
  return ({ waiting: 'warning', answered: 'success', closed: 'neutral', revoked: 'neutral', declined: 'neutral', expired: 'neutral' } as const)[status]
}

function day(value: string | null): string {
  return (value && recordDate(value)?.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' })) || ''
}

function dateLine(o: OpinionHistoryItem): string {
  const parts = [`Demandée le ${day(o.requested_at)}`]
  if (o.answered_at) parts.push(`avis le ${day(o.answered_at)}`)
  if (o.urgency !== 'none' && o.status === 'waiting') parts.push(o.urgency_label)
  return parts.join(' · ')
}
</script>
