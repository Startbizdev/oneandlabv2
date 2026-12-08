<template>
  <!-- Calendrier partagé : un seul cadre sur grand écran ; sur mobile, mini-mois puis liste du jour. -->
  <div class="flex h-full min-w-0 flex-col md:overflow-hidden md:rounded-[18px] md:bg-white md:ring-1 md:ring-line dark:md:bg-gray-950 dark:md:ring-gray-800">
    <header class="flex flex-wrap items-center justify-between gap-3 pb-3 md:border-b md:border-line md:p-4 dark:md:border-gray-800">
      <div class="flex min-w-0 items-center gap-1">
        <UButton variant="ghost" color="neutral" icon="i-lucide-chevron-left" aria-label="Mois précédent" @click="navigate(-1)" />
        <UButton variant="ghost" color="neutral" icon="i-lucide-chevron-right" aria-label="Mois suivant" @click="navigate(1)" />
        <h2 class="ml-1 truncate font-display text-[17px] font-bold text-ink first-letter:uppercase dark:text-white" aria-live="polite">{{ currentLabel }}</h2>
        <UButton v-if="!isCurrentMonth" variant="outline" size="sm" class="ml-2" @click="goToToday">Aujourd’hui</UButton>
      </div>
      <SegmentedTabs v-model="currentView" label="Affichage" :options="views.map((v) => ({ value: v.id, label: v.label }))" />
    </header>

    <div class="relative min-h-0 flex-1">
      <!-- VUE MOIS -->
      <div v-if="currentView === 'month'" class="flex h-full flex-col">
        <!-- Mobile : mini-mois, un point par rendez-vous (trois au plus). -->
        <div class="rounded-[18px] p-2 ring-1 ring-line md:hidden dark:ring-gray-800">
          <div class="grid grid-cols-7">
            <div v-for="d in weekDays" :key="d" class="py-1.5 text-center text-[12px] text-ink-soft">{{ d }}</div>
          </div>
          <div class="grid grid-cols-7 gap-0.5">
            <button
              v-for="day in calendarDays"
              :key="day.dateStr"
              type="button"
              class="flex min-h-11 touch-manipulation flex-col items-center justify-center rounded-xl transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900"
              :class="[
                !day.isCurrentMonth && 'text-ink-faint',
                selectedDayId === day.dateStr ? 'bg-ink text-white' : 'hover:bg-mist',
              ]"
              :aria-label="`${formatDateFull(day.dateStr)}, ${day.items.length} rendez-vous`"
              :aria-pressed="selectedDayId === day.dateStr"
              @click="handleDayClick(day)"
            >
              <span
                class="flex size-7 items-center justify-center rounded-full text-sm tabular-nums"
                :class="day.isToday && selectedDayId !== day.dateStr ? 'bg-mint font-bold text-ink' : ''"
              >{{ day.dayNumber }}</span>
              <span v-if="day.items.length" class="mt-0.5 flex gap-0.5" aria-hidden="true">
                <span v-for="n in Math.min(day.items.length, 3)" :key="n" class="size-1 rounded-full" :class="selectedDayId === day.dateStr ? 'bg-white' : 'bg-ink-faint'" />
              </span>
            </button>
          </div>
        </div>

        <!-- Mobile : liste du jour choisi, sinon du mois. -->
        <div id="calendar-mobile-day-list" class="space-y-3 pt-6 md:hidden">
          <div class="flex items-center justify-between gap-3">
            <p class="text-[13px] text-ink-soft">{{ mobileListCaption }}</p>
            <UButton v-if="selectedDayId" variant="ghost" color="neutral" size="sm" @click.stop="$emit('day-click', { fullDate: null })">Tout le mois</UButton>
            <UButton v-else-if="mobileListFromToday" variant="ghost" color="neutral" size="sm" @click="() => { mobileShowPastMonth = !mobileShowPastMonth }">
              {{ mobileShowPastMonth ? 'Masquer les jours passés' : 'Voir les jours passés' }}
            </UButton>
          </div>
          <UEmpty v-if="mobileGroups.length === 0" icon="i-lucide-calendar-x" :title="mobileEmptyListTitle" />
          <CalendarDayList v-else :groups="mobileGroups" @item-click="$emit('item-click', $event)" />
        </div>

        <!-- Grand écran : grille du mois. -->
        <div class="hidden min-h-0 flex-1 flex-col md:flex">
          <div class="grid grid-cols-7 border-b border-line dark:border-gray-800">
            <div v-for="day in weekDays" :key="day" class="px-2 py-2 text-[13px] text-ink-soft">{{ day }}</div>
          </div>
          <div class="grid flex-1 grid-cols-7 grid-rows-6">
            <div
              v-for="day in calendarDays"
              :key="day.dateStr"
              :data-calendar-date="day.dateStr"
              class="group flex min-h-[104px] cursor-pointer flex-col gap-1 border-b border-r border-line p-1.5 transition-colors hover:bg-mist/40 [&:nth-child(7n)]:border-r-0 dark:border-gray-800"
              :class="[!day.isCurrentMonth && 'bg-mist/30', selectedDayId === day.dateStr && 'bg-mist/70']"
              @click="handleDayClick(day)"
              @dragover.prevent
              @drop="onDrop($event, day)"
            >
              <div class="flex items-start justify-between">
                <span
                  class="flex size-7 items-center justify-center rounded-full text-[13px] tabular-nums"
                  :class="day.isToday ? 'bg-ink font-bold text-white' : day.isCurrentMonth ? 'text-ink dark:text-white' : 'text-ink-faint'"
                >{{ day.dayNumber }}</span>
                <button
                  v-if="!disableAdd"
                  type="button"
                  class="rounded-md p-1 text-ink-soft opacity-0 transition-opacity hover:bg-white hover:text-ink focus-visible:opacity-100 group-hover:opacity-100"
                  :aria-label="`Nouveau rendez-vous le ${formatDateFull(day.dateStr)}`"
                  @click.stop="$emit('add-event', day.fullDate)"
                >
                  <UIcon name="i-lucide-plus" class="size-3.5" aria-hidden="true" />
                </button>
              </div>
              <div class="flex min-h-0 flex-1 flex-col gap-1">
                <button
                  v-for="item in day.items.slice(0, 3)"
                  :key="item[itemIdKey]"
                  type="button"
                  class="flex w-full min-w-0 items-center gap-1.5 rounded-md px-1.5 py-1 text-left text-[12px] leading-tight transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900"
                  :class="eventChipClass(item[itemStatusKey])"
                  :title="`${getCreneauLabel(item)} · ${getPatientLabel(item)}${attentionLabel(item[itemStatusKey]) ? ' · ' + attentionLabel(item[itemStatusKey]) : ''}`"
                  :draggable="canMoveItem(item)"
                  :data-appointment-id="item[itemIdKey]"
                  @click.stop="$emit('item-click', item)"
                  @dragstart="onDragStart($event, item)"
                >
                  <span class="shrink-0 tabular-nums">{{ getCreneauStart(item) }}</span>
                  <span class="truncate font-semibold">
                    <slot name="item" :item="item">{{ getPatientLabel(item) }}</slot>
                  </span>
                </button>
                <button
                  v-if="day.items.length > 3"
                  type="button"
                  class="mt-auto rounded-md px-1.5 py-0.5 text-left text-[12px] text-ink-soft hover:bg-white hover:text-ink"
                  @click.stop="handleDayClick(day)"
                >
                  {{ day.items.length - 3 }} de plus
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- VUE LISTE : la même liste par jour, du mois affiché. -->
      <div v-else class="pt-2 md:p-6">
        <UEmpty v-if="listGroups.length === 0" icon="i-lucide-calendar-x" title="Aucun rendez-vous ce mois-ci" />
        <CalendarDayList v-else :groups="listGroups" class="md:mx-auto md:max-w-3xl" @item-click="$emit('item-click', $event)" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import {
  appointmentDayFrance,
  calendarDayKeyFromDate,
  parseAppointmentDateFrance,
} from '@oneandlab/shared-utils';
import { formatSlotShortFr } from '~/utils/appointment-datetime-fr';
import { computed, nextTick, ref, watch } from 'vue';
import { appointmentPatientDisplayName } from '~/utils/appointment-patient-display';

