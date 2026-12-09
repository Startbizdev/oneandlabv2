<template>
  <div class="mx-auto max-w-2xl px-4 py-6 font-display text-ink">
    <UButton :to="backTo" variant="link" icon="i-lucide-arrow-left" :label="patientId ? 'Fiche patient' : 'Rendez-vous'" class="mb-3 px-0" />
    <h1 class="text-2xl font-medium tracking-[-0.02em]">{{ isOpinion ? 'Demander un avis' : 'Partager la fiche patient' }}</h1>
    <p class="mb-5 text-sm text-ink-soft">
      <template v-if="appointmentLabel">{{ appointmentLabel }} · </template>
      <template v-if="isOpinion">Le patient est ajouté à ses patients pour qu’il facture la téléexpertise : identité, carte Vitale, soins, rendez-vous, transmissions et ordonnances, avec votre message et vos photos. Ni modification, ni mutuelle, ni carnet de santé.</template>
      <template v-else>
        Le patient est ajouté à ses patients, « partagé par » vous : identité, soins, rendez-vous, transmissions et ordonnances.
        Ni modification, ni carte Vitale ou mutuelle, ni carnet de santé.
      </template>
    </p>

    <template v-if="!result">
      <form class="space-y-5" @submit.prevent="submit">
        <section v-if="isOpinion" class="space-y-3 rounded-xl border border-gray-100 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
          <h2 class="font-medium">Votre demande</h2>
          <div class="grid gap-3 sm:grid-cols-2">
            <UFormField label="Motif" required>
              <USelect v-model="opinion.reason" :items="reasonItems" value-key="value" class="w-full" />
            </UFormField>
            <UFormField label="Urgence" required>
              <USelect v-model="opinion.urgency" :items="urgencyItems" value-key="value" class="w-full" />
            </UFormField>
          </div>
          <UFormField v-if="opinion.reason === 'other'" label="Précisez le motif" required :error="missingError('reasonDetail')">
            <UInput v-model="opinion.reason_detail" :maxlength="200" class="w-full" />
          </UFormField>
          <UFormField label="Message" required hint="10 caractères au moins" :error="missingError('message')">
            <UTextarea v-model="opinion.message" :rows="4" :maxlength="2000" class="w-full" placeholder="Décrivez la situation et votre question." />
          </UFormField>
          <UFormField :label="`Photos (${OPINION_PHOTO_MAX} au plus)`">
            <input type="file" accept="image/*" multiple class="block w-full text-sm" @change="onPhotos" />
            <p v-if="photos.length" class="mt-1 text-xs text-ink-soft">{{ photos.length }} photo(s) sélectionnée(s)</p>
          </UFormField>
        </section>

        <section class="space-y-3 rounded-xl border border-gray-100 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
          <h2 class="font-medium">Destinataire</h2>
          <div class="flex gap-2" role="radiogroup" aria-label="Choisir le destinataire">
            <UButton
              v-for="item in modeItems"
              :key="item.value"
              type="button"
              size="sm"
              role="radio"
              :aria-checked="mode === item.value"
              :icon="item.icon"
              :label="item.label"
              :variant="mode === item.value ? 'solid' : 'outline'"
              :color="mode === item.value ? 'primary' : 'neutral'"
              @click="() => { mode = item.value }"
            />
          </div>
          <PatientShareRecipientSearch v-if="mode === 'search'" v-model="picked" />
          <PatientShareRecipientFields v-else v-model="recipient" />
          <p v-if="missingError('recipient')" class="text-sm text-error">{{ missingError('recipient') }}</p>
        </section>

        <div
          class="rounded-xl border p-4"
          :class="missingError('patientInformed') ? 'border-error bg-error/5' : 'border-gray-100 bg-white dark:border-gray-800 dark:bg-gray-900'"
        >
          <UCheckbox
            v-model="patientInformed"
            :label="isOpinion ? 'J’ai informé le patient de cette demande d’avis' : 'J’ai informé le patient de ce partage'"
            description="Obligatoire : une phrase à l’oral suffit."
          />
        </div>
        <UAlert v-if="shownMissing.length" color="error" variant="subtle" title="Pour envoyer :" role="alert">
          <template #description>
            <ul class="list-disc space-y-0.5 pl-4">
              <li v-for="m in shownMissing" :key="m.field">{{ m.label }}</li>
            </ul>
          </template>
        </UAlert>
        <UAlert v-if="error" color="error" variant="subtle" :title="error" />
        <UButton type="submit" size="lg" block :loading="sending" :label="submitLabel" />
      </form>
    </template>

    <PatientShareSent v-else :result="result" :kind="kind" />
  </div>
