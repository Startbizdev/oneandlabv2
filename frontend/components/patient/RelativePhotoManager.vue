<template>
  <UCard>
    <div class="flex items-center gap-4">
      <RelativePhotoAvatar
        size="lg"
        :photo-api-path="photoPath"
        :first-name="firstName"
        :last-name="lastName"
        @loaded="hasPhoto = $event"
      />
      <div class="flex min-w-0 flex-col items-start gap-2">
        <p class="text-sm text-muted">Photo du proche : elle remplace les initiales sur les écrans du titulaire.</p>
        <div class="flex flex-wrap gap-2">
          <UButton
            size="sm"
            color="primary"
            variant="outline"
            icon="i-lucide-camera"
            :loading="saving"
            :disabled="saving"
            @click="input?.click()"
          >
            {{ hasPhoto ? 'Changer la photo' : 'Ajouter une photo' }}
          </UButton>
          <UButton
            v-if="hasPhoto"
            size="sm"
            color="error"
            variant="ghost"
            icon="i-lucide-trash-2"
            :disabled="saving"
            @click="removePhoto"
          >
            Supprimer la photo
          </UButton>
        </div>
        <input ref="input" type="file" class="hidden" :accept="RELATIVE_PHOTO_ACCEPT" @change="onSelected">
      </div>
    </div>
  </UCard>
</template>

<script setup lang="ts">
import { apiFetch } from '~/utils/api';
import { prepareRelativePhoto, RELATIVE_PHOTO_ACCEPT } from '~/utils/relative-photo';

/** Photo d'un proche gérée depuis sa fiche par l'admin (même endpoint que le titulaire). */
const props = defineProps<{ relativeId: string; firstName?: string | null; lastName?: string | null }>();

const toast = useAppToast();
const input = ref<HTMLInputElement | null>(null);
const saving = ref(false);
const hasPhoto = ref(false);
const version = ref(Date.now());
const photoPath = computed(() => `/patient-relatives/${encodeURIComponent(props.relativeId)}/photo?v=${version.value}`);

async function onSelected(event: Event) {
  const target = event.target as HTMLInputElement;
  const file = target.files?.[0];
  target.value = '';
  if (!file || saving.value) return;
  saving.value = true;
  try {
    const body = new FormData();
    body.append('file', await prepareRelativePhoto(file), 'proche.jpg');
    const res = await apiFetch(`/patient-relatives/${encodeURIComponent(props.relativeId)}/photo`, { method: 'POST', body });
    if (!res.success) throw new Error(res.error || 'Impossible d’enregistrer la photo');
    version.value = Date.now();
    toast.add({ title: 'Photo enregistrée', color: 'success' });
  } catch (error: any) {
    toast.add({ title: 'Photo non enregistrée', description: error?.message || 'Réessayez plus tard.', color: 'error' });
  } finally {
    saving.value = false;
  }
}

async function removePhoto() {
  if (saving.value || !window.confirm('Supprimer la photo de ce proche ?')) return;
  saving.value = true;
  try {
    const res = await apiFetch(`/patient-relatives/${encodeURIComponent(props.relativeId)}/photo`, { method: 'DELETE' });
    if (!res.success) throw new Error(res.error || 'Impossible de supprimer la photo');
    hasPhoto.value = false;
    version.value = Date.now();
    toast.add({ title: 'Photo supprimée', color: 'success' });
  } catch (error: any) {
    toast.add({ title: 'Erreur', description: error?.message || 'Impossible de supprimer la photo', color: 'error' });
  } finally {
    saving.value = false;
  }
}
</script>