// --- TYPES & PROPS ---
interface CalendarItem {
  id?: string | number;
  [key: string]: any;
}

interface Props {
  items?: CalendarItem[];
  itemDateKey?: string;
  itemIdKey?: string;
  itemStatusKey?: string;
  startDate?: Date;
  selectedDay?: Date | null;
  disableAdd?: boolean;
  canMoveItem?: (item: CalendarItem) => boolean;
  /**
   * Mobile (vue mois) : sans jour sélectionné, n’afficher que les RDV à partir d’aujourd’hui
   * (évite de voir d’abord des jours passés du mois alors que le calendrier affiche le mois courant).
   */
  mobileListFromToday?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  items: () => [],
  itemDateKey: 'scheduled_at',
  itemIdKey: 'id',
  itemStatusKey: 'status',
  startDate: () => new Date(appointmentDayFrance(new Date()) + 'T12:00:00'),
  selectedDay: null,
  disableAdd: false,
  canMoveItem: () => true,
  mobileListFromToday: false,
});

const emit = defineEmits<{
  'update:date': [date: Date];
  'item-click': [item: any];
  'day-click': [day: any];
  'add-event': [date?: Date];
  'item-drop': [item: any, newDate: Date];
}>();

// --- STATE ---
const currentDate = ref(new Date(props.startDate));
const currentView = ref<'month' | 'list'>('month');
/** Mobile + mobileListFromToday : afficher aussi les jours passés du mois dans la liste */
const mobileShowPastMonth = ref(false);
const weekDays = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

