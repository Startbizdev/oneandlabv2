<template>
  <div class="rounded-xl border border-gray-100 bg-white p-4 text-center dark:border-gray-800 dark:bg-gray-900">
    <p class="text-sm text-ink">Télécharger l’application</p>
    <p class="mt-1 text-xs text-ink-soft">Facultatif : tout fonctionne aussi depuis ce navigateur.</p>
    <div class="mt-3 flex flex-wrap justify-center gap-2">
      <UButton :to="IOS_APP_STORE_URL" target="_blank" rel="noopener" size="sm" variant="soft" icon="i-simple-icons-apple" label="App Store" />
      <UButton :to="PLAY_STORE_URL" target="_blank" rel="noopener" size="sm" variant="soft" icon="i-simple-icons-googleplay" label="Google Play" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { IOS_APP_STORE_URL } from '~/utils/app-banner';

const PLAY_STORE_URL = 'https://play.google.com/store/apps/details?id=com.carybioapp.app';
</script>
