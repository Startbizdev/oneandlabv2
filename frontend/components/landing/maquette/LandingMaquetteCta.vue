<template>
  <section class="px-4 pb-6 sm:px-6 lg:px-10">
    <div v-reveal class="mx-auto grid max-w-[1600px] gap-2 overflow-hidden rounded-[24px] bg-ink p-2 lg:grid-cols-[1.1fr_1fr]">
      <div class="relative flex flex-col justify-center overflow-hidden rounded-[18px] px-6 py-12 sm:px-10 lg:px-14 lg:py-16">
        <div class="pointer-events-none absolute -left-24 -top-24 size-72 rounded-full bg-primary-500/20 blur-3xl" aria-hidden="true" />
        <div class="relative">
          <h2 class="max-w-[16ch] text-[clamp(1.875rem,3.4vw,2.875rem)] font-medium leading-[1.12] tracking-[-0.03em] text-white">
            Votre prochain soin <span class="inline-block rounded-[0.22em] bg-primary-500/25 px-[0.14em] pb-[0.04em] leading-[1.05]">commence ici.</span>
          </h2>
          <p class="mt-5 max-w-[42ch] text-[15px] leading-relaxed text-white/65">Choisissez vos soins et vos disponibilités. Vous pourrez vérifier votre demande avant de l’envoyer.</p>
          <div class="mt-8">
            <LandingPillButton :to="appointmentNewUrl" label="Prendre rendez-vous" arrow />
          </div>
          <LandingAppBadges dark class="mt-10" />
        </div>
      </div>
      <div class="relative min-h-[320px] overflow-hidden rounded-[18px] lg:min-h-[480px]">
        <img src="/images/landing/pexels/soin-domicile-senior.webp" alt="Soignante prenant la tension d’une patiente à son domicile" class="absolute inset-0 size-full object-cover object-[center_35%]" loading="lazy" width="900" height="1200" />
        <div class="absolute bottom-4 left-4 flex items-center gap-3 rounded-2xl bg-white p-2 pr-4 shadow-[0_6px_24px_rgb(15_31_29/0.10)]">
          <span class="flex size-9 items-center justify-center rounded-xl bg-mint text-ink" aria-hidden="true"><UIcon name="i-lucide-calendar-check" class="size-4" /></span>
          <p class="text-sm font-semibold leading-tight text-ink">La confirmation du professionnel</p>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
const { appointmentNewUrl } = useAppointmentNewUrl();
</script>