const views: Array<{ id: 'list' | 'month'; label: string }> = [
  { id: 'month', label: 'Mois' },
  { id: 'list', label: 'Liste' }
];

// --- COMPUTED ---

const isCurrentMonth = computed(() => {
  const today = new Date(appointmentDayFrance(new Date()) + 'T12:00:00');
  return today.getFullYear() === currentDate.value.getFullYear() && today.getMonth() === currentDate.value.getMonth();
});

const currentLabel = computed(() => {
  return new Intl.DateTimeFormat('fr-FR', { month: 'long', year: 'numeric' }).format(currentDate.value);
});

const selectedDayId = computed(() => (props.selectedDay ? calendarDayKeyFromDate(props.selectedDay) : null));

const calendarDays = computed(() => {
  const year = currentDate.value.getFullYear();
  const month = currentDate.value.getMonth();

  // First day of the month
  const firstDayOfMonth = new Date(year, month, 1);
  // Padding days (start from Monday)
  const dayOfWeek = firstDayOfMonth.getDay(); // 0 (Sun) to 6 (Sat)
  const diff = dayOfWeek === 0 ? 6 : dayOfWeek - 1; // 0 = Mon, 6 = Sun

  const startDate = new Date(year, month, 1 - diff);
  const today = new Date(appointmentDayFrance(new Date()) + 'T12:00:00');
  today.setHours(0,0,0,0);

  const days = [];
  // 6 weeks * 7 days = 42 cells
  for (let i = 0; i < 42; i++) {
    const date = new Date(startDate);
    date.setDate(startDate.getDate() + i);
    const dateStr = calendarDayKeyFromDate(date);

    // Filter items for this day
    const dayItems = props.items.filter(item => {
      return appointmentDayFrance(item[props.itemDateKey]) === dateStr;
    }).sort((a, b) => parseAppointmentDateFrance(a[props.itemDateKey]).getTime() - parseAppointmentDateFrance(b[props.itemDateKey]).getTime());

    days.push({
      dateStr,
      dayNumber: date.getDate(),
      fullDate: date,
      isCurrentMonth: date.getMonth() === month,
      isToday: calendarDayKeyFromDate(date) === calendarDayKeyFromDate(today),
      items: dayItems
    });
  }
  return days;
});

// For List View
const allSortedItems = computed(() => {
  const start = new Date(currentDate.value.getFullYear(), currentDate.value.getMonth(), 1);
  const end = new Date(currentDate.value.getFullYear(), currentDate.value.getMonth() + 1, 0);

  return props.items.filter(item => {
    const key = appointmentDayFrance(item[props.itemDateKey]);
    return key >= calendarDayKeyFromDate(start) && key <= calendarDayKeyFromDate(end);
  }).sort((a, b) => parseAppointmentDateFrance(a[props.itemDateKey]).getTime() - parseAppointmentDateFrance(b[props.itemDateKey]).getTime());
});

const groupedItems = computed(() => {
  const groups: Record<string, any[]> = {};
  allSortedItems.value.forEach(item => {
    const dateStr = appointmentDayFrance(item[props.itemDateKey]);
    if (!groups[dateStr]) groups[dateStr] = [];
    groups[dateStr].push(item);
  });
  return groups;
});

/** Sur mobile : jour sélectionné → ce jour uniquement ; sinon mois (éventuellement à partir d’aujourd’hui) */
const mobileListGroups = computed(() => {
  if (selectedDayId.value) {
    const id = selectedDayId.value;
    const items = props.items
      .filter((item) => appointmentDayFrance(item[props.itemDateKey]) === id)
      .sort(
        (a, b) =>
          parseAppointmentDateFrance(a[props.itemDateKey]).getTime() - parseAppointmentDateFrance(b[props.itemDateKey]).getTime(),
      );
    return items.length ? { [id]: items } : {};
  }
  const base = groupedItems.value;
  if (props.mobileListFromToday && !mobileShowPastMonth.value) {
    const today = new Date(appointmentDayFrance(new Date()) + 'T12:00:00');
    today.setHours(0, 0, 0, 0);
    const todayStr = calendarDayKeyFromDate(today);
    const filtered: Record<string, any[]> = {};
    const keys = Object.keys(base).filter((k) => k >= todayStr).sort();
    keys.forEach((k) => {
      filtered[k] = base[k];
    });
    return filtered;
  }
  const ordered: Record<string, any[]> = {};
  Object.keys(base)
    .sort()
    .forEach((k) => {
      ordered[k] = base[k];
    });
  return ordered;
});

