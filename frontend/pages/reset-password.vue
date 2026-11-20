<template>
  <div>
    <div>
      <div>
        <h1 class="text-[clamp(2rem,3.4vw,2.75rem)] font-medium leading-[1.1] tracking-[-0.03em] text-ink">Choisissez un nouveau mot de passe</h1>
        <p class="mt-3 text-[15px] leading-relaxed text-ink-soft">Au moins 8 caractères, une lettre et un chiffre.</p>

        <div class="mt-4 flex gap-2">
          <UButton
            size="xs"
            :variant="useCode ? 'solid' : 'outline'"
            @click="($event) => { useCode = true }"
          >
            J'ai reçu un code
          </UButton>
          <UButton
            size="xs"
            :variant="!useCode ? 'solid' : 'outline'"
            @click="($event) => { useCode = false }"
          >
            Lien email
          </UButton>
        </div>

        <form class="mt-5 space-y-4" @submit.prevent="onSubmit">
          <UFormField v-if="useCode" label="Email" name="email">
            <UInput v-model="email" type="email" autocomplete="email" class="w-full" />
          </UFormField>
          <UFormField v-if="useCode" label="Code à 6 chiffres" name="code">
            <UInput v-model="code" maxlength="6" class="w-full font-mono" />
          </UFormField>
          <UFormField label="Nouveau mot de passe" name="new_password">
            <PasswordInput v-model="newPassword" autocomplete="new-password" />
          </UFormField>
          <UFormField label="Confirmation" name="confirm_password">
            <PasswordInput v-model="confirmPassword" autocomplete="new-password" />
          </UFormField>
          <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
          <UButton type="submit" block color="neutral" size="lg" class="rounded-full" :loading="loading">Enregistrer</UButton>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { validatePasswordStrength, passwordsMatch } from '@oneandlab/shared-utils'

definePageMeta({ layout: 'auth' })

const route = useRoute()
const router = useRouter()
const { resetPassword } = useAuth()
const toast = useAppToast()

const token = computed(() => String(route.query.token ?? ''))
const useCode = ref(!token.value)
const email = ref('')
const code = ref('')
const newPassword = ref('')
const confirmPassword = ref('')
const loading = ref(false)
const error = ref('')

async function onSubmit() {
  error.value = ''
  const check = validatePasswordStrength(newPassword.value, email.value || undefined)
  if (!check.valid) {
    error.value = check.error || 'Mot de passe invalide'
    return
  }
  if (!passwordsMatch(newPassword.value, confirmPassword.value)) {
    error.value = 'Les mots de passe ne correspondent pas'
    return
  }
  loading.value = true
  try {
    const result = await resetPassword({
      new_password: newPassword.value,
      confirm_password: confirmPassword.value,
      ...(useCode.value
        ? { code: code.value.trim(), email: email.value.trim() }
        : { token: token.value }),
    })
    if (result.success) {
      toast.add({ title: 'Mot de passe mis à jour', color: 'green' })
      await router.replace('/login?mode=password')
    } else {
      error.value = result.error || 'Erreur'
    }
  } finally {
    loading.value = false
  }
}
</script>
