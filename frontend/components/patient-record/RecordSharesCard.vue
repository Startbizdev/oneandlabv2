<template>
  <div class="space-y-5">
    <!-- Destinataire : dossier reçu d'un confrère -->
    <section v-for="r in received" :key="r.share_id" class="rounded-[18px] bg-white ring ring-line dark:bg-gray-900 dark:ring-gray-800">
      <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
        <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">Partagé avec vous</h2>
        <UBadge color="success" variant="subtle" size="sm">Actif</UBadge>
      </header>
      <div class="px-5 py-4 text-sm">
        <div class="flex min-w-0 items-center gap-3">
          <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-100 text-sm font-semibold text-primary-950">{{ initials(r.shared_by) }}</span>
          <div class="min-w-0">
            <p class="truncate font-medium text-ink dark:text-white">{{ personName(r.shared_by) }}</p>
            <p class="text-[13px] text-ink-soft">{{ personRole(r.shared_by) || 'Soignant' }} · depuis le {{ shareDay(r.since) }}</p>
          </div>
        </div>
        <ul class="mt-4 space-y-2.5 border-t border-gray-100 pt-4 dark:border-gray-800">
          <li class="flex items-start gap-2.5 text-ink dark:text-white">
            <UIcon name="i-lucide-check" class="mt-0.5 size-4 shrink-0 text-primary-700" />
            Identité, rendez-vous, transmissions, ordonnances et résultats
          </li>
          <li class="flex items-start gap-2.5 text-gray-600 dark:text-gray-300">
            <UIcon name="i-lucide-eye-off" class="mt-0.5 size-4 shrink-0" />
            Carte Vitale, mutuelle, carnet de santé et proches masqués
          </li>
          <li class="flex items-start gap-2.5 text-gray-600 dark:text-gray-300">
            <UIcon name="i-lucide-lock" class="mt-0.5 size-4 shrink-0" />
            Seul(e) {{ personName(r.shared_by) }} peut modifier la fiche
          </li>
        </ul>
      </div>
      <PatientShareJournal v-if="journalFor === r.share_id" class="border-t border-line px-5 py-4" :share-id="r.share_id" />
      <footer class="flex items-center justify-between gap-2 border-t border-line px-2.5 py-2">
        <UButton
          variant="ghost"
          color="neutral"
          icon="i-lucide-history"
          :aria-expanded="journalFor === r.share_id"
          @click="toggleJournal(r.share_id)"
        >
          {{ journalFor === r.share_id ? 'Masquer l’historique' : 'Historique du partage' }}
        </UButton>
        <UButton variant="ghost" color="error" @click="ask('decline', r.share_id, personName(r.shared_by))">Refuser</UButton>
      </footer>
    </section>

    <!-- Soignant qui suit : partages envoyés -->
    <section v-if="sent.length" class="rounded-[18px] bg-white ring ring-line dark:bg-gray-900 dark:ring-gray-800">
      <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
        <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">Partages en cours</h2>
        <NuxtLink to="/partages" class="text-sm font-medium text-primary-800 hover:underline dark:text-primary-300">Tout voir</NuxtLink>
      </header>
      <ul class="divide-y divide-gray-100 dark:divide-gray-800">
        <li v-for="s in sent" :key="s.share_id" class="flex items-start gap-3 py-3.5 pl-5 pr-3">
          <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-100 text-sm font-semibold text-primary-950">{{ initials(s.shared_with) }}</span>
          <div class="min-w-0 flex-1 text-sm">
            <p class="truncate font-medium text-ink dark:text-white">{{ personName(s.shared_with) }}</p>
            <p v-if="personRole(s.shared_with)" class="truncate text-[13px] text-gray-700 dark:text-gray-300">{{ personRole(s.shared_with) }}</p>
            <p class="text-[13px] text-ink-soft tabular-nums">{{ s.last_viewed_at ? `Vu ${viewedLabel(s.last_viewed_at)}` : 'Pas encore consulté' }}</p>
          </div>
          <div class="flex shrink-0 items-center">
            <UButton
              color="neutral"
              variant="ghost"
              square
              icon="i-lucide-message-circle"
              :aria-label="`Discuter avec ${personName(s.shared_with)}`"
              @click="$emit('chat', s.share_id, s.shared_with)"
            />
            <UDropdownMenu :items="sentMenu(s)" :content="{ align: 'end' }">
              <UButton color="neutral" variant="ghost" square icon="i-lucide-ellipsis" :aria-label="`Plus d’actions pour ${personName(s.shared_with)}`" />
            </UDropdownMenu>
          </div>
        </li>
      </ul>
    </section>

    <UAlert v-if="error" color="error" variant="subtle" :title="error" />

    <UModal :open="journalModal !== null" title="Historique du partage" @update:open="(v) => { if (!v) journalModal = null }">
      <template #body>
        <PatientShareJournal v-if="journalModal" :share-id="journalModal" />
      </template>
    </UModal>

    <UModal
      :open="pending !== null"
      :title="pending?.action === 'decline' ? 'Refuser ce partage ?' : 'Révoquer l’accès ?'"
      :description="
        pending?.action === 'decline'
          ? `Le patient quitte votre liste. ${pending.who} est prévenu(e).`
          : pending
            ? `Le patient quittera la liste de ${pending.who}, qui n’aura plus accès à sa fiche ni à la discussion.`
            : ''
      "
      @update:open="(v) => { if (!v) pending = null }"
    >
      <template #footer>
        <div class="flex w-full justify-end gap-2">
          <UButton variant="ghost" color="neutral" label="Annuler" @click="() => { pending = null }" />
          <UButton color="error" :label="pending?.action === 'decline' ? 'Refuser' : 'Révoquer'" :loading="acting" @click="confirm" />
        </div>
      </template>
    </UModal>
  </div>
