<template>
  <!-- Offre et quota : un seul endroit, discret, en bas du menu latéral (infirmier Découverte, labo gratuit). -->
  <div v-if="visible" class="px-3 pb-1 pt-3 text-xs text-ink-soft" aria-label="Votre offre" role="group">
    <template v-if="role === 'nurse'">
      <p class="tabular-nums">{{ used }} sur {{ max }} rendez-vous ce mois-ci</p>
      <div
        class="mb-1.5 mt-1.5 h-1 overflow-hidden rounded-full bg-mist"
        role="meter"
        :aria-valuenow="used"
        aria-valuemin="0"
        :aria-valuemax="max"
        :aria-label="`${used} rendez-vous acceptés sur ${max} ce mois-ci`"
      >
        <!-- Gris en temps normal, ambre quand la limite approche : la couleur ne sert qu'à prévenir. -->
        <div class="h-full rounded-full" :class="nearLimit ? 'bg-warning-500' : 'bg-ink-soft'" :style="{ width: `${usedPercent}%` }" />
      </div>
      <p v-if="limitReached" class="mb-1 font-medium text-warning-800">Limite atteinte ce mois-ci.</p>
    </template>
    <p v-else class="mb-1">Offre gratuite</p>
    <NuxtLink
      :to="role === 'nurse' ? '/nurse/abonnement' : '/lab/abonnement'"
      class="font-semibold text-ink underline underline-offset-2 hover:text-primary-900"
    >
      Voir les offres
    </NuxtLink>
  </div>
</template>

<script setup lang="ts">
import { apiFetch } from '~/utils/api';
const { user } = useAuth();
const role = computed(() => user.value?.role ?? null);
const route = useRoute();
const limits = ref<{ plan_slug?: string; appointments_count_this_month?: number; max_appointments_per_month?: number | null } | null>(null);
const used = computed(() => Math.max(0, Number(limits.value?.appointments_count_this_month ?? 0)));
const max = computed(() => Number(limits.value?.max_appointments_per_month));
const limitReached = computed(() => role.value === 'nurse' && max.value > 0 && used.value >= max.value);
const nearLimit = computed(() => max.value > 0 && used.value >= Math.ceil(max.value * 0.8));
const usedPercent = computed(() => (max.value > 0 ? Math.min(100, Math.round((used.value / max.value) * 100)) : 0));
const visible = computed(() => {
  // La page Abonnement détaille déjà l'offre.
  if (/\/abonnement(\/|$)/.test(route.path)) return false;
  if (role.value === 'nurse') return limits.value?.plan_slug === 'discovery' && Number.isFinite(max.value) && max.value > 0;
  return role.value === 'lab' && limits.value?.plan_slug === 'free';
});

let requestVersion = 0;
async function load() {
  const version = ++requestVersion;
  if (!import.meta.client || !['nurse', 'lab'].includes(role.value ?? '')) {
    limits.value = null;
    return;
  }
  try {
    const response = await apiFetch('/plan-limits', { method: 'GET' });
    if (version !== requestVersion || !response?.success) return;
    limits.value = response.data ?? null;
  } catch {
    // Une offre indisponible ne doit jamais bloquer l'espace.
  }
}
watch(() => [user.value?.id, role.value], () => { void load(); }, { immediate: true });
// Compteur à jour quand un RDV est accepté ou refusé (même signal que les listes).
const listRefreshTrigger = useState<number>('appointments.listRefreshTrigger', () => 0);
watch(listRefreshTrigger, () => { void load(); });
onBeforeUnmount(() => { requestVersion++; });
</script>
