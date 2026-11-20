<template>
  <!-- État de chargement -->
  <div
    v-if="loading"
    :class="embedded ? 'py-12 flex items-center justify-center' : 'min-h-screen flex items-center justify-center bg-white font-display text-ink'"
  >
    <div class="text-center space-y-4">
      <div class="relative">
        <UIcon name="i-lucide-loader-2" class="w-12 h-12 animate-spin text-primary-500 mx-auto" />
        <div class="absolute inset-0 w-12 h-12 border-4 border-primary-100 dark:border-primary-900 rounded-full animate-pulse mx-auto" />
      </div>
      <p class="text-sm font-medium text-gray-600 dark:text-gray-400 animate-pulse">
        Chargement du profil...
      </p>
    </div>
  </div>

  <!-- État d'erreur : empty state marketing (infirmiers / laboratoires) -->
  <div
    v-else-if="error"
    :class="embedded ? 'px-2 py-4' : 'min-h-screen flex items-center justify-center bg-white font-display text-ink px-4 py-12'"
  >
    <div v-if="embedded" class="w-full">
      <UAlert
        color="neutral"
        variant="subtle"
        :title="type === 'nurse' ? 'Profil indisponible' : type === 'pro' ? 'Professionnel indisponible' : 'Laboratoire indisponible'"
        :description="error"
      />
    </div>
    <div v-else class="max-w-lg w-full text-center">
      <UEmpty
        :icon="type === 'nurse' ? 'i-lucide-stethoscope' : type === 'pro' ? 'i-lucide-user-round' : 'i-lucide-building-2'"
        :title="type === 'nurse' ? 'Ce profil n\'est pas disponible' : type === 'pro' ? 'Ce professionnel n\'est pas disponible' : 'Ce laboratoire n\'est pas disponible'"
        :description="type === 'nurse'
          ? 'Ce professionnel n\'a pas activé sa fiche ou le lien a changé. Découvrez les infirmiers à domicile près de chez vous et réservez en quelques clics.'
          : type === 'pro'
            ? 'Ce professionnel n\'a pas activé sa fiche ou le lien a changé.'
            : 'Ce laboratoire n\'a pas activé sa fiche ou le lien a changé. Découvrez les laboratoires de prélèvement à domicile près de chez vous.'"
        variant="naked"
        size="md"
        :actions="[
          {
            label: type === 'nurse' ? 'Voir les autres infirmiers' : 'Voir les autres laboratoires',
            icon: type === 'nurse' ? 'i-lucide-users' : 'i-lucide-building-2',
            to: type === 'nurse' ? '/infirmiers' : '/laboratoires',
            color: 'primary',
            size: 'lg',
          },
          {
            label: 'Retour à l\'accueil',
            variant: 'outline',
            to: '/',
            size: 'lg',
          },
        ]"
      />
    </div>
  </div>

  <!-- Contenu principal : refait avec l'identité du site public (photo/carte à droite, blocs doux, pas de cartes imbriquées) -->
  <div v-else-if="profile" class="bg-white pb-20 font-display text-ink" :class="embedded ? '' : 'min-h-screen'">
    <!-- En-tête -->
    <section class="grid gap-6 px-4 pt-6 sm:px-6 lg:grid-cols-[1fr_1.04fr] lg:gap-10 lg:px-10 lg:pt-10" :class="embedded ? '!grid-cols-1 !px-4' : ''">
      <div class="flex flex-col justify-center lg:py-10">
        <div class="flex items-center gap-4">
          <div class="size-20 shrink-0 overflow-hidden rounded-full bg-mist sm:size-24">
            <img v-if="profile.profile_image_url" :src="profile.profile_image_url" :alt="`Photo de ${displayName}`" class="size-full object-cover" />
            <span v-else class="flex size-full items-center justify-center text-ink" aria-hidden="true"><UIcon :name="type === 'nurse' ? 'i-lucide-stethoscope' : type === 'pro' ? 'i-lucide-user-round' : 'i-lucide-flask-conical'" class="size-8" /></span>
          </div>
          <span class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold" :class="isAccepting ? 'bg-mint text-ink' : 'bg-mist text-ink-soft'">
            <span class="size-1.5 rounded-full" :class="isAccepting ? 'bg-primary-500' : 'bg-ink-faint'" aria-hidden="true" />{{ isAccepting ? 'Accepte les rendez-vous' : 'Indisponible pour le moment' }}
          </span>
        </div>
        <h1 class="mt-6 text-[clamp(2.25rem,4.2vw,3.5rem)] font-medium leading-[1.08] tracking-[-0.035em] text-ink">{{ displayName }}</h1>
        <p class="mt-3 text-[15px] text-ink-soft">
          <template v-if="type === 'pro' && profile.emploi">{{ profile.emploi }} · </template>
          <template v-if="profile.reviews?.stats?.total_reviews > 0">
            <UIcon name="i-lucide-star" class="inline size-4 -translate-y-px text-amber-500" aria-hidden="true" />
            {{ Number(profile.reviews.stats.average_rating).toFixed(1) }} / 5 · {{ profile.reviews.stats.total_reviews }} avis
          </template>
          <template v-else-if="type !== 'pro'">Aucun avis pour le moment</template>
          <template v-if="cityDirectoryHref && cityDirectoryLabel"> · <NuxtLink :to="cityDirectoryHref" class="font-semibold text-ink underline underline-offset-4">{{ cityDirectoryLabel }}</NuxtLink></template>
        </p>
        <div class="mt-8 flex flex-wrap items-center gap-2">
          <NuxtLink
            v-if="isAccepting"
            :to="bookingUrl"
            class="group inline-flex min-h-12 items-center gap-2 rounded-full bg-ink px-6 text-sm font-semibold text-white transition-colors hover:bg-ink/85"
          >
            Réserver une visite<UIcon name="i-lucide-arrow-right" class="size-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
          </NuxtLink>
          <span v-else class="inline-flex min-h-12 items-center rounded-full bg-mist px-6 text-sm font-semibold text-ink-faint">Réserver une visite</span>
          <PublicProfileShare v-if="shareUrl" :share-url="shareUrl" :profile-name="displayName" :profile-type="type" :address="address ?? undefined" compact />
        </div>
      </div>
      <div v-if="!embedded" class="relative min-h-[300px] overflow-hidden rounded-[22px] bg-mist lg:min-h-[440px]">
        <ClientOnly v-if="mapCenter && radiusKm != null && radiusKm > 0">
          <PublicProfileMapSquare class="absolute inset-0 size-full" :lat="mapCenter.lat" :lng="mapCenter.lng" :half-side-km="radiusKm" />
          <template #fallback><div class="absolute inset-0 flex items-center justify-center"><UIcon name="i-lucide-map-pin" class="size-8 text-ink-faint" /></div></template>
        </ClientOnly>
        <ClientOnly v-else-if="mapQuery">
          <iframe :src="mapIframeSrc" class="absolute inset-0 size-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Carte" />
        </ClientOnly>
        <img v-else :src="type === 'lab' ? '/images/landing/pexels/profil-labo.webp' : '/images/landing/pexels/profil-infirmier.webp'" alt="" class="absolute inset-0 size-full object-cover" />
        <div v-if="address || (radiusKm != null && radiusKm > 0)" class="absolute bottom-4 left-4 right-4 flex items-center gap-3 rounded-2xl bg-white p-2 pr-4 shadow-[0_6px_24px_rgb(15_31_29/0.10)] sm:right-auto">
          <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-mint text-ink" aria-hidden="true"><UIcon name="i-lucide-map-pin" class="size-4" /></span>
          <p class="min-w-0 text-sm leading-tight text-ink">
            <span class="block font-semibold">{{ type === 'nurse' ? 'Zone d’intervention' : 'Adresse' }}</span>
            <span class="block whitespace-pre-line text-ink-soft">{{ address || '' }}<template v-if="radiusKm != null && radiusKm > 0">{{ address ? ' · ' : '' }}{{ Math.round(radiusKm) }} km autour</template></span>
          </p>
        </div>
      </div>
    </section>

    <!-- Contenu -->
    <div class="mt-12 grid gap-10 px-4 sm:px-6 lg:mt-16 lg:grid-cols-[1fr_360px] lg:gap-12 lg:px-10" :class="embedded ? '!grid-cols-1 !px-4' : ''">
      <div class="min-w-0 space-y-14">
        <section v-if="aboutSectionHasContent(profile)">
          <PublicProfileBio :biography="profile.biography" :about-title="aboutTitle(profile)" />
        </section>
        <PublicProfileServices
          v-if="servicesToShow.length > 0"
          :specializations="servicesToShow"
          :title="type === 'nurse' ? 'Soins proposés' : 'Services proposés'"
          :icon="type === 'nurse' ? 'i-lucide-stethoscope' : 'i-lucide-flask-conical'"
          :narrow-panel="embedded"
        />
        <PublicProfileReviews
          v-if="type !== 'pro' && profile?.reviews"
          :reviews="profile.reviews"
          :reviewee-id="profile.id"
          :reviewee-type="type === 'nurse' ? 'nurse' : 'subaccount'"
          @submitted="$emit('review-submitted')"
        />
        <PublicProfileFAQ v-if="faqItems && faqItems.length > 0" :faq="faqItems" />
      </div>

      <aside class="space-y-3 lg:sticky lg:top-24 lg:self-start">
        <div class="rounded-[22px] bg-ink p-6 text-white">
          <p class="text-lg font-medium leading-snug">{{ isAccepting ? 'Prenez rendez-vous à domicile.' : 'Indisponible pour le moment' }}</p>
          <p class="mt-2 text-sm text-white/65">{{ acceptanceLabel }}</p>
          <NuxtLink
            v-if="isAccepting"
            :to="bookingUrl"
            class="mt-6 flex min-h-12 items-center justify-center gap-2 rounded-full bg-primary-500 text-sm font-semibold text-primary-950 transition-colors hover:bg-primary-400"
          >
            Réserver une visite<UIcon name="i-lucide-arrow-right" class="size-4" aria-hidden="true" />
          </NuxtLink>
        </div>

        <div v-if="type === 'nurse' && (profile.years_experience || profile.qualifications?.length)" class="space-y-4 rounded-[22px] bg-mist p-6">
          <div v-if="profile.years_experience" class="flex items-start gap-3">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white" aria-hidden="true"><UIcon name="i-lucide-briefcase" class="size-4" /></span>
            <div><p class="text-xs text-ink-faint">Expérience</p><p class="text-sm font-semibold">{{ yearsExperienceLabel(profile.years_experience) }}</p></div>
          </div>
          <div v-if="profile.qualifications?.length" class="flex items-start gap-3">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white" aria-hidden="true"><UIcon name="i-lucide-graduation-cap" class="size-4" /></span>
            <div>
              <p class="text-xs text-ink-faint">Diplômes et formations</p>
              <ul class="mt-1 space-y-1 text-sm font-semibold"><li v-for="q in profile.qualifications" :key="q.code">{{ q.label }}</li></ul>
            </div>
          </div>
        </div>

        <OpeningHoursWeek v-if="type === 'lab' && openingHoursRows(profile?.opening_hours).length > 0" :opening-hours="profile?.opening_hours" />

        <div v-if="hasWebsiteUrl(profile) || socialLinksCount(profile.social_links) > 0" class="rounded-[22px] bg-mist p-6">
          <p class="text-xs text-ink-faint">Site web et réseaux</p>
          <a v-if="hasWebsiteUrl(profile)" :href="normalizeUrl(profile.website_url)" target="_blank" rel="noopener noreferrer" class="mt-3 flex min-h-11 items-center justify-between gap-2 rounded-full bg-white px-4 text-sm font-semibold text-ink hover:bg-line">
            Visiter le site<UIcon name="i-lucide-arrow-up-right" class="size-4" aria-hidden="true" />
          </a>
          <div v-if="socialLinksCount(profile.social_links) > 0" class="mt-2 flex gap-2">
            <a v-if="profile.social_links?.facebook" :href="profile.social_links.facebook" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="flex size-11 items-center justify-center rounded-full bg-white text-ink hover:bg-line"><UIcon name="i-lucide-facebook" class="size-4" /></a>
            <a v-if="profile.social_links?.instagram" :href="profile.social_links.instagram" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="flex size-11 items-center justify-center rounded-full bg-white text-ink hover:bg-line"><UIcon name="i-lucide-instagram" class="size-4" /></a>
            <a v-if="profile.social_links?.linkedin" :href="profile.social_links.linkedin" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn" class="flex size-11 items-center justify-center rounded-full bg-white text-ink hover:bg-line"><UIcon name="i-lucide-linkedin" class="size-4" /></a>
          </div>
        </div>
      </aside>
    </div>
  </div>
