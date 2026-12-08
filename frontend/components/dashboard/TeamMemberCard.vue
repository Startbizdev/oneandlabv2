<template>
  <!-- Membre d'équipe en ligne : photo ou initiales, nom, contact, puis activité et ancienneté. -->
  <div class="flex min-w-0 items-center gap-3">
    <div class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-mist font-display text-[13px] font-bold text-ink dark:bg-gray-800 dark:text-white">
      <img v-if="photoSrc" :src="photoSrc" alt="" class="size-full object-cover" />
      <span v-else-if="initials" aria-hidden="true">{{ initials }}</span>
      <UIcon v-else :name="icon" class="size-5 text-ink-soft" aria-hidden="true" />
    </div>
    <div class="min-w-0">
      <h2 class="truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ displayName }}</h2>
      <p class="truncate text-[13px] text-ink-soft dark:text-gray-400">{{ [email, phone].filter(Boolean).join(' · ') || '—' }}</p>
      <p class="truncate text-[13px] text-ink-faint">
        <slot name="extra">{{ [extraText, dateLabel ? `Depuis le ${dateLabel}` : ''].filter(Boolean).join(' · ') }}</slot>
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    displayName: string
    email?: string | null
    phone?: string | null
    photoSrc?: string | null
    /** Ligne optionnelle (ex. "12 RDV · 8 terminés") */
    extraText?: string
    dateLabel?: string
    icon?: string
  }>(),
  {
    email: '',
    phone: null,
    photoSrc: null,
    extraText: '',
    icon: 'i-lucide-user',
  }
);

/** Deux initiales si le nom commence par des lettres (sinon icône). */
const initials = computed(() => {
  const words = (props.displayName || '').trim().split(/\s+/).filter((w) => /^\p{L}/u.test(w));
  return words.slice(0, 2).map((w) => w.charAt(0).toUpperCase()).join('');
});
</script>
