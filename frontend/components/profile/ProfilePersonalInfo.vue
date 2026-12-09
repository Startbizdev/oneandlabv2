<template>
  <UCard :ui="embedded ? { root: 'rounded-none bg-transparent shadow-none ring-0 divide-y-0', body: 'p-0 sm:p-0' } : undefined">
    <template v-if="!embedded" #header>
      <CardHeader
        icon="i-lucide-user"
        title="Informations personnelles"
        :description="description ?? 'Vos coordonnées et informations de contact.'"
      />
    </template>

    <UForm
      :state="form"
      @submit="handleSubmit"
      class="space-y-4"
    >
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <FormInput
          v-if="isLabOrSubaccount"
          v-model="form.name"
          label="Nom du laboratoire / Raison sociale"
          name="name"
          placeholder="Laboratoire Dupont"
          :required="true"
        />

        <FormInput
          v-model="form.first_name"
          label="Prénom"
          name="first_name"
          placeholder="Votre prénom"
          :required="true"
        />

        <FormInput
          v-model="form.last_name"
          label="Nom"
          name="last_name"
          placeholder="Votre nom"
          :required="true"
        />

        <UFormField label="Email" name="email" :required="!emailReadonly && !emailOptional">
          <div
            v-if="emailReadonly && isPatient && isTechnicalPatientEmail(form.email)"
            class="w-full rounded-md border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 px-3 py-2.5 text-base text-gray-900 dark:text-white min-h-[4rem] whitespace-pre-wrap break-words"
          >
            {{ patientEmailReadonlyShown }}
          </div>
          <UInput
            v-else
            v-model="form.email"
            type="email"
            size="xl"
            class="w-full"
            :class="emailReadonly ? 'bg-gray-50 dark:bg-gray-900' : ''"
            :readonly="emailReadonly"
            :placeholder="emailReadonly ? undefined : 'email@exemple.fr'"
          >
            <template v-if="emailReadonly" #trailing>
              <UIcon name="i-lucide-lock" class="w-5 h-5 text-gray-400" />
            </template>
          </UInput>
          <template v-if="emailReadonly" #help>
            <span class="text-xs text-gray-500 dark:text-gray-400">
              <template v-if="isPatient && isTechnicalPatientEmail(form.email)">
                Compte sans e-mail personnel : les notifications utilisent l’adresse du professionnel indiquée ci-dessus.
              </template>
              <template v-else>
                L'email ne peut pas être modifié
              </template>
            </span>
          </template>
          <template v-else-if="emailOptional" #help>
            <span class="text-xs text-gray-500 dark:text-gray-400">
              Optionnel : si le patient n’a pas d’e-mail, les notifications peuvent utiliser votre adresse professionnelle.
            </span>
          </template>
        </UFormField>

        <FormInput
          v-model="form.phone"
          label="Téléphone"
          name="phone"
          type="tel"
          placeholder="+33 6 XX XX XX XX"
        />

        <FormInput
          v-if="isNurse"
          v-model="form.rpps"
          label="RPPS ou Adeli"
          name="rpps"
          placeholder="9 chiffres (Adeli) ou 11 chiffres (RPPS)"
          hint="9 chiffres (Adeli) ou 11 chiffres (RPPS) — un seul numéro"
          :maxlength="11"
        />

        <!-- La note reste collée à son champ (dans la grille à 2 colonnes, elle partait dans la colonne voisine). -->
        <div v-if="isPro" class="flex flex-col gap-1">
          <ProEmploiField
            :model-value="form.emploi ?? ''"
            :disabled="emploiLocked"
            :placeholder="emploiLocked ? 'Non renseignée' : undefined"
            @update:model-value="form.emploi = $event"
          />
          <p v-if="emploiLocked" class="text-xs text-ink-soft">
            Modifiable uniquement par l’équipe Cary.
          </p>
        </div>

        <FormInput
          v-if="isPro"
          v-model="form.rpps"
          :label="isProIpa ? PROFESSIONAL_ID_LABEL : 'Numéro RPPS'"
          name="rpps"
          :placeholder="isProIpa ? '9 chiffres (Adeli) ou 11 chiffres (RPPS)' : '12345678901'"
          :hint="isProIpa ? '9 chiffres (Adeli) ou 11 chiffres (RPPS) — un seul numéro' : undefined"
          :maxlength="isProIpa ? 11 : undefined"
        />

        <FormInput
          v-if="isLabOrSubaccount"
          v-model="form.siret"
          label="SIRET"
          name="siret"
          placeholder="123 456 789 00012"
        />
      </div>

      <!-- Patient : naissance et genre côte à côte, NIR sur toute la largeur (même grille que l'identité). -->
      <div v-if="isPatient" class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <UFormField label="Date de naissance" name="birth_date">
          <BirthdayPicker v-model="form.birth_date" />
        </UFormField>
        <UFormField label="Genre" name="gender">
          <USelect
            :model-value="form.gender ?? undefined"
            @update:model-value="form.gender = $event ?? null"
            :items="[...GENDER_OPTIONS] as Array<{ label: string; value: string }>"
            placeholder="Facultatif"
            size="xl"
            class="w-full"
          />
        </UFormField>
        <FormInput
          v-model="form.nir"
          class="md:col-span-2"
          label="N° de sécurité sociale (NIR)"
          name="nir"
          placeholder="15 chiffres, sur votre carte Vitale"
        />
      </div>

      <UFormField
        v-if="isNurse"
        label="Genre"
        name="gender"
        :required="true"
      >
        <USelect
          :model-value="form.gender ?? undefined"
          @update:model-value="form.gender = $event ?? null"
          :items="[...GENDER_OPTIONS] as Array<{ label: string; value: string }>"
          placeholder="Homme, femme ou autre (matching des RDV soins)"
          size="xl"
          class="w-full"
        />
        <template #hint>
          <span class="text-xs text-gray-500 dark:text-gray-400">
            Utilisé pour proposer votre profil lorsque le patient demande une infirmière ou un infirmier.
          </span>
        </template>
      </UFormField>

      <AddressSelector
        :model-value="form.address ? { ...form.address, label: form.address.label ?? '' } : null"
        @update:model-value="form.address = $event"
        label="Adresse"
        :show-complement="isPatient"
        :complement-value="form.address_complement ?? ''"
        @update:complement="form.address_complement = $event"
      />

      <div
        v-if="!noActions"
        class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800"
      >
        <UButton
          variant="outline"
          color="neutral"
          size="lg"
          @click="$emit('reset')"
          :disabled="isSaving"
        >
          Annuler
        </UButton>
        <UButton
          type="submit"
          size="lg"
          :loading="isSaving"
          icon="i-lucide-check"
        >
          Enregistrer
        </UButton>
      </div>
    </UForm>
  </UCard>
</template>

<script setup lang="ts">
import { watch, nextTick, computed } from 'vue'
import type { ProfileForm } from '~/types/profile'
import { GENDER_OPTIONS } from '~/types/profile'
import { isTechnicalPatientEmail, patientUiEmailLine } from '~/utils/patient-address-rdv'
import { isProIpaEmploi, PROFESSIONAL_ID_LABEL } from '@oneandlab/shared-types'
import ProEmploiField from '~/components/profile/ProEmploiField.vue'

interface Props {
  modelValue: ProfileForm
  role: string
  /** Si false, l'email est éditable (ex. création d'un préleveur par le lab). */
  emailReadonly?: boolean
  isSaving?: boolean
  /** Masquer les boutons Annuler / Enregistrer (sauvegarde globale en bas de page) */
  noActions?: boolean
  /** Création patient par pro/nurse : email non obligatoire */
  emailOptional?: boolean
  /** La profession ne peut plus être changée après inscription, sauf admin. */
  emploiLocked?: boolean
  /** Sous-titre de la carte (fiche d'un tiers : pas de « Vos »). */
  description?: string
  /** Dans un panneau latéral : sans cadre ni en-tête de carte. */
  embedded?: boolean
}

interface Emits {
  (e: 'update:modelValue', form: ProfileForm): void
  (e: 'save', form: ProfileForm): void
  (e: 'reset'): void
}

const props = withDefaults(defineProps<Props>(), { emailReadonly: true, emailOptional: false, emploiLocked: false, embedded: false })
const emit = defineEmits<Emits>()

const defaultForm = (): ProfileForm => ({
  first_name: '',
  last_name: '',
  email: '',
  email_display: null,
  phone: null,
  name: '',
  rpps: '',
  siret: '',
  adeli: '',
  emploi: null,
  birth_date: null,
  nir: null,
  gender: null,
  address: null,
  address_complement: null,
})

const form = ref<ProfileForm>({
  ...defaultForm(),
  ...(props.modelValue && typeof props.modelValue === 'object' ? props.modelValue : {}),
})

const patientEmailReadonlyShown = computed(() =>
  patientUiEmailLine({
    email: form.value.email,
    email_display: form.value.email_display ?? null,
  }),
)

// Flag pour couper la boucle infinie : quand le parent met à jour modelValue en réponse
// à notre emit, on ne doit pas ré-émettre update:modelValue (sinon : boucle infinie qui freeze la page)
let _suppressEmit = false

watch(() => props.modelValue, (val) => {
  if (!val || typeof val !== 'object') return
  _suppressEmit = true
  const base = form.value != null && typeof form.value === 'object' ? form.value : defaultForm()
  form.value = { ...base, ...val }
  nextTick(() => { _suppressEmit = false })
}, { deep: true })

// Synchroniser les saisies vers le parent (v-model) pour que les computed côté parent soient à jour (ex. proCanSubmitCreatePatient)
watch(() => form.value, (val) => {
  if (_suppressEmit) return
  if (!val || typeof val !== 'object') return
  emit('update:modelValue', { ...val })
}, { deep: true })

const isPatient = computed(() => props.role === 'patient')
const isNurse = computed(() => props.role === 'nurse')
const isPro = computed(() => props.role === 'pro')
const isProIpa = computed(() => isPro.value && isProIpaEmploi(form.value.emploi))
const isLab = computed(() => props.role === 'lab')
const isLabOrSubaccount = computed(() => props.role === 'lab' || props.role === 'subaccount')

function handleSubmit() {
  const val = form.value
  emit('save', val != null && typeof val === 'object' ? { ...val } : defaultForm())
}

function getFormData(): ProfileForm {
  const val = form.value
  return val != null && typeof val === 'object' ? { ...val } : defaultForm()
}

defineExpose({ getFormData })
</script>