</template>

<script setup lang="ts">
import { cityFromLocation } from '~/utils/seoText'
import { citySlugFrom } from '~/seo/citySlug'

interface FaqItem {
  question: string
  answer: string
}

defineEmits<{ 'review-submitted': [] }>()

const props = defineProps<{
  loading: boolean
  error: string | null
  profile: any
  faqItems: FaqItem[]
  /** Adresse affichée (pour infirmier : arrondissement + ville uniquement) */
  address?: string | null
  /** Centre carte (infirmier : zone de couverture) */
  mapCenter?: { lat: number; lng: number } | null
  /** Demi-côté km (centre → bord) pour la zone carrée d'intervention */
  radiusKm?: number | null
  type: 'nurse' | 'lab' | 'pro'
  /** Panneau latéral / embed : pas de plein écran ni empty state marketing */
  embedded?: boolean
  /** URL de partage explicite (ex. panneau profil depuis une autre page) */
  shareUrlOverride?: string | null
}>()

const embedded = computed(() => props.embedded === true)

const type = toRef(() => props.type)
const displayName = computed(() => props.profile?.name || `${props.profile?.first_name || ''} ${props.profile?.last_name || ''}`.trim() || 'Profil')

/** Ville seule (jamais la rue) pour le lien vers l'annuaire de la ville. */
const profileCity = computed(() => cityFromLocation(props.profile?.city_plain))

