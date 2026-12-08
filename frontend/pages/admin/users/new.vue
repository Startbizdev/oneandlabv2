<template>
  <AppPageShell max-width="5xl">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Nouvel utilisateur"
        description="Accès et profil du collaborateur ou du client."
        :actions="[{ label: 'Retour', icon: 'i-lucide-arrow-left', variant: 'ghost', color: 'neutral', to: '/admin/users' }]"
      />
    </template>

    <UCard>
      <form class="space-y-8" @submit.prevent="submit">
        <section class="space-y-4">
          <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">Informations générales</h2>
          <UFormField label="Rôle" required help="Le rôle définit les menus accessibles. Infirmiers et laboratoires choisissent ensuite leurs soins.">
            <USelect v-model="form.role" :items="roleOptions" placeholder="Sélectionner un rôle" />
          </UFormField>
          <UFormField v-if="isEntityRole" label="Nom de l'entité (laboratoire / société)" required>
            <UInput v-model="form.company_name" placeholder="Laboratoire Central" />
          </UFormField>
          <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <UFormField label="Prénom" required>
              <UInput v-model="form.first_name" placeholder="Jean" autocomplete="off" />
            </UFormField>
            <UFormField label="Nom" required>
              <UInput v-model="form.last_name" placeholder="Dupont" autocomplete="off" />
            </UFormField>
          </div>
        </section>

        <section class="space-y-4 border-t border-default pt-6">
          <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">Contact et accès</h2>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <UFormField label="Email professionnel" required>
              <UInput v-model="form.email" type="email" icon="i-lucide-mail" placeholder="email@exemple.fr" autocomplete="off" />
            </UFormField>
            <UFormField label="Téléphone">
              <UInput v-model="form.phone" type="tel" icon="i-lucide-phone" placeholder="06 12 34 56 78" autocomplete="off" />
            </UFormField>
          </div>
        </section>

        <section v-if="showAddressBlock" class="space-y-4 border-t border-default pt-6">
          <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">Adresse</h2>
          <AddressSelector
            v-model="form.address"
            label="Adresse"
            :show-complement="roleStr === 'patient'"
            :complement-value="form.address_complement"
            @update:complement="form.address_complement = $event"
          />
        </section>

        <section v-if="roleStr === 'pro'" class="space-y-4 border-t border-default pt-6">
          <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">Profession</h2>
          <ProEmploiField v-model="form.emploi" />
          <UFormField label="Numéro RPPS">
            <UInput v-model="form.rpps" icon="i-lucide-id-card" placeholder="12345678901" maxlength="11" />
          </UFormField>
        </section>

        <section v-if="roleStr === 'subaccount' || roleStr === 'preleveur'" class="space-y-4 border-t border-default pt-6">
          <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">Rattachement</h2>
          <UFormField label="Laboratoire de rattachement">
            <USelectMenu
              v-model="form.lab_id"
              :items="labItems"
              value-key="value"
              icon="i-lucide-building"
              placeholder="Choisir un laboratoire"
              :search-input="{ placeholder: 'Chercher un laboratoire…' }"
            />
          </UFormField>
        </section>

        <section v-if="roleStr === 'nurse' || roleStr === 'lab'" class="space-y-4 border-t border-default pt-6">
          <h2 class="font-display text-[15px] font-bold text-ink dark:text-white">Expertise et soins</h2>
          <UFormField v-if="roleStr === 'nurse'" label="RPPS ou Adeli">
            <UInput v-model="form.rpps" icon="i-lucide-id-card" placeholder="9 chiffres (Adeli) ou 11 chiffres (RPPS)" maxlength="11" />
          </UFormField>
          <UFormField label="Types de soins proposés">
            <div class="overflow-hidden rounded-xl border border-default">
              <div class="border-b border-default p-2">
                <UInput v-model="careTypesSearch" icon="i-lucide-search" placeholder="Filtrer les soins" variant="none" />
              </div>
              <ul class="max-h-64 divide-y divide-default overflow-y-auto">
                <li v-for="cat in filteredCareCategories" :key="cat.id" class="flex items-center justify-between gap-3 px-4 py-2.5">
                  <span class="text-sm text-default">{{ cat.name }}</span>
                  <USwitch
                    :model-value="!!(carePreferencesMap[cat.id] ?? false)"
                    :aria-label="cat.name"
                    @update:model-value="carePreferencesMap[cat.id] = !!$event"
                  />
                </li>
              </ul>
            </div>
          </UFormField>
        </section>

        <div class="flex items-center justify-end gap-3 border-t border-default pt-6">
          <UButton variant="ghost" color="neutral" to="/admin/users">Annuler</UButton>
          <UButton type="submit" :loading="saving" :disabled="!canSubmit || saving">Créer l'utilisateur</UButton>
        </div>
      </form>
    </UCard>
  </AppPageShell>
</template>

<script setup lang="ts">
import { apiFetch } from '~/utils/api'
import ProEmploiField from '~/components/profile/ProEmploiField.vue'
import { splitProfessionalId } from '@oneandlab/shared-types'

definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: ['super_admin'],
})

const toast = useAppToast()

const form = reactive({
  role: 'patient',
  email: '',
  first_name: '',
  last_name: '',
  company_name: '',
  phone: '',
  adeli: '',
  rpps: '',
  emploi: '' as string,
  lab_id: '',
  address: null as { label: string; lat?: number; lng?: number; street?: string; city?: string; postcode?: string } | null,
  address_complement: '' as string,
})

