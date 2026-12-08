<template>
  <DashboardLayout
    title="Tableau de bord"
    description="L’activité de Cary en un coup d’œil."
    :loading="loading"
    :error="error"
    :stats-cards="statsCards"
  >
    <template #actions>
      <UButton
        color="primary"
        variant="solid"
        size="sm"
        icon="i-lucide-calendar"
        to="/admin/appointments"
      >
        Rendez-vous
      </UButton>
      <UButton
        variant="outline"
        size="sm"
        icon="i-lucide-calendar-days"
        to="/admin/calendar"
      >
        Calendrier
      </UButton>
    </template>

    <template #main>
      <template v-if="data">
        <!-- Derniers rendez-vous : une ligne chacun, pastille seulement pour ce qui demande l'attention. -->
        <section aria-labelledby="admin-rdv-title" class="space-y-3">
          <div class="flex items-center justify-between gap-3">
            <h2 id="admin-rdv-title" class="font-display text-[17px] font-bold text-ink dark:text-white">Derniers rendez-vous</h2>
            <UButton variant="ghost" color="neutral" size="sm" trailing-icon="i-lucide-arrow-right" to="/admin/appointments">Tout voir</UButton>
          </div>
          <p v-if="data.lastAppointments.length === 0" class="text-[13px] text-ink-soft">Aucun rendez-vous récent.</p>
          <ul v-else class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
            <li v-for="rdv in data.lastAppointments.slice(0, 6)" :key="rdv.id">
              <NuxtLink
                :to="`/admin/appointments/${rdv.id}`"
                class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-mist/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-900"
              >
                <span class="min-w-0 flex-1">
                  <span class="block truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ getPatientName(rdv) }}</span>
                  <span class="block truncate text-[13px] tabular-nums text-ink-soft">
                    {{ rdv.type === 'blood_test' ? 'Prélèvement' : 'Soins infirmiers' }} · {{ rdv.scheduled_at ? formatDateShort(rdv.scheduled_at) : 'Date à définir' }}<template v-if="slotLabel(rdv)"> · {{ slotLabel(rdv) }}</template>
                  </span>
                </span>
                <UBadge v-if="ATTENTION[rdv.status]" :color="ATTENTION[rdv.status].color" variant="subtle" :label="ATTENTION[rdv.status].label" class="shrink-0" />
                <UIcon name="i-lucide-chevron-right" class="size-4 shrink-0 text-ink-faint" aria-hidden="true" />
              </NuxtLink>
            </li>
          </ul>
        </section>

        <!-- Derniers inscrits : le rôle est une information, pas une alerte : texte simple. -->
        <section aria-labelledby="admin-users-title" class="space-y-3">
          <div class="flex items-center justify-between gap-3">
            <h2 id="admin-users-title" class="font-display text-[17px] font-bold text-ink dark:text-white">Derniers inscrits</h2>
            <UButton variant="ghost" color="neutral" size="sm" trailing-icon="i-lucide-arrow-right" to="/admin/users">Tout voir</UButton>
          </div>
          <p v-if="data.lastUsers.length === 0" class="text-[13px] text-ink-soft">Aucun utilisateur récent.</p>
          <ul v-else class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
            <li v-for="u in data.lastUsers.slice(0, 6)" :key="u.id">
              <NuxtLink
                to="/admin/users"
                class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-mist/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-900"
              >
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-mist font-display text-[13px] font-bold text-ink dark:bg-gray-800 dark:text-white" aria-hidden="true">
                  {{ getUserInitials(u) }}
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ [u.first_name, u.last_name].filter(Boolean).join(' ') || u.email || 'Compte' }}</span>
                  <span class="block truncate text-[13px] text-ink-soft">{{ getRoleLabel(u.role) }}<template v-if="u.created_at"> · {{ formatDateShort(u.created_at) }}</template></span>
                </span>
                <UIcon name="i-lucide-chevron-right" class="size-4 shrink-0 text-ink-faint" aria-hidden="true" />
              </NuxtLink>
            </li>
          </ul>
        </section>

        <!-- Journal récent : deux listes courtes côte à côte dès la tablette. -->
        <div class="grid grid-cols-1 gap-10 md:grid-cols-2">
          <section aria-labelledby="admin-activity-title" class="space-y-3">
            <h2 id="admin-activity-title" class="font-display text-[17px] font-bold text-ink dark:text-white">Dernières activités</h2>
            <p v-if="!(data.lastActivityLogs?.length)" class="text-[13px] text-ink-soft">Aucune activité récente.</p>
            <ul v-else class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
              <li v-for="log in data.lastActivityLogs.slice(0, 6)" :key="log.id" class="px-4 py-3">
                <p class="truncate text-[15px] text-ink dark:text-white">{{ activitySummary(log) }}</p>
                <p class="text-[13px] tabular-nums text-ink-soft">{{ formatDateShort(log.created_at) }}</p>
              </li>
            </ul>
          </section>
          <section aria-labelledby="admin-updates-title" class="space-y-3">
            <h2 id="admin-updates-title" class="font-display text-[17px] font-bold text-ink dark:text-white">Comptes modifiés</h2>
            <p v-if="!(data.lastProfileUpdates?.length)" class="text-[13px] text-ink-soft">Aucune mise à jour récente.</p>
            <ul v-else class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
              <li v-for="p in data.lastProfileUpdates.slice(0, 6)" :key="p.id" class="px-4 py-3">
                <p class="truncate text-[15px] text-ink dark:text-white">{{ profileUpdateName(p) }}</p>
                <p class="text-[13px] tabular-nums text-ink-soft">{{ getRoleLabel(p.role) }} · {{ formatDateShort(p.updated_at) }}</p>
              </li>
            </ul>
          </section>
        </div>
      </template>
    </template>

    <template #sidebar>
      <template v-if="data">
        <!-- Comptes par rôle : liste de valeurs, total en dernier. -->
        <section aria-labelledby="admin-roles-title" class="space-y-3">
          <h2 id="admin-roles-title" class="font-display text-[17px] font-bold text-ink dark:text-white">Comptes par rôle</h2>
          <dl class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800">
            <div v-for="role in roleStats" :key="role.key" class="flex items-center justify-between gap-3 px-4 py-2.5">
              <dt class="text-[13px] text-ink-soft">{{ role.label }}</dt>
              <dd class="text-[15px] tabular-nums text-ink dark:text-white">{{ data.usersByRole[role.key] ?? 0 }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 bg-mist/60 px-4 py-2.5 dark:bg-gray-900">
              <dt class="text-[13px] font-semibold text-ink dark:text-white">Total</dt>
              <dd class="font-display text-[15px] font-bold tabular-nums text-ink dark:text-white">{{ data.usersByRole.total }}</dd>
            </div>
          </dl>
        </section>

        <!-- Rendez-vous par statut : même barre unique que la page Statistiques. -->
        <section aria-labelledby="admin-status-title" class="space-y-3">
          <h2 id="admin-status-title" class="font-display text-[17px] font-bold text-ink dark:text-white">Rendez-vous par statut</h2>
          <ul class="space-y-3" role="list">
            <li v-for="item in bilanRdvItems" :key="item.key" class="grid grid-cols-[6.5rem_minmax(0,1fr)_2.5rem] items-center gap-3">
              <span class="truncate text-[13px] text-ink dark:text-gray-200">{{ item.label }}</span>
              <div class="h-2 overflow-hidden rounded-full bg-mist dark:bg-gray-800" aria-hidden="true">
                <div class="h-full rounded-full bg-ink dark:bg-white" :style="{ width: `${statusBarWidth(data.appointmentsByStatus[item.key] ?? 0)}%` }" />
              </div>
              <span class="text-right text-[13px] tabular-nums text-ink dark:text-white">{{ data.appointmentsByStatus[item.key] ?? 0 }}</span>
            </li>
          </ul>
        </section>
      </template>
    </template>
  </DashboardLayout>
</template>

<script setup lang="ts">
import { formatSlotShortFr } from '~/utils/appointment-datetime-fr';
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: ['super_admin'],
});