</template>

<script setup lang="ts">
import type { PatientFileShares } from '@oneandlab/shared-constants'
import { apiFetch } from '~/utils/api'
import { recordDate } from '~/utils/patient-record'

/**
 * Colonne de la fiche : partage reçu (« Partagé avec vous », historique, refus)
 * et partages envoyés (« Partages en cours », discussion, historique, révocation).
 */
const props = defineProps<{ shares: PatientFileShares | null }>()
const emit = defineEmits<{ changed: [action: 'decline' | 'revoke']; chat: [shareId: string, peer: string] }>()

const received = computed(() => props.shares?.received ?? [])
const sent = computed(() => props.shares?.sent ?? [])
const journalFor = ref<string | null>(null)
const journalModal = ref<string | null>(null)
const pending = ref<{ action: 'decline' | 'revoke'; shareId: string; who: string } | null>(null)
const acting = ref(false)
const error = ref<string | null>(null)

/** « Nina I., infirmier(ère) » → « Nina I. » / « Infirmier(ère) ». */
function personName(value: string): string {
  return value.split(',')[0]?.trim() || value
}
function personRole(value: string): string {
  const role = value.split(',').slice(1).join(',').trim()
  return role ? role.charAt(0).toUpperCase() + role.slice(1) : ''
}
function initials(value: string): string {
  return personName(value)
    .split(/\s+/)
    .map((part) => part.charAt(0))
    .join('')
    .replace(/[^A-Za-zÀ-ÿ]/g, '')
    .slice(0, 2)
    .toUpperCase()
}

function shareDay(value: string): string {
  return recordDate(value)?.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' }) ?? ''
}

/** « aujourd'hui à 13:05 », « hier à 09:12 » ou « le 3 déc. à 18:40 ». */
function viewedLabel(value: string): string {
  const d = recordDate(value)
  if (!d) return ''
  const time = d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })
  const today = new Date()
  const yesterday = new Date(today)
  yesterday.setDate(today.getDate() - 1)
  if (d.toDateString() === today.toDateString()) return `aujourd’hui à ${time}`
  if (d.toDateString() === yesterday.toDateString()) return `hier à ${time}`
  return `le ${d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })} à ${time}`
}

function sentMenu(s: { share_id: string; shared_with: string }) {
  return [
    [{ label: 'Historique du partage', icon: 'i-lucide-history', onSelect: () => { journalModal.value = s.share_id } }],
    [{ label: 'Révoquer l’accès', icon: 'i-lucide-user-x', color: 'error' as const, onSelect: () => ask('revoke', s.share_id, personName(s.shared_with)) }],
  ]
}

function toggleJournal(shareId: string) {
  journalFor.value = journalFor.value === shareId ? null : shareId
}

function ask(action: 'decline' | 'revoke', shareId: string, who: string) {
  pending.value = { action, shareId, who }
}

async function confirm() {
  const p = pending.value
  if (!p) return
  acting.value = true
  error.value = null
  try {
    await apiFetch(`/shares/${encodeURIComponent(p.shareId)}/${p.action}`, { method: 'POST' })
    pending.value = null
    emit('changed', p.action)
  } catch (e) {
    pending.value = null
    error.value = e instanceof Error ? e.message : 'Action impossible. Réessayez.'
  } finally {
    acting.value = false
  }
}
</script>