const saving = ref(false)
const labs = ref<any[]>([])
const careCategories = ref<any[]>([])
const carePreferencesMap = ref<Record<string, boolean>>({})
const careTypesSearch = ref('')

const roleOptions = [
  { label: 'Patient', value: 'patient' },
  { label: 'Professionnel Santé', value: 'pro' },
  { label: 'Infirmier', value: 'nurse' },
  { label: 'Laboratoire', value: 'lab' },
  { label: 'Sous-compte Laboratoire', value: 'subaccount' },
  { label: 'Préleveur', value: 'preleveur' },
  { label: 'Super Admin', value: 'super_admin' },
]

const roleStr = computed(() => {
  if (!form.role) return ''
  return typeof form.role === 'string' ? form.role : (form.role as any).value
})

const isEntityRole = computed(() => roleStr.value === 'lab' || roleStr.value === 'subaccount')

const showAddressBlock = computed(() =>
  ['patient', 'pro', 'nurse'].includes(roleStr.value)
)

const canSubmit = computed(() => {
  const hasEmail = !!form.email?.trim()
  const hasRole = !!roleStr.value
  if (!hasEmail || !hasRole) return false
  if (isEntityRole.value) return !!form.company_name?.trim()
  return !!form.first_name?.trim() && !!form.last_name?.trim()
})

/** Laboratoires parents (liste avec recherche intégrée). */
const labItems = computed(() =>
  labs.value.map((l) => ({ label: String(l.company_name || l.email || l.id), value: String(l.id) })),
)

const filteredCareCategories = computed(() => {
  const q = careTypesSearch.value.toLowerCase().trim()
  if (!q) return careCategories.value
  return careCategories.value.filter((c) => c.name?.toLowerCase().includes(q))
})


async function loadDependencies() {
  try {
    const [labsRes, catsRes] = await Promise.all([
      apiFetch('/users?role=lab&limit=200', { method: 'GET' }),
      apiFetch('/categories?include_inactive=true', { method: 'GET' }),
    ])
    if (labsRes?.success && Array.isArray(labsRes.data)) labs.value = labsRes.data
    if (catsRes?.success && Array.isArray(catsRes.data)) {
      careCategories.value = catsRes.data
      const initialMap: Record<string, boolean> = {}
      catsRes.data.forEach((c: any) => {
        if (c?.id) initialMap[c.id] = true
      })
      carePreferencesMap.value = initialMap
    }
  } catch (e) {
    console.error('Erreur chargement:', e)
  }
}

async function submit() {
  if (!canSubmit.value) return
  saving.value = true
  try {
    const currentRole = roleStr.value
    const isEntity = isEntityRole.value
    const body: any = {
      email: form.email.trim(),
      first_name: isEntity ? '' : form.first_name.trim(),
      last_name: isEntity ? form.company_name.trim() : form.last_name.trim(),
      role: currentRole,
      phone: form.phone?.trim() || undefined,
    }
    if (isEntity) body.company_name = form.company_name.trim()
    if ((currentRole === 'subaccount' || currentRole === 'preleveur') && form.lab_id) body.lab_id = form.lab_id

    const response = await apiFetch('/users', { method: 'POST', body })
    if (!response?.success) {
      throw new Error((response as any)?.error || 'Erreur lors de la création')
    }

    const newUserId = (response as any)?.data?.id
    if (newUserId) {
      const updates = []
      const updateBody: Record<string, unknown> = {}
      if (currentRole === 'nurse' && form.rpps?.trim()) {
        const split = splitProfessionalId(form.rpps)
        updateBody.rpps = split.rpps
        updateBody.adeli = split.adeli
      }
      if (currentRole === 'pro') {
        if (form.rpps?.replace(/\s/g, '')) updateBody.rpps = form.rpps.replace(/\s/g, '')
        if (form.emploi?.trim()) updateBody.emploi = form.emploi.trim()
      }
      if (form.address && typeof form.address === 'object' && form.address.label?.trim()) {
        const addressPayload = {
          label: form.address.label.trim(),
          lat: form.address.lat,
          lng: form.address.lng,
        }
        if (currentRole === 'patient' && form.address_complement?.trim()) {
          (addressPayload as Record<string, unknown>).complement = form.address_complement.trim()
        }
        updateBody.address = addressPayload
      }
      if (Object.keys(updateBody).length > 0) {
        updates.push(apiFetch(`/users/${newUserId}`, { method: 'PUT', body: updateBody }))
      }
      const carePrefs = carePreferencesMap.value != null && typeof carePreferencesMap.value === 'object' ? carePreferencesMap.value : {}
      const hasPrefs = Object.keys(carePrefs).length > 0
      if ((currentRole === 'lab' || currentRole === 'nurse') && hasPrefs) {
        const prefs = Object.entries(carePrefs)
          .filter(([id]) => id !== 'undefined')
          .map(([category_id, is_enabled]) => ({ category_id, is_enabled }))
        const endpoint = currentRole === 'lab' ? 'lab-category-preferences' : 'nurse-category-preferences'
        updates.push(
          apiFetch(`/users/${newUserId}/${endpoint}`, { method: 'PUT', body: { preferences: prefs } })
        )
      }
      if (updates.length > 0) await Promise.all(updates)
    }

    toast.add({ title: 'Utilisateur créé avec succès', color: 'green', icon: 'i-lucide-check-circle' })
    await navigateTo('/admin/users')
  } catch (err: any) {
    toast.add({
      title: 'Erreur',
      description: err?.message || 'Une erreur est survenue.',
      color: 'red',
    })
  } finally {
    saving.value = false
  }
}

onMounted(loadDependencies)
</script>