const cityDirectoryHref = computed(() => {
  if (props.type === 'pro') return null
  const citySlug = citySlugFrom(profileCity.value)
  if (!citySlug) return null
  const base = props.type === 'nurse' ? '/infirmier/ville' : '/laboratoire/ville'
  return `${base}/${encodeURIComponent(citySlug)}`
})

const cityDirectoryLabel = computed(() => profileCity.value || null)

const route = useRoute()
const config = useRuntimeConfig()
const shareUrl = computed(() => {
  const override = props.shareUrlOverride
  if (override && String(override).trim() !== '') return String(override).trim()
  const base = (config.public as { siteUrl?: string }).siteUrl || ''
  if (base) return `${base.replace(/\/$/, '')}${route.fullPath}`
  if (typeof window !== 'undefined') return window.location.href
  return ''
})

const isAccepting = computed(() => {
  if (!props.profile) return true
  return props.profile.is_accepting_appointments !== false
})

const displayNameForAcceptance = computed(() => {
  const p = props.profile
  if (!p) return 'Profil'
  if (props.type === 'nurse') {
    return `${(p.first_name || '').trim()} ${(p.last_name || '').trim()}`.trim() || p.name || 'Profil'
  }
  if (props.type === 'pro') {
    return p.name || `${(p.first_name || '').trim()} ${(p.last_name || '').trim()}`.trim() || 'Profil'
  }
  return (p.company_name || p.name || '').trim() || `${(p.first_name || '').trim()} ${(p.last_name || '').trim()}`.trim() || 'Profil'
})

