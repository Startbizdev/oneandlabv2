<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
      <AppPageHeader
        :edge-bleed="false"
        title="Plans de soins"
        description="Vos soins répétés sur plusieurs jours, avec leur prochain passage."
      />
    </template>

    <SegmentedTabs v-model="dateFilter" label="Période" :options="dateTabs" />

    <ListSkeleton v-if="loading" label="Chargement des plans de soins" />

    <UAlert v-else-if="error" title="Impossible de charger les plans de soins" color="error" variant="subtle">
      <template #actions><UButton color="neutral" variant="outline" @click="loadCarePlans">Réessayer</UButton></template>
    </UAlert>
    <UEmpty
      v-else-if="recurringCaresByPatient.length === 0"
      icon="i-lucide-calendar-check"
      title="Aucun plan de soins"
      description="Les traitements sur plusieurs jours apparaîtront ici."
    />

    <!-- Une ligne par plan : patient, soin et rythme, prochain passage, adresse ; « Terminer » à droite. -->
    <section v-else aria-labelledby="care-plans-count" class="space-y-3">
      <h2 id="care-plans-count" class="text-[13px] text-ink-soft">
        {{ recurringCaresByPatient.length }} plan{{ recurringCaresByPatient.length > 1 ? 's' : '' }} de soins
      </h2>
      <ul class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
        <li v-for="care in recurringCaresByPatient" :key="care.id" class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 sm:pr-4">
          <NuxtLink
            :to="`/nurse/appointments/${care.id}`"
            class="flex min-w-0 flex-1 flex-col gap-0.5 px-4 py-3 transition-colors hover:bg-mist/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-900 sm:pr-0"
          >
            <span class="flex min-w-0 items-center gap-2">
              <span class="truncate font-display text-[15px] font-bold text-ink dark:text-white">{{ care.patient_name }}</span>
              <UBadge v-if="care.status === 'inProgress'" color="info" variant="subtle" label="En cours" class="shrink-0" />
            </span>
            <span class="truncate text-[13px] text-ink dark:text-gray-200">
              {{ [care.category_name || 'Soins infirmiers', getNursingDurationLabel(care.duration_days, care.custom_days), getFrequencyLabel(care.frequency)].filter(Boolean).join(' · ') }}
            </span>
            <span class="truncate text-[13px] text-ink-soft dark:text-gray-400">
              Prochain passage : {{ formatNextVisit(care.scheduled_at) }}<template v-if="care.availability"> · {{ formatAvailability(care.availability) }}</template>
            </span>
            <span v-if="care.address" class="truncate text-[13px] text-ink-soft dark:text-gray-400" :title="care.address">{{ care.address }}</span>
            <span v-if="care.notes" class="truncate text-[13px] text-warning-700 dark:text-amber-300" :title="care.notes">Note : {{ care.notes }}</span>
          </NuxtLink>
          <UButton
            color="neutral"
            variant="outline"
            size="sm"
            icon="i-lucide-check"
            label="Terminer"
            class="mb-3 ml-4 self-start sm:m-0 sm:self-center"
            :loading="processingAppointments.has(care.id)"
            @click="completeAppointment(care.id)"
          />
        </li>
      </ul>
    </section>
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: 'nurse',
});
useHead({ title: 'Plans de soins – Cary' });

import { apiFetch } from '~/utils/api';
import type { AppointmentFormData } from '~/types/appointments';
import { getNursingDurationLabel } from '~/constants/nursing-duration';

const { appointments, loading, error, fetchAppointments } = useAppointments();
const toast = useAppToast();

// Par défaut "À venir" : les plans de soins sont souvent programmés pour les jours à venir
const dateFilter = ref<'today' | 'upcoming' | 'past' | 'all'>('upcoming');
const processingAppointments = ref(new Set<string>());

// Options de filtres
const dateTabs: { label: string; value: 'today' | 'upcoming' | 'past' | 'all' }[] = [
  { label: 'Aujourd’hui', value: 'today' },
  { label: 'À venir', value: 'upcoming' },
  { label: 'Passés', value: 'past' },
  { label: 'Tous', value: 'all' },
];