const mobileEmptyListTitle = computed(() => {
  if (selectedDayId.value) return 'Aucun rendez-vous ce jour-là';
  if (props.mobileListFromToday && !mobileShowPastMonth.value) {
    return 'Aucun rendez-vous à venir ce mois-ci';
  }
  return 'Aucun rendez-vous ce mois-ci';
});

/** Groupes prêts pour la liste partagée (titre = jour en toutes lettres). */
function toGroups(record: Record<string, any[]>) {
  return Object.keys(record).map((key) => ({ key, title: formatDateFull(key), items: record[key] ?? [] }));
}
const mobileGroups = computed(() => toGroups(mobileListGroups.value));
const listGroups = computed(() => toGroups(groupedItems.value));

const mobileListCaption = computed(() => {
  if (selectedDayId.value) return 'Rendez-vous du jour choisi';
  if (props.mobileListFromToday && !mobileShowPastMonth.value) return 'À venir ce mois-ci';
  return 'Tout le mois';
});

watch(selectedDayId, (id) => {
  if (id) mobileShowPastMonth.value = false;
});

// --- METHODS ---

function formatDateFull(dateStr: string) {
  return new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date(dateStr + 'T12:00:00'));
}



/** Créneau court commun (« 08:00–10:00 », « Toute la journée »). */
function getCreneauLabel(item: any): string {
  return formatSlotShortFr(item.form_data?.availability, item[props.itemDateKey], item.form_data) || 'Horaire à définir';
}

/** Heure de début seule pour les pastilles de la grille (« 08:00 », « Journée »). */
function getCreneauStart(item: any): string {
  const label = getCreneauLabel(item);
  if (label === 'Toute la journée') return 'Journée';
  return label.split('–')[0] ?? label;
}

/** Couleur des rendez-vous dans la grille : neutre par défaut, couleur seulement pour ce qui demande l'attention. */
function eventChipClass(status: string): string {
  if (status === 'pending') return 'bg-warning-50 text-warning-800 hover:bg-warning-100';
  if (status === 'inProgress' || status === 'referred') return 'bg-blue-50 text-blue-800 hover:bg-blue-100';
  if (['canceled', 'cancelled', 'refused', 'expired'].includes(status)) return 'text-ink-faint line-through hover:bg-white';
  return 'bg-mist text-ink hover:bg-[#eaefed] dark:bg-gray-800 dark:text-white';
}

function attentionLabel(status: string): string {
  const map: Record<string, string> = { pending: 'En attente', referred: 'Transmis', inProgress: 'En cours', canceled: 'Annulé', cancelled: 'Annulé', refused: 'Refusé', expired: 'Expiré' };
  return map[status] ?? '';
}

// Nom du patient : helper unifié (form_data chaîne ou objet, relative, racine)
function getPatientLabel(item: any): string {
  const fromHelper = appointmentPatientDisplayName(item);
  if (fromHelper) return fromHelper;
  if (item.patient_name) return item.patient_name;
  return item.title || 'Patient';
}


function navigate(dir: number) {
  const d = new Date(currentDate.value);
  d.setDate(1);
  d.setMonth(d.getMonth() + dir);
  currentDate.value = d;
  emit('update:date', d);
}

function goToToday() {
  const now = new Date(appointmentDayFrance(new Date()) + 'T12:00:00');
  currentDate.value = now;
  emit('update:date', now);
}

function handleDayClick(day: any) {
  emit('day-click', day);
  if (import.meta.client) {
    nextTick(() => {
      document.getElementById('calendar-mobile-day-list')?.scrollIntoView({
        behavior: 'smooth',
        block: 'start',
      });
    });
  }
}

// Drag & Drop Logic
function onDragStart(event: DragEvent, item: any) {
  if (!props.canMoveItem(item)) { event.preventDefault(); return; }
  if (event.dataTransfer) {
    event.dataTransfer.dropEffect = 'move';
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('application/x-cary-appointment-id', String(item[props.itemIdKey]));
  }
}

function onDrop(event: DragEvent, day: any) {
  const id = event.dataTransfer?.getData('application/x-cary-appointment-id');
  const item = props.items.find(item => String(item[props.itemIdKey]) === id);
  if (item && day.fullDate && props.canMoveItem(item)) {
    // Don't emit if same day
    const oldDateStr = appointmentDayFrance(item[props.itemDateKey]);
    if (oldDateStr !== day.dateStr) {
      emit('item-drop', item, day.fullDate);
    }
  }
}



watch(() => props.startDate, (newVal) => {
  if (newVal) currentDate.value = new Date(newVal);
});
</script>
