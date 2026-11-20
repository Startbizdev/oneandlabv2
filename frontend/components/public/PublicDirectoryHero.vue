<template>
  <section class="mx-auto max-w-[1600px] px-4 pb-12 pt-8 sm:px-6 lg:px-10 lg:pb-16 lg:pt-12">
    <div class="grid items-stretch gap-10 lg:grid-cols-[1.3fr_1fr] lg:gap-12">
      <div class="flex flex-col justify-center lg:py-6">
        <div class="flex animate-fade-up flex-wrap items-center gap-3">
          <h1 class="inline-flex items-center gap-2 rounded-full bg-mist px-3 py-1.5 text-xs font-medium text-ink-soft">
            <span class="size-1.5 rounded-full bg-primary-500" aria-hidden="true" />{{ kind === 'nurses' ? 'Annuaire des infirmiers à domicile' : 'Annuaire des laboratoires (prélèvement à domicile)' }}
          </h1>
          <span class="rounded-full bg-mint px-3 py-1.5 text-xs font-medium text-ink">À domicile</span>
        </div>
        <p class="mt-6 animate-fade-up text-[clamp(2.375rem,5vw,4rem)] font-medium leading-[1.05] tracking-[-0.04em] text-ink text-balance [animation-delay:80ms]">
          {{ kind === 'nurses' ? 'Un infirmier.' : 'Un laboratoire.' }} <LandingMark>Près de chez vous.</LandingMark>
        </p>
        <p class="mt-6 max-w-[48ch] animate-fade-up text-base leading-relaxed text-ink-soft sm:text-lg [animation-delay:160ms]">
          {{ kind === 'nurses' ? 'Découvrez les professionnels et trouvez un contact pour vos soins à domicile.' : 'Découvrez les laboratoires pour organiser votre prise de sang à domicile.' }}
        </p>
        <form
          class="mt-8 flex animate-fade-up items-center gap-3 rounded-full bg-mist p-1.5 pl-5 transition-shadow focus-within:shadow-[0_0_0_2px_var(--color-primary-500)] [animation-delay:240ms]"
          role="search"
          @submit.prevent="emit('search', search.trim())"
        >
          <UIcon name="i-lucide-map-pin" class="size-5 shrink-0 text-ink-soft" aria-hidden="true" />
          <div class="min-w-0 flex-1">
            <label for="directory-city" class="block text-[11px] font-semibold text-ink-soft">Dans quelle ville ?</label>
            <input
              id="directory-city"
              v-model="search"
              type="search"
              placeholder="Ex. Paris, Lyon, Marseille"
              autocomplete="address-level2"
              class="w-full bg-transparent text-[15px] text-ink outline-none placeholder:text-ink-faint"
            />
          </div>
          <button
            type="submit"
            aria-label="Rechercher les professionnels"
            class="flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-full bg-ink px-4 text-sm font-semibold text-white transition-colors hover:bg-ink/90 sm:px-5"
          >
            <UIcon name="i-lucide-arrow-right" class="size-5" /><span class="hidden sm:inline">Rechercher</span>
          </button>
        </form>
        <div class="mt-4 flex flex-col gap-1 text-sm text-ink-soft">
          <button v-if="city" type="button" class="inline-flex min-h-11 items-center self-start hover:text-ink" @click="search = ''; emit('search', '')">Effacer le filtre « {{ city }} »</button>
          <NuxtLink :to="appointmentUrl" class="inline-flex min-h-11 flex-wrap items-center gap-1 self-start hover:text-ink">
            Vous préférez réserver directement ? <span class="font-semibold text-ink">Prendre rendez-vous →</span>
          </NuxtLink>
        </div>
      </div>
      <div class="relative hidden min-h-[420px] animate-photo-in overflow-hidden rounded-[22px] bg-mist md:block">
        <img
          :src="kind === 'nurses' ? '/images/landing/pexels/annuaire-infirmiers.webp' : '/images/landing/pexels/annuaire-labos.webp'"
          alt=""
          class="absolute inset-0 size-full object-cover"
          width="900"
          height="1200"
        />
        <div class="absolute bottom-5 right-5 flex items-center gap-3 rounded-2xl bg-white p-2 pr-4 shadow-[0_6px_24px_rgb(15_31_29/0.08)]">
          <span class="flex size-10 items-center justify-center rounded-xl bg-mint text-ink" aria-hidden="true">
            <UIcon :name="kind === 'nurses' ? 'i-lucide-stethoscope' : 'i-lucide-droplet'" class="size-4" />
          </span>
          <p class="text-sm leading-tight text-ink">Le bon contact.<br /><strong class="font-semibold">Au plus près de vous.</strong></p>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
defineProps<{ kind: 'nurses' | 'labs'; city: string; appointmentUrl: string }>();
const emit = defineEmits<{ search: [city: string] }>();
const search = ref('');
</script>
