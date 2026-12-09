<template>
  <!-- Silhouette du profil pendant le chargement : même grille que la page (formulaire | photo, documents). -->
  <div role="status" aria-live="polite">
    <span class="sr-only">Chargement du profil…</span>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(320px,380px)] lg:gap-x-8" aria-hidden="true">
      <div class="overflow-hidden rounded-[18px] ring ring-line">
        <div class="border-b border-line p-4 sm:p-6">
          <USkeleton class="h-5 w-52 rounded-md" />
          <USkeleton class="mt-2 h-3.5 w-64 max-w-full rounded-md" />
        </div>
        <div class="grid grid-cols-1 gap-4 p-4 sm:p-6 md:grid-cols-2">
          <div v-for="n in 6" :key="n" class="space-y-2" :class="{ 'md:col-span-2': n > 4 }">
            <USkeleton class="h-3.5 w-24 rounded-md" />
            <USkeleton class="h-10 w-full rounded-xl" />
          </div>
        </div>
      </div>
      <div class="flex flex-col gap-6">
        <div class="overflow-hidden rounded-[18px] ring ring-line">
          <div class="border-b border-line p-4 sm:p-6">
            <USkeleton class="h-5 w-36 rounded-md" />
          </div>
          <div class="flex items-center gap-4 p-4 sm:p-6">
            <USkeleton class="size-16 shrink-0 rounded-full" />
            <USkeleton class="h-9 w-40 rounded-full" />
          </div>
        </div>
        <div class="overflow-hidden rounded-[18px] ring ring-line">
          <div class="border-b border-line p-4 sm:p-6">
            <USkeleton class="h-5 w-44 rounded-md" />
          </div>
          <div class="space-y-4 p-4 sm:p-6">
            <div v-for="n in 3" :key="n" class="flex items-center gap-3">
              <USkeleton class="size-9 shrink-0 rounded-full" />
              <USkeleton class="h-4 flex-1 rounded-md" />
              <USkeleton class="h-9 w-20 shrink-0 rounded-full" />
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
