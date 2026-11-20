<template>
  <div>
    <div>
      <div>
        <div class="pb-8">
          <span class="mb-5 inline-flex size-12 items-center justify-center rounded-full bg-mint text-ink" aria-hidden="true">
            <UIcon name="i-lucide-user" class="size-5" />
          </span>
          <h1 class="text-[clamp(2rem,3.4vw,2.75rem)] font-medium leading-[1.1] tracking-[-0.03em] text-ink">
            {{ step === 'form' ? 'Votre compte patient' : 'Votre code' }}
          </h1>
          <p class="mt-3 text-[15px] leading-relaxed text-ink-soft">
            {{ step === 'form' ? 'Quelques informations, et vous pourrez suivre vos visites.' : 'Entrez le code reçu par email' }}
          </p>
        </div>

        <!-- Étape 1 : Formulaire -->
        <form v-if="step === 'form'" class="space-y-5" @submit.prevent="onSubmitForm">
          <UFormField label="Email" name="email" required>
            <UInput
              v-model="form.email"
              type="email"
              placeholder="contact@exemple.fr"
              size="lg"
              class="w-full"
              required
              autocomplete="email"
            />
          </UFormField>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <UFormField label="Prénom" name="first_name" required>
              <UInput v-model="form.first_name" placeholder="Prénom" size="lg" class="w-full" required autocomplete="given-name" />
            </UFormField>
            <UFormField label="Nom" name="last_name" required>
              <UInput v-model="form.last_name" placeholder="Nom" size="lg" class="w-full" required autocomplete="family-name" />
            </UFormField>
          </div>
          <UFormField label="Téléphone" name="phone">
            <UInput v-model="form.phone" type="tel" placeholder="06 12 34 56 78" size="lg" class="w-full" autocomplete="tel" />
          </UFormField>
          <UFormField label="Date de naissance" name="birth_date" required>
            <BirthdayPicker v-model="form.birth_date" />
          </UFormField>
          <UFormField label="Genre" name="gender" required>
            <USelect
              v-model="form.gender"
              :items="genderOptions"
              value-key="value"
              placeholder="Sélectionner"
              size="lg"
              class="w-full"
            />
          </UFormField>
          <AddressSelector
            v-model="form.addressSelection"
            label="Adresse"
            :required="false"
            class="w-full"
            @update:model-value="onAddressSelect"
          />
          <UButton
            type="submit"
            block
            size="lg"
            :loading="loading"
            :disabled="!canSubmit"
            class="mt-6 w-full rounded-full font-semibold"
            color="neutral"
          >
            Créer mon compte
          </UButton>
        </form>

        <!-- Étape 2 : OTP -->
        <form v-else class="space-y-5" @submit.prevent="onVerifyOTP">
          <div class="rounded-2xl bg-mint p-4 text-center">
            <p class="text-sm text-ink-soft">Un code à 6 chiffres a été envoyé à</p>
            <p class="mt-1 font-semibold text-ink">{{ form.email }}</p>
          </div>
          <UFormField name="otp">
            <div class="flex justify-center">
              <UPinInput v-model="otpDigits" type="number" :length="6" :disabled="otpLoading" otp size="xl" />
            </div>
          </UFormField>
          <UButton
            type="submit"
            block
            size="lg"
            :loading="otpLoading"
            :disabled="otpString.length !== 6"
            class="w-full rounded-full font-semibold"
            color="neutral"
          >
            <UIcon name="i-lucide-shield-check" class="w-5 h-5 mr-2" />
            Valider le code
          </UButton>
          <div class="flex items-center justify-between pt-1">
            <button
              type="button"
              :disabled="countdown > 0 || resending"
              class="text-sm text-primary-600 hover:text-primary-700 disabled:text-gray-400"
              @click="resendOTP"
            >
              {{ resending ? 'Envoi...' : countdown > 0 ? `Renvoyer (${formatCountdown})` : 'Renvoyer le code' }}
            </button>
          </div>
        </form>

        <p class="mt-6 text-center text-sm text-ink-soft">
          Déjà un compte ?
          <NuxtLink to="/login" class="font-semibold text-ink underline underline-offset-4">Se connecter</NuxtLink>
        </p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'auth',
});

useHead({
  title: 'Inscription patient | Cary',
  meta: [{ name: 'robots', content: 'noindex, nofollow' }],
});

import { apiFetch } from '~/utils/api';

interface AddressSelection {
  label: string;
  street?: string;
  city?: string;
  postcode?: string;
  lat?: number;
  lng?: number;
}

const route = useRoute();
const router = useRouter();
const toast = useAppToast();
const { verifyOTP } = useAuth();