const acceptanceLabel = computed(() => {
  const name = displayNameForAcceptance.value
  return isAccepting.value ? `${name} accepte les rendez-vous` : `${name} n'accepte pas les rendez-vous`
})

const { appointmentNewUrl } = useAppointmentNewUrl()
const bookingUrl = computed(() => {
  const base = appointmentNewUrl.value
  if (base !== '/rendez-vous/nouveau') return base
  if (!props.profile?.id) return '/rendez-vous/nouveau'
  const params = new URLSearchParams({
    provider_id: props.profile.id,
    provider_type: props.type,
  })
  return `/rendez-vous/nouveau?${params.toString()}`
})

const DAY_LABELS: Record<string, string> = {
  monday: 'Lundi',
  tuesday: 'Mardi',
  wednesday: 'Mercredi',
  thursday: 'Jeudi',
  friday: 'Vendredi',
  saturday: 'Samedi',
  sunday: 'Dimanche',
}

const YEARS_LABELS: Record<string, string> = {
  '1': '1 an d\'expérience',
  '3': '3 ans d\'expérience',
  '5': '5 ans d\'expérience',
  '10': '10 ans d\'expérience',
  '10_plus': 'Plus de 10 ans d\'expérience',
}

function yearsExperienceLabel(value: string): string {
  return YEARS_LABELS[value] || value
}