</template>

<script setup lang="ts">
import {
  OPINION_PHOTO_MAX,
  OPINION_REASONS,
  OPINION_URGENCIES,
  type PatientShareCreated,
  type PatientShareRecipientResult,
} from '@oneandlab/shared-constants';
import { apiFetch } from '~/utils/api';
import type { ShareRecipientForm } from '~/components/patient-share/PatientShareRecipientFields.vue';

definePageMeta({ layout: 'dashboard', middleware: ['auth', 'role'], role: ['nurse', 'pro', 'preleveur'] });

const route = useRoute();
const { user } = useAuth();
const appointmentId = computed(() => String(route.query.appointment ?? ''));
/** Partage depuis la fiche patient (dossier) plutôt que depuis un rendez-vous. */
const patientId = computed(() => (appointmentId.value ? '' : String(route.query.patient ?? '')));
const subject = computed(() => (appointmentId.value ? { appointment_id: appointmentId.value } : { patient_id: patientId.value }));
const mode = ref<'search' | 'phone'>('search');
const modeItems = [
  { label: 'Sur Cary', value: 'search' as const, icon: 'i-lucide-search' },
  { label: 'Par téléphone', value: 'phone' as const, icon: 'i-lucide-phone' },
];
const picked = ref<PatientShareRecipientResult | null>(null);
const kind = computed<'record' | 'opinion'>(() => (route.query.kind === 'record' ? 'record' : 'opinion'));
const isOpinion = computed(() => kind.value === 'opinion');
useHead({ title: computed(() => (isOpinion.value ? 'Demander un avis' : 'Partager la fiche') + ' – Cary') });

const backTo = computed(() =>
  patientId.value
    ? `/profile?userId=${encodeURIComponent(patientId.value)}`
    : `/${user.value?.role ?? 'nurse'}/appointments/${appointmentId.value}`,
);
const reasonItems = OPINION_REASONS.map((r) => ({ label: r.label, value: r.value as string }));
const urgencyItems = OPINION_URGENCIES.map((u) => ({ label: u.label, value: u.value as string }));

// Identité complète toujours transmise : le médecin facture la téléexpertise.
const opinion = reactive({ reason: 'wound', urgency: 'none', reason_detail: '', message: '', include_full_identity: true });
const recipient = ref<ShareRecipientForm>({ first_name: '', last_name: '', profession: '', phone: '', recipient_profile_id: null });
const photos = ref<File[]>([]);
const patientInformed = ref(false);
const sending = ref(false);
const error = ref<string | null>(null);
const appointmentLabel = ref('');
const result = ref<PatientShareCreated | null>(null);
/** Demande déjà créée : un nouvel essai ne la duplique pas et ne renvoie que les photos manquantes. */
let created: { id: string; uploaded: number } | null = null;

