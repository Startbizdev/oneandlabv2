<template>
  <!-- État vide commun : pas de cadre, une icône dans un rond clair, un titre et une phrase. -->
  <div
    class="flex flex-col items-center justify-center text-center"
    :class="[variant === 'naked' ? 'py-8' : 'py-12', size === 'xl' ? 'gap-4' : 'gap-3']"
  >
    <span
      v-if="icon"
      class="grid shrink-0 place-items-center rounded-full bg-mist text-ink-soft"
      :class="size === 'xl' ? 'size-14' : 'size-12'"
      aria-hidden="true"
    >
      <UIcon :name="icon" :class="size === 'xl' ? 'size-6' : 'size-5'" />
    </span>
    <img
      v-else-if="avatar?.src"
      :src="avatar.src"
      alt=""
      class="rounded-full object-cover shrink-0 bg-muted"
      :class="size === 'xl' ? 'size-12' : 'size-10'"
    />
    <div class="space-y-1">
      <h3 v-if="title" class="font-display text-[15px] font-bold text-ink dark:text-white">
        {{ title }}
      </h3>
      <p v-if="description" class="mx-auto max-w-sm text-sm text-ink-soft">
        {{ description }}
      </p>
    </div>
    <div v-if="actions?.length" class="flex flex-wrap items-center justify-center gap-2 mt-2">
      <UButton
        v-for="(action, i) in actions"
        :key="i"
        :icon="action.icon"
        :label="action.label"
        :variant="resolveUiButtonVariant(action.variant)"
        :color="resolveUiColor(action.color, 'primary')"
        :to="action.to"
        :href="action.href"
        @click="action.onClick?.($event)"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { resolveUiColor, resolveUiButtonVariant } from '~/utils/ui-appearance';
export interface EmptyAction {
  label: string
  icon?: string
  variant?: string
  color?: string
  to?: string
  href?: string
  onClick?: (e: Event) => void
  [key: string]: unknown
}

defineProps<{
  icon?: string
  title?: string
  description?: string
  avatar?: { src: string }
  actions?: EmptyAction[]
  variant?: 'naked' | 'default'
  size?: 'md' | 'xl'
}>()
</script>