function socialLinksCount(links: Record<string, string> | null | undefined): number {
  if (!links || typeof links !== 'object') return 0
  return [links.facebook, links.linkedin, links.instagram].filter(Boolean).length
}

function aboutSectionHasContent(profile: any): boolean {
  return !!profile?.biography
}

function aboutTitle(profile: any): string {
  const name = profile?.name || ''
  if (props.type === 'nurse') return name ? `À propos de l'infirmier(e) à domicile ${name}` : "À propos de l'infirmier(e) à domicile"
  if (props.type === 'pro') return name ? `À propos de ${name}` : 'À propos du professionnel'
  return name ? `À propos du laboratoire ${name}` : 'À propos du laboratoire'
}

function hasWebsiteUrl(profile: any): boolean {
  const url = profile?.website_url
  return typeof url === 'string' && url.trim() !== ''
}

function normalizeUrl(url: string | null | undefined): string {
  if (!url || typeof url !== 'string') return '#'
  const u = url.trim()
  if (!u) return '#'
  return u.startsWith('http') ? u : `https://${u}`
}

function nurseExtraHasContent(profile: any): boolean {
  return hasWebsiteUrl(profile) || socialLinksCount(profile?.social_links) > 0
}

function labExtraHasContent(profile: any): boolean {
  return hasWebsiteUrl(profile) || socialLinksCount(profile?.social_links) > 0
}

function openingHoursRows(hours: Record<string, { start?: string; end?: string }> | null | undefined): { day: string; label: string; start: string; end: string }[] {
  if (!hours || typeof hours !== 'object') return []
  const order = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']
  return order.map((day) => ({
    day,
    label: DAY_LABELS[day] || day,
    start: hours[day]?.start || '',
    end: hours[day]?.end || '',
  }))
}

const servicesToShow = computed(() => {
  const p = props.profile
  if (!p) return []
  if (props.type === 'nurse' && p.specializations?.length) {
    return p.specializations.map((s: any) => ({
      id: String(s.id),
      name: String(s.name ?? ''),
      description: s.description ?? undefined,
      type: s.type === 'blood_test' ? 'blood_test' : 'nursing',
      icon: s.icon ?? null,
      image_url: s.image_url ?? null,
    }))
  }
  if (props.type === 'lab' && p.services?.length) {
    return p.services.map((s: any) => ({
      id: String(s.id),
      name: String(s.name ?? ''),
      description: s.description ?? undefined,
      type: 'blood_test',
      icon: s.icon ?? null,
      image_url: s.image_url ?? null,
    }))
  }
  return []
})

const mapQuery = computed(() => {
  if (props.mapCenter && typeof props.mapCenter.lat === 'number' && typeof props.mapCenter.lng === 'number') {
    return `${props.mapCenter.lat},${props.mapCenter.lng}`
  }
  const a = props.address?.trim()
  return a || null
})

const mapIframeSrc = computed(() => {
  const q = mapQuery.value
  if (!q) return ''
  const zoom = 9
  return `https://www.google.com/maps?q=${encodeURIComponent(q)}&z=${zoom}&output=embed`
})
</script>
