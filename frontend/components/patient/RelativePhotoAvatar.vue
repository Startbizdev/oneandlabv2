<template>
  <div
    class="flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-mist font-display font-bold text-ink dark:bg-gray-800 dark:text-white"
    :class="sizeClass"
  >
    <img
      v-if="objectUrl"
      :src="objectUrl"
      :alt="`Photo de ${firstName ?? ''}`.trim()"
      class="w-full h-full object-cover"
    >
    <span v-else aria-hidden="true">{{ initials }}</span>
  </div>
</template>

<script setup lang="ts">
import { apiFetchBlob } from '~/utils/api';

/** Photo importée d'un proche (servie avec authentification), sinon ses initiales. */
const props = withDefaults(
  defineProps<{
    photoApiPath?: string | null;
    firstName?: string | null;
    lastName?: string | null;
    size?: 'md' | 'lg';
  }>(),
  { photoApiPath: null, firstName: '', lastName: '', size: 'md' },
);

const emit = defineEmits<{ loaded: [hasPhoto: boolean] }>();
const objectUrl = ref<string | null>(null);
let loadVersion = 0;

const sizeClass = computed(() => (props.size === 'lg' ? 'size-20 text-2xl' : 'size-10 text-[13px]'));
const initials = computed(() => {
  const value = `${props.firstName?.charAt(0) ?? ''}${props.lastName?.charAt(0) ?? ''}`.toUpperCase();
  return value || '?';
});

function release() {
  if (objectUrl.value) URL.revokeObjectURL(objectUrl.value);
  objectUrl.value = null;
}

async function load(path: string | null) {
  const version = ++loadVersion;
  release();
  if (!path || !import.meta.client) return;
  try {
    const { blob } = await apiFetchBlob(path, { timeout: 30000 });
    if (version !== loadVersion) return;
    objectUrl.value = URL.createObjectURL(blob);
    emit('loaded', true);
  } catch {
    // Photo indisponible : les initiales restent affichées.
    if (version === loadVersion) emit('loaded', false);
  }
}

watch(() => props.photoApiPath, path => void load(path ?? null));
onMounted(() => void load(props.photoApiPath ?? null));
onBeforeUnmount(() => {
  loadVersion++;
  release();
});
</script>
