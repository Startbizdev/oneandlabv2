<template>
  <section class="rounded-[18px] bg-white ring ring-line dark:bg-gray-900 dark:ring-gray-800">
    <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
      <h2 class="font-display text-[17px] font-bold text-ink dark:text-white">{{ title }}</h2>
    </header>
    <dl class="grid grid-cols-[5.5rem_minmax(0,1fr)] gap-x-3 gap-y-3.5 px-5 py-4 text-sm">
      <template v-if="addressLine">
        <dt class="text-ink-soft">{{ addressLabel }}</dt>
        <dd class="min-w-0 text-ink dark:text-white">
          <span class="block break-words">{{ addressLine }}</span>
          <span v-if="complement" class="block text-[13px] text-ink-soft">{{ complement }}</span>
        </dd>
      </template>

      <template v-for="(entry, i) in phoneEntries" :key="entry.key">
        <dt class="text-ink-soft">{{ i === 0 ? 'Téléphone' : '' }}</dt>
        <dd class="flex min-w-0 items-start justify-between gap-2 text-ink dark:text-white">
          <span class="min-w-0">
            <span class="block tabular-nums">{{ entry.display }}</span>
            <span v-if="entry.label" class="block text-[13px] text-ink-soft">{{ entry.label }}</span>
          </span>
          <UButton
            :to="`tel:${entry.dial}`"
            color="neutral"
            variant="ghost"
            size="sm"
            square
            icon="i-lucide-phone"
            class="-my-1.5 -mr-1.5 shrink-0"
            :aria-label="`Appeler le ${entry.display}`"
          />
        </dd>
      </template>

      <template v-if="shownEmail">
        <dt class="text-ink-soft">E-mail</dt>
        <dd class="flex min-w-0 items-start justify-between gap-2 text-ink dark:text-white">
          <!-- Retour à la ligne après « @ » plutôt qu'au milieu d'un mot. -->
          <span class="min-w-0 [overflow-wrap:anywhere]">{{ emailParts[0] }}<template v-if="emailParts.length > 1">@<wbr>{{ emailParts[1] }}</template></span>
          <UButton
            :to="`mailto:${shownEmail}`"
            color="neutral"
            variant="ghost"
            size="sm"
            square
            icon="i-lucide-mail"
            class="-my-1.5 -mr-1.5 shrink-0"
            aria-label="Écrire un e-mail"
          />
        </dd>
      </template>

      <p v-if="!addressLine && !phoneEntries.length && !shownEmail" class="col-span-2 text-ink-soft">Aucune coordonnée renseignée.</p>
    </dl>
  </section>
</template>

<script setup lang="ts">
import { PATIENT_PHONE_LABELS, type PatientPhone } from '@oneandlab/shared-types'
import { formatFrenchPhoneDisplay } from '@oneandlab/shared-utils'
import { apiFetch } from '~/utils/api'
import { isTechnicalPatientEmail } from '~/utils/patient-address-rdv'

/** Coordonnées d'une fiche : adresse, téléphones (principal + autres numéros du patient) et e-mail. */
const props = withDefaults(defineProps<{
  title?: string
  addressLabel?: string
  address?: string | null
  complement?: string | null
  phone?: string | null
  phoneLabel?: string | null
  email?: string | null
  /** Charge les autres numéros du patient (GET /patients/{id}/phones). */
  phonesPatientId?: string | null
}>(), {
  title: 'Coordonnées',
  addressLabel: 'Adresse',
  address: null,
  complement: null,
  phone: null,
  phoneLabel: null,
  email: null,
  phonesPatientId: null,
})

const extraPhones = ref<PatientPhone[]>([])

const addressLine = computed(() => props.address?.trim() || '')
const shownEmail = computed(() => (props.email && !isTechnicalPatientEmail(props.email) ? props.email : ''))

function labelFr(label: PatientPhone['label']): string {
  return PATIENT_PHONE_LABELS.find((item) => item.value === label)?.label_fr ?? 'Autre'
}

const phoneEntries = computed(() => {
  const list: { key: string; display: string; dial: string; label: string | null }[] = []
  if (props.phone?.trim()) {
    list.push({ key: 'main', display: formatFrenchPhoneDisplay(props.phone), dial: props.phone.replace(/\s/g, ''), label: props.phoneLabel })
  }
  for (const p of extraPhones.value) {
    list.push({ key: p.id, display: formatFrenchPhoneDisplay(p.phone), dial: p.phone.replace(/\s/g, ''), label: labelFr(p.label) })
  }
  return list
})

async function loadPhones() {
  extraPhones.value = []
  if (!props.phonesPatientId) return
  try {
    const res = await apiFetch<{ success: boolean; data?: PatientPhone[] }>(`/patients/${encodeURIComponent(props.phonesPatientId)}/phones`)
    if (res.success && Array.isArray(res.data)) extraPhones.value = res.data
  } catch {
    // Numéros supplémentaires facultatifs : la carte reste lisible sans eux.
  }
}

watch(() => props.phonesPatientId, () => { void loadPhones() }, { immediate: true })
defineExpose({ reloadPhones: loadPhones })

const emailParts = computed(() => {
  const value = String(shownEmail.value ?? '')
  const at = value.indexOf('@')
  return at > 0 ? [value.slice(0, at), value.slice(at + 1)] : [value]
})
</script>
