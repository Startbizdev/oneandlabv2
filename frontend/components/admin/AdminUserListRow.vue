<template>
  <!-- Ligne commune : toute la ligne ouvre la fiche ; pastille seulement pour un compte suspendu ou banni. -->
  <article
    :id="rowDomId"
    class="flex items-center gap-3 px-4 py-3 transition-colors"
    :class="highlighted ? 'bg-mist' : 'hover:bg-mist/60 dark:hover:bg-gray-900/40'"
  >
    <button
      type="button"
      class="flex min-w-0 flex-1 items-center gap-3 rounded-md text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900"
      @click="onView"
    >
      <UAvatar
        :src="user.profile_image_url ?? undefined"
        :alt="displayName"
        size="md"
        class="shrink-0 bg-mist font-display font-bold text-ink"
      />
      <span class="min-w-0 flex-1">
        <span class="block truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ displayName || '—' }}</span>
        <span class="block truncate text-[13px] text-ink-soft">{{ metaLine }}</span>
        <span class="block truncate text-[13px] text-ink-faint">{{ user.email_display || user.email || '—' }}</span>
      </span>
    </button>
    <UBadge v-if="isBanned" color="error" variant="subtle" label="Banni" class="shrink-0" />
    <UBadge v-else-if="isSuspended" color="warning" variant="subtle" label="Suspendu" class="shrink-0" />
    <UDropdownMenu :items="actionItems">
      <UButton color="neutral" variant="ghost" icon="i-lucide-ellipsis" aria-label="Actions sur ce compte" class="shrink-0" />
    </UDropdownMenu>
  </article>
</template>

<script setup lang="ts">
import type { DropdownMenuItem } from '@nuxt/ui';
const props = defineProps<{
  user: Record<string, any>
  displayName: string
  roleLabel: string
  roleColor?: string
  createdLabel: string
  hasCareTypes: boolean
  showPriseDeSang: boolean
  showSoinsInfirmiers: boolean
  isBanned: boolean
  isSuspended: boolean
  highlighted?: boolean
  actionItems: DropdownMenuItem[] | DropdownMenuItem[][]
}>()

const emit = defineEmits<{
  view: [id: string]
  rowActivate: [id: string]
}>()

const rowDomId = computed(() => `admin-user-row-${props.user.id}`)

/** « Professionnel · Prélèvement, soins · inscrit le 8 déc. 2026 » */
const metaLine = computed(() => {
  const care: string[] = []
  if (props.hasCareTypes) {
    if (props.showPriseDeSang) care.push('prélèvement')
    if (props.showSoinsInfirmiers) care.push('soins')
  }
  return [props.roleLabel, care.join(', '), props.createdLabel && props.createdLabel !== '—' ? `inscrit le ${props.createdLabel}` : '']
    .filter(Boolean)
    .join(' · ')
})

function onView() {
  emit('view', String(props.user.id))
}

</script>