useHead({ title: 'Tableau de bord – Cary' });

const { data, loading, error, fetchDashboard } = useAdminDashboard();

/** Pastille seulement pour les états qui demandent l'attention (règle commune aux listes). */
const ATTENTION: Record<string, { label: string; color: 'warning' | 'info' | 'neutral' }> = {
  pending: { label: 'En attente', color: 'warning' },
  referred: { label: 'Transmis', color: 'info' },
  inProgress: { label: 'En cours', color: 'info' },
  canceled: { label: 'Annulé', color: 'neutral' },
  cancelled: { label: 'Annulé', color: 'neutral' },
  refused: { label: 'Refusé', color: 'neutral' },
  expired: { label: 'Expiré', color: 'neutral' },
};

function slotLabel(rdv: { form_data?: Record<string, unknown>; scheduled_at?: string }): string {
  return formatSlotShortFr(rdv.form_data?.availability, rdv.scheduled_at ?? null, rdv.form_data ?? null);
}

function statusBarWidth(count: number): number {
  const total = data.value?.appointmentsByStatus.total ?? 0;
  return total > 0 && count > 0 ? Math.max(2, (count / total) * 100) : 0;
}

const statsCards = computed(() => [
  {
    value: String(data.value?.appointmentsByStatus.total ?? 0),
    title: 'Rendez-vous au total',
    to: null,
  },
  {
    value: String(data.value?.appointmentsByStatus.pending ?? 0),
    title: 'En attente',
    to: null,
  },
  {
    value: String(data.value?.appointmentsByStatus.completed ?? 0),
    title: 'Terminés',
    to: null,
  },
  {
    value: String(data.value?.registrationRequestsPending ?? 0),
    title: 'Inscriptions à valider',
    to: '/admin/inscriptions',
  },
]);

