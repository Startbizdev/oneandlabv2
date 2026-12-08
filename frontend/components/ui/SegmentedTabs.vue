<template>
  <!-- Onglets pilule communs : rail gris clair, onglet actif blanc. Flèches gauche/droite au clavier. -->
  <div
    class="max-w-full overflow-x-auto rounded-full bg-mist p-1 [scrollbar-width:none]"
    :class="fill ? 'flex w-full sm:inline-flex sm:w-auto sm:self-start' : 'inline-flex self-start'"
    role="tablist"
    :aria-label="label"
  >
    <button
      v-for="(opt, i) in options"
      :key="opt.value"
      :ref="(el) => { buttons[i] = el as HTMLButtonElement | null }"
      type="button"
      role="tab"
      class="inline-flex min-h-9 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full font-display text-[13px] font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink"
      :class="[fill ? 'flex-1 justify-center px-2.5 sm:flex-none sm:px-4' : 'px-4', model === opt.value ? 'bg-white text-ink shadow-xs' : 'text-ink-soft hover:text-ink']"
      :aria-selected="model === opt.value"
      :tabindex="model === opt.value ? 0 : -1"
      :title="opt.hint"
      @click="model = opt.value"
      @keydown.right.prevent="move(i, 1)"
      @keydown.left.prevent="move(i, -1)"
    >
      <UIcon v-if="opt.icon" :name="opt.icon" class="size-4 shrink-0" aria-hidden="true" />
      {{ opt.label }}
      <span
        v-if="opt.count"
        class="inline-flex min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] font-bold leading-5 tabular-nums"
        :class="model === opt.value ? 'bg-mist text-ink' : 'bg-white/80 text-ink-soft'"
      >{{ opt.count }}</span>
    </button>
  </div>
</template>

<script setup lang="ts" generic="T extends string">
const model = defineModel<T>({ required: true });
const props = defineProps<{
  options: { value: T; label: string; icon?: string; hint?: string; count?: number }[];
  label: string;
  /** Pleine largeur sur téléphone (onglets serrés, aucun coupé), taille naturelle dès sm. */
  fill?: boolean;
}>();
const buttons = ref<(HTMLButtonElement | null)[]>([]);
function move(i: number, step: number) {
  const n = props.options.length;
  const next = (i + step + n) % n;
  model.value = props.options[next]!.value;
  buttons.value[next]?.focus();
}
</script>
