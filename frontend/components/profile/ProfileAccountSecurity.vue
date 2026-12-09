<template>
  <UCard>
    <template #header>
      <CardHeader
        title="Connexion et sécurité"
        description="Le mot de passe est facultatif : vous pouvez toujours vous connecter avec un code reçu par email."
      />
    </template>

    <UAlert
      v-if="mustChange"
      color="warning"
      variant="subtle"
      class="mb-4"
      title="Pour continuer, choisissez un nouveau mot de passe."
    />

    <form class="space-y-4" @submit.prevent="onSubmit">
      <UFormField v-if="hasPassword" label="Mot de passe actuel" name="current_password">
        <PasswordInput v-model="currentPassword" autocomplete="current-password" />
      </UFormField>

      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <UFormField :label="hasPassword ? 'Nouveau mot de passe' : 'Mot de passe'" name="new_password">
          <PasswordInput v-model="newPassword" autocomplete="new-password" />
        </UFormField>

        <UFormField label="Confirmation" name="confirm_password">
          <PasswordInput v-model="confirmPassword" autocomplete="new-password" />
        </UFormField>
      </div>

      <p v-if="validationError" role="alert" class="text-sm text-error">{{ validationError }}</p>

      <div class="flex flex-wrap items-center gap-3">
        <UButton type="submit" color="neutral" variant="outline" :loading="loading">
          {{ hasPassword ? 'Changer le mot de passe' : 'Créer mon mot de passe' }}
        </UButton>
        <UButton v-if="hasPassword" color="neutral" variant="link" class="px-1" type="button" :loading="resetLoading" @click="sendResetEmail">
          Mot de passe oublié ?
        </UButton>
      </div>
    </form>
  </UCard>
</template>

<script setup lang="ts">
import { validatePasswordStrength, passwordsMatch } from '@oneandlab/shared-utils'

const { user, updatePassword, forgotPassword, fetchCurrentUser } = useAuth()
const toast = useAppToast()
const route = useRoute()
const router = useRouter()

const currentPassword = ref('')
const newPassword = ref('')
const confirmPassword = ref('')
const loading = ref(false)
const resetLoading = ref(false)
const validationError = ref('')

const hasPassword = computed(() => Boolean(user.value?.has_password))
const mustChange = computed(
  () => Boolean(user.value?.must_change_password) || route.query.changePassword === '1',
)

onMounted(async () => {
  await fetchCurrentUser()
})

async function onSubmit() {
  validationError.value = ''
  const check = validatePasswordStrength(newPassword.value, user.value?.email)
  if (!check.valid) {
    validationError.value = check.error || 'Mot de passe invalide'
    return
  }
  if (!passwordsMatch(newPassword.value, confirmPassword.value)) {
    validationError.value = 'Les mots de passe ne correspondent pas'
    return
  }

  loading.value = true
  try {
    const result = await updatePassword({
      new_password: newPassword.value,
      confirm_password: confirmPassword.value,
      ...(hasPassword.value ? { current_password: currentPassword.value } : {}),
    })
    if (result.success) {
      toast.add({ title: 'Mot de passe enregistré', color: 'green' })
      currentPassword.value = ''
      newPassword.value = ''
      confirmPassword.value = ''
      if (route.query.changePassword) {
        await router.replace('/profile')
      }
    } else {
      validationError.value = result.error || 'Erreur'
    }
  } finally {
    loading.value = false
  }
}

async function sendResetEmail() {
  const email = user.value?.email
  if (!email) return
  resetLoading.value = true
  try {
    await forgotPassword(email)
    toast.add({
      title: 'Email envoyé',
      description: 'Consultez votre boîte de réception pour réinitialiser votre mot de passe.',
      color: 'green',
    })
  } finally {
    resetLoading.value = false
  }
}
</script>