type MissingField = 'reasonDetail' | 'message' | 'recipient' | 'patientInformed';
/** Ce qui manque avant l'envoi : le bouton reste actif et dit quoi compléter, plutôt que d'être grisé sans explication. */
const missing = computed(() => {
  const list: { field: MissingField; label: string }[] = [];
  if (isOpinion.value) {
    if (opinion.reason === 'other' && opinion.reason_detail.trim() === '') list.push({ field: 'reasonDetail', label: 'Précisez le motif.' });
    if (opinion.message.trim().length < 10) list.push({ field: 'message', label: 'Écrivez votre message (10 caractères au moins).' });
  }
  if (mode.value === 'search') {
    if (!picked.value) list.push({ field: 'recipient', label: 'Choisissez le destinataire : cliquez sur son nom dans les résultats.' });
  } else {
    const r = recipient.value;
    const absent = [
      r.first_name.trim() === '' ? 'prénom' : '',
      r.last_name.trim() === '' ? 'nom' : '',
      r.profession === '' ? 'profession' : '',
      r.phone.replace(/\D/g, '').length < 10 ? 'téléphone' : '',
    ].filter(Boolean);
    if (absent.length) list.push({ field: 'recipient', label: `Complétez le destinataire : ${absent.join(', ')}.` });
  }
  if (!patientInformed.value) list.push({ field: 'patientInformed', label: 'Cochez « J’ai informé le patient ».' });
  return list;
});
const attempted = ref(false);
const shownMissing = computed(() => (attempted.value ? missing.value : []));
function missingError(field: MissingField): string | undefined {
  return shownMissing.value.find((m) => m.field === field)?.label;
}
const submitLabel = computed(() => {
  if (mode.value === 'search' || recipient.value.recipient_profile_id) return 'Envoyer dans Cary';
  return isOpinion.value ? 'Créer la demande' : 'Créer le lien de partage';
});

function onPhotos(event: Event) {
  const files = Array.from((event.target as HTMLInputElement).files ?? []);
  if (files.length > OPINION_PHOTO_MAX) error.value = `${OPINION_PHOTO_MAX} photos au maximum : les premières sont gardées.`;
  photos.value = files.slice(0, OPINION_PHOTO_MAX);
}

async function createOpinion(): Promise<string> {
  if (!created) {
    const res = await apiFetch('/opinion-requests', {
      method: 'POST',
      body: { ...subject.value, ...opinion },
    });
    created = { id: String((res.data as { id: string }).id), uploaded: 0 };
  }
  const current = created;
  for (const file of photos.value.slice(current.uploaded)) {
    const body = new FormData();
    body.append('photo', file);
    await apiFetch(`/opinion-requests/${current.id}/photos`, { method: 'POST', body });
    current.uploaded += 1;
  }
  return current.id;
}

async function submit() {
  if (missing.value.length) {
    attempted.value = true;
    return;
  }
  sending.value = true;
  error.value = null;
  try {
    const opinionRequestId = isOpinion.value ? await createOpinion() : null;
    const res = await apiFetch('/shares', {
      method: 'POST',
      body: {
        kind: kind.value,
        ...subject.value,
        opinion_request_id: opinionRequestId,
        patient_informed: patientInformed.value,
        ...(mode.value === 'search'
          ? { recipient_source: 'search', recipient_profile_id: picked.value?.id ?? null }
          : {
              recipient_source: 'phone',
              recipient_profile_id: recipient.value.recipient_profile_id,
              recipient: {
                first_name: recipient.value.first_name,
                last_name: recipient.value.last_name,
                profession: recipient.value.profession,
                phone: recipient.value.phone,
              },
            }),
      },
    });
    result.value = res.data as PatientShareCreated;
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Envoi impossible. Réessayez.';
  } finally {
    sending.value = false;
  }
}

onMounted(async () => {
  if (!appointmentId.value) return;
  try {
    const res = await apiFetch(`/appointments/${encodeURIComponent(appointmentId.value)}`, { method: 'GET' });
    const apt = res.data as { category_name?: string; scheduled_at?: string };
    const when = apt.scheduled_at ? new Date(apt.scheduled_at.replace(' ', 'T')).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long' }) : '';
    appointmentLabel.value = [apt.category_name, when].filter(Boolean).join(' du ');
  } catch {
    appointmentLabel.value = '';
  }
});
</script>
