<template>
  <NuxtLink
    :to="to"
    :class="[
      'group relative flex min-h-10 items-center gap-3 rounded-full px-3 py-2 text-left transition-colors duration-150',
      'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900 focus-visible:ring-offset-1',
      active ? 'bg-mint' : 'hover:bg-mist',
    ]"
    :aria-current="active ? 'page' : undefined"
    :aria-busy="busy ? 'true' : undefined"
    :title="title"
  >
    <UIcon
      :name="icon"
      :class="['size-5 shrink-0 transition-colors duration-150', busy ? 'animate-spin' : '', active ? 'text-primary-900' : 'text-ink-faint group-hover:text-ink']"
      aria-hidden="true"
    />
    <span
      class="min-w-0 break-words font-display text-sm font-semibold leading-snug transition-colors duration-150"
      :class="active ? 'text-ink' : 'text-ink-soft group-hover:text-ink'"
    >
      {{ label }}
    </span>
    <!-- Nombre à traiter : un chiffre sobre à droite (lu dans le title/aria du parent). -->
    <span v-if="count && count > 0" class="ml-auto font-display text-xs font-bold tabular-nums text-ink" aria-hidden="true">
      {{ count > 99 ? '99+' : count }}
    </span>
  </NuxtLink>
</template>

<script setup lang="ts">
/** Lien du menu latéral des espaces (tous les rôles) : pilule, actif menthe, compteur discret. */
defineProps<{
  to: string;
  label?: string;
  icon: string;
  active?: boolean;
  busy?: boolean;
  count?: number;
  title?: string;
}>();
</script>