const step = ref<'form' | 'otp'>('form');
const loading = ref(false);
const otpLoading = ref(false);
const resending = ref(false);
const userId = ref('');
const sessionId = ref('');
const otpDigits = ref<number[]>([]);
const countdown = ref(0);
let countdownInterval: ReturnType<typeof setInterval> | null = null;

const genderOptions = [
  { label: 'Homme', value: 'male' },
  { label: 'Femme', value: 'female' },
  { label: 'Autre', value: 'other' },
];

const form = reactive({
  email: '',
  first_name: '',
  last_name: '',
  phone: '',
  birth_date: null as string | null,
  gender: '' as string,
  addressSelection: null as AddressSelection | null,
});

const otpString = computed(() =>
  (otpDigits.value || []).map((x) => (x === undefined || x === null ? '' : String(x))).join(''),
);
const formatCountdown = computed(() => {
  const m = Math.floor(countdown.value / 60);
  const s = countdown.value % 60;
  return `${m}:${s.toString().padStart(2, '0')}`;
});
const canSubmit = computed(() => {
  return (
    form.email?.trim() &&
    form.first_name?.trim() &&
    form.last_name?.trim() &&
    form.birth_date &&
    form.gender
  );
});

watch(
  () => route.query.email as string | undefined,
  (v) => {
    if (v?.trim()) form.email = v.trim();
  },
  { immediate: true }
);

function onAddressSelect(value: AddressSelection | null) {
  form.addressSelection = value;
}

function startCountdown(seconds = 300) {
  if (countdownInterval) clearInterval(countdownInterval);
  countdown.value = seconds;
  countdownInterval = setInterval(() => {
    countdown.value--;
    if (countdown.value <= 0) {
      if (countdownInterval) clearInterval(countdownInterval);
      countdownInterval = null;
    }
  }, 1000);
}

onUnmounted(() => {
  if (countdownInterval) clearInterval(countdownInterval);
});

async function onSubmitForm() {
  if (!canSubmit.value) return;
  loading.value = true;
  try {
    const body: Record<string, unknown> = {
      email: form.email.trim(),
      first_name: form.first_name.trim(),
      last_name: form.last_name.trim(),
      phone: form.phone?.trim() || '',
      birth_date: form.birth_date || '',
      gender: form.gender,
    };
    if (form.addressSelection && typeof form.addressSelection === 'object') {
      body.address = form.addressSelection;
    }
    const result = await apiFetch('/auth/guest-to-user', {
      method: 'POST',
      body,
    });
    if (result?.success && result?.user_id) {
      userId.value = result.user_id;
      sessionId.value = (result as any).session_id || '';
      otpDigits.value = [];
      step.value = 'otp';
      startCountdown();
      toast.add({ title: 'Compte créé', description: 'Un code a été envoyé à votre email', color: 'green' });
    } else {
      toast.add({
        title: 'Erreur',
        description: (result as any)?.error ?? 'Impossible de créer le compte',
        color: 'red',
      });
    }
  } catch (e: any) {
    toast.add({ title: 'Erreur', description: e?.message ?? 'Une erreur est survenue', color: 'red' });
  } finally {
    loading.value = false;
  }
}

async function onVerifyOTP() {
  const cleaned = otpString.value.replace(/[^0-9]/g, '').trim();
  if (cleaned.length !== 6) {
    toast.add({ title: 'Code incomplet', description: 'Entrez les 6 chiffres', color: 'red' });
    return;
  }
  otpLoading.value = true;
  try {
    const result = await verifyOTP(userId.value, cleaned, sessionId.value);
    if (result?.success) {
      await navigateTo('/patient');
    } else {
      toast.add({ title: 'Code invalide', description: result?.error ?? 'Code incorrect', color: 'red' });
      otpDigits.value = [];
    }
  } catch (e: any) {
    toast.add({ title: 'Erreur', description: e?.message ?? 'Vérification échouée', color: 'red' });
    otpDigits.value = [];
  } finally {
    otpLoading.value = false;
  }
}

async function resendOTP() {
  if (countdown.value > 0 || resending.value) return;
  resending.value = true;
  try {
    const result = await apiFetch('/auth/guest-to-user', {
      method: 'POST',
      body: { email: form.email },
    });
    if (result?.success && (result as any).session_id) {
      sessionId.value = (result as any).session_id;
      startCountdown();
      toast.add({ title: 'Code renvoyé', description: 'Vérifiez votre email', color: 'green' });
    } else {
      toast.add({ title: 'Erreur', description: (result as any)?.error ?? 'Envoi impossible', color: 'red' });
    }
  } catch (e: any) {
    toast.add({ title: 'Erreur', description: e?.message ?? 'Envoi impossible', color: 'red' });
  } finally {
    resending.value = false;
  }
}
</script>
