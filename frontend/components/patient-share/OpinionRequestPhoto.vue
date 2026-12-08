<template>
  <a v-if="url" :href="url" target="_blank" rel="noopener" class="block h-24 w-24 overflow-hidden rounded-lg border border-gray-100 dark:border-gray-800">
    <img :src="url" alt="Photo jointe" class="h-full w-full object-cover" />
  </a>
  <div v-else class="flex h-24 w-24 items-center justify-center rounded-lg bg-gray-50 dark:bg-gray-800">
    <UIcon :name="failed ? 'i-lucide-image-off' : 'i-lucide-loader-2'" :class="['h-5 w-5 text-ink-soft', !failed && 'animate-spin']" />
  </div>
</template>

<script setup lang="ts">
import { apiFetchBlob } from '~/utils/api';

/** Photo chiffrée servie par un endpoint authentifié : chargée en blob, jamais par URL directe. */
const props = defineProps<{ photoId: string }>();
const url = ref<string | null>(null);
const failed = ref(false);

onMounted(async () => {
  try {
    const { blob } = await apiFetchBlob(`/opinion-requests/photos/${encodeURIComponent(props.photoId)}`);
    url.value = URL.createObjectURL(blob);
  } catch {
    failed.value = true;
  }
});
onBeforeUnmount(() => {
  if (url.value) URL.revokeObjectURL(url.value);
});
</script>