const roleStats = [
  { key: 'patient', label: 'Patients' },
  { key: 'nurse', label: 'Infirmiers' },
  { key: 'lab', label: 'Laboratoires' },
  { key: 'subaccount', label: 'Sous-labos' },
  { key: 'preleveur', label: 'Préleveurs' },
  { key: 'pro', label: 'Pros santé' },
] as const;

const bilanRdvItems = [
  { key: 'pending', label: 'En attente' },
  { key: 'confirmed', label: 'Confirmé' },
  { key: 'inProgress', label: 'En cours' },
  { key: 'completed', label: 'Terminé' },
  { key: 'canceled', label: 'Annulé' },
  { key: 'refused', label: 'Refusé' },
] as const;


function getPatientName(rdv: { form_data?: Record<string, unknown>; relative_first_name?: string; relative_last_name?: string }): string {
  const fd = rdv.form_data || {};
  const first = (fd.first_name as string) || rdv.relative_first_name || '';
  const last = (fd.last_name as string) || rdv.relative_last_name || '';
  return `${first} ${last}`.trim() || '—';
}

/** Initiales utilisateur (2 lettres) */
function getUserInitials(u: { first_name?: string; last_name?: string; email?: string }): string {
  const first = (u.first_name?.[0] ?? '').toUpperCase();
  const last = (u.last_name?.[0] ?? '').toUpperCase();
  if (first || last) return (first + last).slice(0, 2);
  if (u.email?.[0]) return u.email[0].toUpperCase();
  return '?';
}

/** Nom affiché pour une entrée "mise à jour compte" (first_name + last_name ou email) */
function profileUpdateName(p: { first_name?: string; last_name?: string; email?: string }): string {
  const full = [p.first_name, p.last_name].filter(Boolean).join(' ').trim();
  if (full) return full;
  if (p.email) return p.email;
  return 'Compte';
}




function getRoleLabel(role: string): string {
  const labels: Record<string, string> = {
    patient: 'Patient',
    nurse: 'Infirmier',
    lab: 'Laboratoire',
    subaccount: 'Sous-labo',
    preleveur: 'Préleveur',
    pro: 'Pro santé',
    super_admin: 'Super admin',
  };
  return labels[role] || role;
}


function actionLabel(action: string): string {
  const labels: Record<string, string> = {
    create: 'Création',
    update: 'Modification',
    view: 'Consultation',
    delete: 'Suppression',
    decrypt: 'Déchiffrement',
    incident: 'Incident',
    reassign_appointment: 'Réaffectation RDV',
    redispatch: 'Redispatch',
  };
  return labels[action] || action;
}

function resourceLabel(resource: string): string {
  const labels: Record<string, string> = {
    appointment: 'Rendez-vous',
    profile: 'Profil',
    review: 'Avis',
    care_category: 'Catégorie',
  };
  return labels[resource] || resource;
}

/** Résumé lisible pour une entrée d'activité (temps réel) */
function activitySummary(log: { action: string; resource_type: string; resource_id?: string | null }): string {
  const action = actionLabel(log.action);
  const resource = resourceLabel(log.resource_type);
  return `${action} · ${resource}`;
}


function formatDateShort(date: string): string {
  return new Date(date).toLocaleDateString('fr-FR', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  });
}

onMounted(() => {
  fetchDashboard();
});
</script>
