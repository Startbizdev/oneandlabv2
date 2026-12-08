<template>
  <section aria-labelledby="dash-today-title" class="space-y-3">
    <div class="flex items-center justify-between gap-3">
      <h2 id="dash-today-title" class="flex items-baseline gap-2 font-display text-[17px] font-bold text-ink dark:text-white">
        Aujourd’hui
        <span v-if="!loading && displayAppointments.length" class="text-[13px] font-normal tabular-nums text-ink-soft">{{ displayAppointments.length }} rendez-vous</span>
      </h2>
      <UButton v-if="basePath" variant="ghost" color="neutral" size="sm" :to="`${basePath}/appointments`" trailing-icon="i-lucide-arrow-right" label="Tout voir" />
    </div>
    <ListSkeleton v-if="loading" variant="cards" :count="3" label="Chargement des rendez-vous du jour" />
    <UEmpty
      v-else-if="displayAppointments.length === 0"
      icon="i-lucide-calendar"
      title="Aucun rendez-vous aujourd’hui"
      description="Les rendez-vous du jour apparaîtront ici."
      variant="naked"
    />
    <div v-else class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,17.5rem),1fr))] gap-3">
      <DashboardAppointmentCard
        v-for="apt in displayAppointments"
        :key="apt.id"
        :appointment="apt"
        :base-path="basePath"
        :categories="categories"
        :format-date-label="formatDateLabel"
        :mask-sensitive="false"
      />
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { mergeBatchRowsForDashboardList } from '~/utils/appointment-batch';
import type { CareCategoryRowMinimal } from '~/utils/care-icons';

interface AppointmentRow {
  id: string;
  type: string;
  scheduled_at?: string;
  address?: string | { label?: string };
  status: string;
  form_data?: any;
  category_name?: string;
}

interface Props {
  appointments: AppointmentRow[];
  loading?: boolean;
  basePath: string;
  formatDateLabel: (apt: AppointmentRow) => string;
  categories?: CareCategoryRowMinimal[];
}

const props = defineProps<Props>();

const displayAppointments = computed(() => mergeBatchRowsForDashboardList(props.appointments as any[]));
</script>