// Filtrer UNIQUEMENT les soins récurrents (sur plusieurs jours)
const recurringCaresByPatient = computed(() => {
  // D'abord filtrer les soins récurrents
  const recurringCares = appointments.value
    .filter(a => {
      // Garder seulement les soins confirmés ou en cours
      if (a.status !== 'inProgress' && a.status !== 'confirmed') {
        return false;
      }
      
      // Filtrer uniquement les soins RÉCURRENTS
      const formData = a.form_data;
      if (!formData) return false;
      
      // Critères pour identifier un soin récurrent :
      // 1. duration_days > 1 (plus d'un jour)
      // 2. OU frequency définie et différente de 'single'
      const duration = String(formData.duration_days || '');
      if (duration === '1' || duration === 'single' || (duration === 'custom' && Number(formData.custom_days) === 1)) return false;
      const hasMultipleDays = Number(duration) > 1 || ['60+', 'custom', 'to_define'].includes(duration);
      const hasRecurringFrequency = formData.frequency && 
                                   ['once_daily', 'twice_daily', 'thrice_daily', 'twice_weekly', 'thrice_weekly', 'to_define', 'daily', 'every_other_day'].includes(formData.frequency);
      
      return hasMultipleDays || hasRecurringFrequency;
    })
    .map(a => {
      // Extraire les données du form_data
      const formData: Partial<AppointmentFormData> = a.form_data || {};
      return {
        id: a.id,
        status: a.status,
        scheduled_at: a.scheduled_at,
        started_at: a.started_at,
        address: a.address,
        category_name: a.category_name,
        patient_name: `${formData.first_name || ''} ${formData.last_name || ''}`.trim() || 'Patient',
        patient_phone: formData.phone,
        patient_email: formData.email,
        duration_days: formData.duration_days ? String(formData.duration_days) : 'to_define',
        custom_days: formData.custom_days ?? null,
        frequency: formData.frequency || 'to_define',
        availability: formData.availability,
        notes: formData.notes,
      };
    });
  
  // Ensuite filtrer par période
  const now = new Date();
  const todayStart = new Date(now.getFullYear(), now.getMonth(), now.getDate(), 0, 0, 0, 0);
  const todayEnd = new Date(now.getFullYear(), now.getMonth(), now.getDate(), 23, 59, 59, 999);

  let filtered = recurringCares.filter(care => {
    const appointmentDate = new Date(care.scheduled_at);

    switch (dateFilter.value) {
      case 'today':
        return appointmentDate >= todayStart && appointmentDate <= todayEnd;
      case 'upcoming':
        return appointmentDate > todayEnd;
      case 'past':
        return appointmentDate < todayStart;
      case 'all':
        return true;
      default:
        return true;
    }
  });

  // Trier par date de prochain passage (les plus proches en premier)
  return filtered.sort((a, b) => new Date(a.scheduled_at).getTime() - new Date(b.scheduled_at).getTime());
});

const loadCarePlans = () => fetchAppointments({ status: 'confirmed,inProgress', type: 'nursing', nurse_tab: 'soins' }, { allPages: true });
onMounted(loadCarePlans);


const formatTime = (date: string) => {
  return new Date(date).toLocaleTimeString('fr-FR', {
    hour: '2-digit',
    minute: '2-digit',
  });
};

const formatNextVisit = (date: string) => {
  const now = new Date();
  const scheduled = new Date(date);
  const diffMs = scheduled.getTime() - now.getTime();
  const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
  const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
  
  if (diffMs < 0) {
    return `Prévu le ${scheduled.toLocaleDateString('fr-FR')} à ${formatTime(date)}`;
  }
  
  if (diffHours < 1) {
    const diffMinutes = Math.floor(diffMs / (1000 * 60));
    return `Dans ${diffMinutes} min`;
  }
  
  if (diffHours < 24) {
    return `Aujourd'hui ${formatTime(date)}`;
  }
  
  if (diffDays === 1) {
    return `Demain ${formatTime(date)}`;
  }
  
  if (diffDays < 7) {
    return scheduled.toLocaleDateString('fr-FR', {
      weekday: 'long',
      hour: '2-digit',
      minute: '2-digit',
    });
  }
  
  return scheduled.toLocaleDateString('fr-FR', {
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  });
};



const getFrequencyLabel = (frequency: string) => {
  const labels: Record<string, string> = {
    once_daily: '1 fois par jour',
    twice_daily: '2 fois par jour',
    thrice_daily: '3 fois par jour',
    twice_weekly: '2 fois par semaine',
    thrice_weekly: '3 fois par semaine',
    to_define: 'A voir avec le professionnel',
    daily: '1 fois par jour',
    every_other_day: '1 jour sur 2',
  };
  return labels[frequency] || frequency;
};



const formatAvailability = (availability: string) => {
  try {
    const avail = typeof availability === 'string' ? JSON.parse(availability) : availability;
    if (avail.type === 'all_day') {
      return 'Disponible toute la journée';
    } else if (avail.type === 'custom' && avail.range) {
      return `${avail.range[0]}h - ${avail.range[1]}h`;
    }
  } catch (e) {
    return availability;
  }
  return availability;
};

const completeAppointment = async (id: string) => {
  if (processingAppointments.value.has(id)) return;
  processingAppointments.value.add(id);
  try {
    const response = await apiFetch(`/appointments/${id}`, {
      method: 'PUT',
      body: { status: 'completed' },
    });
    if (response.success) {
      toast.add({
        title: 'Soin terminé',
        description: 'Le soin a été terminé avec succès.',
        color: 'green',
      });
      await loadCarePlans();
    } else {
      toast.add({
        title: 'Erreur',
        description: response.error || 'Impossible de terminer le soin',
        color: 'red',
      });
    }
  } catch (error: any) {
    toast.add({
      title: 'Erreur',
      description: error.message || 'Une erreur est survenue',
      color: 'red',
    });
  } finally {
    processingAppointments.value.delete(id);
  }
};
</script>
