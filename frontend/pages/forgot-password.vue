<template>
  <div>
    <div>
      <div>
        <template v-if="!sent">
          <h1 class="text-[clamp(2rem,3.4vw,2.75rem)] font-medium leading-[1.1] tracking-[-0.03em] text-ink">Mot de passe oublié</h1>
          <p class="mt-3 text-[15px] leading-relaxed text-ink-soft">Nous vous envoyons un lien et un code par email.</p>
          <form class="mt-5 space-y-4" @submit.prevent="onSubmit">
            <UFormField label="Email" name="email">
              <UInput v-model="email" type="email" autocomplete="email" class="w-full" />
            </UFormField>
            <UButton type="submit" block color="neutral" size="lg" class="rounded-full" :loading="loading" :disabled="!email.trim()">Envoyer</UButton>
          </form>
        </template>
        <template v-else>
          <h1 class="text-[clamp(2rem,3.4vw,2.75rem)] font-medium leading-[1.1] tracking-[-0.03em] text-ink">Regardez votre boîte mail</h1>
          <p class="mt-3 text-[15px] leading-relaxed text-ink-soft">
            Si un compte existe à cette adresse, vous recevrez un lien et un code.
          </p>
          <UButton to="/login?mode=password" block size="lg" class="mt-6 rounded-full" color="neutral" variant="soft">Retour à la connexion</UButton>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'auth' })

const { forgotPassword } = useAuth()
const toast = useAppToast()
const email = ref('')
const loading = ref(false)
const sent = ref(false)

async function onSubmit() {
  loading.value = true
  try {
    const result = await forgotPassword(email.value.trim())
    if (result.success) sent.value = true
    else toast.add({ title: 'Erreur', description: result.error, color: 'red' })
  } finally {
    loading.value = false
  }
}
</script>
