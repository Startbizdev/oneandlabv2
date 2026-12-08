<template>
  <NuxtLink
    :to="profileUrl"
    class="group flex h-full flex-col overflow-hidden rounded-[22px] bg-mist text-center transition-transform duration-300 hover:-translate-y-0.5"
  >
    <!-- Contenu centré en long (vertical) -->
    <div class="flex flex-col items-center flex-1 p-5 sm:p-6">
      <!-- Logo centré -->
      <div class="size-20 shrink-0 overflow-hidden rounded-full bg-white sm:size-24">
        <img
          v-if="profileImageUrl"
          :src="profileImageUrl"
          :alt="name"
          class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
        />
        <div
          v-else
          class="w-full h-full flex items-center justify-center text-primary-500 dark:text-primary-400"
        >
          <UIcon :name="type === 'nurse' ? 'i-lucide-heart-pulse' : 'i-lucide-building-2'" class="w-10 h-10 sm:w-12 sm:h-12" />
        </div>
      </div>
      <!-- Nom -->
      <h2 class="font-display text-[17px] font-bold text-ink dark:text-white mt-4 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors break-words w-full">
        {{ name }}
      </h2>
      <!-- Note + nombre d'avis (étoiles vides si aucun avis) -->
      <div class="mt-1.5 flex items-center justify-center gap-1.5 text-sm">
        <div class="flex items-center gap-0.5">
          <UIcon
            v-for="i in 5"
            :key="i"
            :name="i <= starCount ? 'i-heroicons-star-solid' : 'i-heroicons-star'"
            :class="[
              'w-4 h-4',
              i <= starCount ? 'text-yellow-500 dark:text-yellow-400' : 'text-gray-300 dark:text-gray-600',
            ]"
          />
        </div>
        <span class="text-gray-500 dark:text-gray-400">
          {{ (reviewsCount ?? 0) > 0 ? `${reviewsCount} avis` : 'Aucun avis' }}
        </span>
      </div>
      <!-- Ville -->
      <p v-if="areaLabel" class="mt-1.5 flex items-center justify-center gap-1.5 text-sm text-gray-500 dark:text-gray-400">
        <UIcon name="i-lucide-map-pin" class="w-3.5 h-3.5 flex-shrink-0" />
        <span class="truncate max-w-full">{{ areaLabel }}</span>
      </p>
      <!-- Présentation tronquée centrée -->
      <p v-if="presentation" class="mt-3 text-sm text-gray-600 dark:text-gray-400 line-clamp-3 leading-relaxed w-full">
        {{ presentation }}
      </p>
    </div>
    <!-- Bouton lg pleine largeur -->
    <div class="p-4 sm:p-5 pt-0 w-full">
      <span
        class="flex min-h-11 w-full items-center justify-center rounded-full bg-ink px-4 text-sm font-semibold text-white transition-colors group-hover:bg-ink/85"
      >
        <UIcon name="i-lucide-calendar-plus" class="w-5 h-5 mr-2" />
        Réserver une visite
      </span>
    </div>
  </NuxtLink>
</template>

<script setup lang="ts">
import { publicAreaLabel } from '~/utils/seoText'

const props = defineProps<{
  slug: string
  type: 'nurse' | 'lab'
  name: string
  profileImageUrl?: string | null
  city?: string | null
  presentation?: string | null
  /** Nombre d'avis */
  reviewsCount?: number
  /** Note moyenne (0-5), pour les étoiles */
  averageRating?: number
}>()

/** Zone affichée : jamais l'adresse postale (« France » seul masqué). */
const areaLabel = computed(() => publicAreaLabel(props.city))

const profileUrl = computed(() =>
  props.type === 'nurse' ? `/infirmier/${encodeURIComponent(props.slug)}` : `/laboratoire/${encodeURIComponent(props.slug)}`
)

const starCount = computed(() =>
  (props.reviewsCount ?? 0) > 0 ? Math.round(Math.min(5, Math.max(0, props.averageRating ?? 0))) : 0
)
</script>
