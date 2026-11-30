<template>
  <header
    class="sticky top-[var(--app-banner-offset,0px)] z-[200] border-b pt-[env(safe-area-inset-top)] transition-[background-color,border-color] duration-300"
    :class="scrolled ? 'border-line bg-white' : 'border-transparent bg-transparent'"
  >
    <div
      class="flex h-[72px] w-full items-center gap-3 px-5 sm:px-6 lg:h-[88px] lg:gap-5 lg:pl-10 lg:pr-8"
    >
      <NuxtLink to="/" class="flex shrink-0 items-center gap-2" aria-label="Cary — Accueil">
        <img
          src="/images/logo-cary-header.png"
          alt="Cary"
          width="132"
          height="40"
          class="h-8 w-auto max-h-9 object-contain object-left sm:h-9"
          loading="eager"
          fetchpriority="high"
        />
      </NuxtLink>

      <span v-if="isBooking" class="flex min-w-0 items-center gap-2 border-l border-gray-200 pl-3 text-xs font-semibold text-primary-800 dark:border-gray-700 dark:text-primary-200 sm:pl-5 sm:text-sm"><UIcon name="i-lucide-calendar" class="hidden size-4 shrink-0 sm:block" aria-hidden="true" />Votre rendez-vous</span>
      <nav v-else class="hidden min-w-0 flex-1 items-center gap-0 lg:flex" aria-label="Navigation principale">
        <UPopover v-for="group in navigationGroups" :key="group.label" :content="{ align: 'start', sideOffset: 10 }" :ui="{ content: 'rounded-2xl bg-white ring-1 ring-line shadow-[0_16px_40px_rgb(15_31_29/0.10)]' }">
          <button type="button" class="nav-link group gap-1" :class="{ '!text-ink !font-semibold': group.items.some(item => route.path === item.to) }">
            {{ group.label }}<UIcon name="i-lucide-chevron-down" class="size-3.5 transition-transform duration-200 group-data-[state=open]:rotate-180" aria-hidden="true" />
          </button>
          <template #content>
            <div class="w-64 p-1.5">
              <NuxtLink
                v-for="item in group.items"
                :key="item.to"
                :to="item.to"
                class="flex min-h-11 items-center justify-between gap-3 rounded-xl px-3 text-[13px] font-medium text-ink transition-colors hover:bg-mist aria-[current=page]:bg-mint"
                :aria-current="route.path === item.to ? 'page' : undefined"
              >
                {{ item.label }}<UIcon name="i-lucide-arrow-up-right" class="size-3.5 text-ink-faint" aria-hidden="true" />
              </NuxtLink>
            </div>
          </template>
        </UPopover>
        <NuxtLink v-for="link in directLinks" :key="link.to" :to="link.to" class="nav-link" :aria-current="route.path === link.to ? 'page' : undefined">{{ link.label }}</NuxtLink>
        <NuxtLink to="/contact" class="nav-link" :aria-current="route.path === '/contact' ? 'page' : undefined">Contact</NuxtLink>
      </nav>

      <div class="ml-auto flex min-w-0 shrink-0 items-center gap-1 sm:gap-2">
        <template v-if="isAuthenticated && user">
          <!-- Notifications (tous breakpoints, comme layout default) -->
          <div class="relative z-10 shrink-0" ref="notificationsMenuRef">
            <button
              type="button"
              class="relative flex h-11 min-h-[44px] w-11 min-w-[44px] shrink-0 items-center justify-center rounded-lg text-ink-soft transition-colors hover:bg-mist active:bg-line dark:text-gray-300 dark:hover:bg-gray-800 sm:h-9 sm:w-9 sm:min-h-9 sm:min-w-9"
              :aria-label="`Notifications${unreadCount > 0 ? ` (${unreadCount} non lues)` : ''}`"
              :aria-expanded="notificationsMenuOpen"
              @click.stop="toggleNotificationsMenu"
            >
              <ClientOnly>
                <template #default>
                  <UIcon name="i-lucide-bell" class="h-5 w-5" />
                </template>
                <template #fallback>
                  <span class="h-5 w-5" />
                </template>
              </ClientOnly>
              <span
                v-if="unreadCount > 0"
                class="absolute -right-0.5 -top-0.5 box-border inline-grid min-h-[18px] min-w-[18px] place-items-center rounded-full border-2 border-white bg-red-500 px-[3px] text-center text-[10px] font-semibold tabular-nums leading-[10px] text-white shadow-sm dark:border-gray-900"
              >
                {{ unreadCount > 9 ? '9+' : unreadCount }}
              </span>
            </button>
            <div
              v-if="notificationsMenuOpen"
              class="fixed inset-x-3 top-[calc(var(--app-banner-offset,0px)+env(safe-area-inset-top)+3.5rem)] z-[220] max-h-[min(24rem,calc(100dvh-5rem))] w-auto overflow-y-auto overflow-x-hidden rounded-lg border border-gray-200 bg-white py-1 shadow-lg md:absolute md:inset-x-auto md:left-auto md:right-0 md:top-auto md:mt-2 md:z-[220] md:w-80 md:max-h-96 dark:border-gray-700 dark:bg-gray-900"
            >
              <div
                v-if="notificationItems.length === 0 || (notificationItems.length === 1 && notificationItems[0].disabled)"
                class="px-4 py-3 text-center text-sm text-gray-500 dark:text-gray-400"
              >
                Aucune notification
              </div>
              <template v-else>
                <button
                  v-for="(item, index) in notificationItems"
                  :key="index"
                  type="button"
                  :disabled="item.disabled"
                  class="flex w-full flex-col gap-1 px-4 py-3 text-left text-sm transition-colors"
                  :class="{
                    'cursor-not-allowed opacity-50': item.disabled,
                    'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-gray-800/80': item.isRead,
                    'font-medium text-gray-700 hover:bg-gray-50 active:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800': !item.isRead,
                  }"
                  @click="handleNotificationClick(item)"
                >
                  <span :class="{ 'font-medium': !item.isRead }">{{ item.label }}</span>
                  <span v-if="item.description" class="text-xs text-gray-400">{{ item.description }}</span>
                </button>
              </template>
            </div>
          </div>

          <!-- Menu avatar (desktop) -->
          <div class="relative z-10 hidden shrink-0 sm:block" ref="userMenuRef">
            <button
              type="button"
              class="relative flex h-11 min-h-[44px] w-11 min-w-[44px] shrink-0 items-center justify-center rounded-lg text-gray-600 transition-colors hover:bg-mist active:bg-line dark:text-gray-300 dark:hover:bg-gray-800 sm:h-9 sm:w-9 sm:min-h-9 sm:min-w-9"
              :aria-label="`Menu utilisateur: ${userDisplayName}`"
              :aria-expanded="userMenuOpen"
              @click.stop="toggleUserMenu"
            >
              <ClientOnly>
                <template #default>
                  <UserAvatar
                    v-if="user"
                    :src="user?.profile_image_url ?? user?.avatar"
                    :initial="(user?.first_name?.charAt(0) || user?.email?.charAt(0) || 'U').toUpperCase()"
                    :alt="userDisplayName"
                    size="sm"
                    bare
                  />
                </template>
                <template #fallback>
                  <div class="h-9 w-9 shrink-0 animate-pulse rounded-lg bg-gray-100 dark:bg-gray-800" />
                </template>
              </ClientOnly>
            </button>
            <Transition
              enter-active-class="transition ease-out duration-150"
              enter-from-class="translate-y-1 opacity-0"
              enter-to-class="translate-y-0 opacity-100"
              leave-active-class="transition ease-in duration-100"
              leave-from-class="translate-y-0 opacity-100"
              leave-to-class="translate-y-1 opacity-0"
            >
              <div
                v-if="userMenuOpen"
                class="fixed inset-x-3 top-[calc(var(--app-banner-offset,0px)+env(safe-area-inset-top)+3.5rem)] z-[220] max-h-[min(24rem,calc(100dvh-5rem))] w-auto overflow-y-auto overflow-x-hidden rounded-xl border border-gray-200/80 bg-white shadow-xl md:absolute md:inset-x-auto md:left-auto md:right-0 md:top-auto md:z-[220] md:mt-2 md:w-64 md:max-h-none md:overflow-hidden dark:border-gray-700 dark:bg-gray-900 dark:shadow-none"
              >
                <div
                  class="border-b border-gray-100 bg-gray-50 px-4 py-3 dark:border-gray-700 dark:bg-gray-800/50"
                >
                  <div class="flex items-center gap-3">
                    <img
                      v-if="user?.profile_image_url ?? user?.avatar"
                      :src="(user?.profile_image_url ?? user?.avatar) as string"
                      :alt="userDisplayName"
                      class="h-10 w-10 rounded-full object-cover shadow ring-2 ring-white dark:ring-gray-700"
                    />
                    <div
                      v-else
                      class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-primary-500 to-primary-600 font-normal text-white shadow ring-2 ring-white dark:ring-gray-700"
                    >
                      {{ (user?.first_name?.charAt(0) || user?.email?.charAt(0) || 'U').toUpperCase() }}
                    </div>
                    <div class="min-w-0 flex-1">
                      <p class="truncate text-sm font-normal text-gray-900 dark:text-white">
                        {{ userDisplayName }}
                      </p>
                      <span
                        class="inline-flex items-center rounded-md bg-primary-100 px-2 py-0.5 text-xs font-medium text-primary-700 dark:bg-primary-900/40 dark:text-primary-300"
                      >
                        {{ roleLabel }}
                      </span>
                    </div>
                  </div>
                </div>
                <div class="py-1.5">
                  <template v-for="(item, index) in userMenuItems" :key="index">
                    <button
                      v-if="item.type !== 'divider'"
                      type="button"
                      class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm text-gray-700 transition-colors hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800/50"
                      @click="handleUserMenuItemClick(item)"
                    >
                      <UIcon
                        v-if="item.icon"
                        :name="item.icon"
                        class="h-4 w-4 flex-shrink-0 text-gray-500 dark:text-gray-400"
                      />
                      <span>{{ item.label }}</span>
                    </button>
                    <div v-else class="my-1 border-t border-gray-100 dark:border-gray-700" />
                  </template>
                </div>
              </div>
            </Transition>
          </div>
        </template>

        <NuxtLink
          v-else
          to="/login"
          @click.prevent="goLogin"
          class="hidden min-h-10 items-center gap-2 rounded-full bg-white px-4 text-sm font-medium text-ink transition-colors hover:bg-mist sm:inline-flex"
        >
          Se connecter
        </NuxtLink>

        <NuxtLink
          v-if="!isBooking"
          :to="appointmentNewUrl"
          class="inline-flex min-h-10 items-center gap-2 whitespace-nowrap rounded-full bg-mint px-4 text-sm font-semibold text-ink transition-colors hover:bg-primary-100"
        >
          Réserver<UIcon name="i-lucide-plus" class="size-4" aria-hidden="true" />
        </NuxtLink>

        <button
          type="button"
          class="ml-1 flex size-11 items-center justify-center rounded-full bg-mist text-ink hover:bg-line lg:hidden"
          ref="mobileTrigger"
          aria-label="Ouvrir le menu"
          aria-controls="public-mobile-navigation"
          :aria-expanded="mobileOpen"
          @click="mobileOpen = true"
        >
          <UIcon :name="mobileOpen ? 'i-lucide-x' : 'i-lucide-menu'" class="h-5 w-5" />
        </button>
      </div>
    </div>

    <ClientOnly>
    <Teleport to="body">
      <!-- Menu mobile « drill » : rubriques, puis sous-pages qui glissent depuis la droite avec retour. -->
      <dialog ref="mobileDialog" id="public-mobile-navigation" aria-labelledby="mobile-navigation-title"
        class="fixed inset-0 m-0 h-dvh max-h-none w-full max-w-none bg-transparent p-0 font-display text-ink backdrop:bg-ink/30"
        @cancel="mobileOpen = false" @close="mobileOpen = false">
        <button type="button" class="absolute inset-0 h-full w-full cursor-default" aria-label="Fermer le menu en arrière-plan" tabindex="-1" @click="mobileOpen = false" />
        <div class="relative ml-auto flex h-full w-full max-w-md flex-col overflow-hidden bg-white">
          <div class="flex h-[72px] shrink-0 items-center justify-between gap-3 px-4 pt-[env(safe-area-inset-top)]">
            <button v-if="drillGroup" type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-mist pl-3 pr-4 text-sm font-semibold text-ink" @click="drillKey = null">
              <UIcon name="i-lucide-chevron-left" class="size-4" aria-hidden="true" />Retour
            </button>
            <NuxtLink v-else to="/" class="inline-flex" aria-label="Cary — Accueil" @click="mobileOpen = false">
              <img src="/images/logo-cary-header.png" alt="Cary" width="132" height="40" class="h-8 w-auto object-contain" />
            </NuxtLink>
            <h2 id="mobile-navigation-title" class="sr-only">{{ drillGroup ? drillGroup.label : 'Menu' }}</h2>
            <button autofocus type="button" aria-label="Fermer le menu" class="flex size-11 items-center justify-center rounded-full bg-mist text-ink" @click="mobileOpen = false">
              <UIcon name="i-lucide-x" class="size-5" aria-hidden="true" />
            </button>
          </div>

          <div class="relative min-h-0 flex-1">
            <Transition :name="drillGroup ? 'drill-in' : 'drill-out'">
              <!-- Niveau 1 -->
              <nav v-if="!drillGroup" key="root" aria-label="Navigation mobile" class="absolute inset-0 overflow-y-auto overscroll-contain px-4 pb-6 pt-2">
                <ul class="space-y-1">
                  <li v-for="group in drillGroups" :key="group.key">
                    <button type="button" class="flex min-h-16 w-full items-center justify-between gap-3 rounded-2xl px-3 text-left text-[26px] font-medium tracking-[-0.02em] text-ink transition-colors hover:bg-mist" @click="drillKey = group.key">
                      {{ group.label }}<span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-mist" aria-hidden="true"><UIcon name="i-lucide-chevron-right" class="size-4" /></span>
                    </button>
                  </li>
                  <li>
                    <NuxtLink to="/contact" class="flex min-h-16 w-full items-center justify-between gap-3 rounded-2xl px-3 text-[26px] font-medium tracking-[-0.02em] text-ink transition-colors hover:bg-mist" @click="mobileOpen = false">
                      Contact<span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-mist" aria-hidden="true"><UIcon name="i-lucide-arrow-up-right" class="size-4" /></span>
                    </NuxtLink>
                  </li>
                </ul>
                <div class="mt-6 rounded-[22px] bg-mint p-4">
                  <p class="text-sm font-semibold text-ink">Une prise de sang ou un soin à domicile ?</p>
                  <p class="mt-1 text-xs leading-snug text-ink-soft">Choisissez le soin et l’horaire. Nous trouvons le professionnel.</p>
                  <NuxtLink :to="appointmentNewUrl" class="mt-3 inline-flex min-h-10 items-center gap-2 rounded-full bg-white px-4 text-sm font-semibold text-ink" @click="mobileOpen = false">
                    Réserver une visite<UIcon name="i-lucide-arrow-right" class="size-4" aria-hidden="true" />
                  </NuxtLink>
                </div>
              </nav>

              <!-- Niveau 2 -->
              <div v-else :key="drillGroup.key" class="absolute inset-0 overflow-y-auto overscroll-contain px-4 pb-6 pt-2">
                <p class="px-3 text-[26px] font-medium tracking-[-0.02em] text-ink">{{ drillGroup.label }}</p>
                <p v-if="drillGroup.intro" class="mt-1 px-3 text-sm text-ink-soft">{{ drillGroup.intro }}</p>
                <ul class="mt-4 space-y-2">
                  <li v-for="item in drillGroup.items" :key="item.label">
                    <NuxtLink
                      v-if="item.to"
                      :to="item.to"
                      class="flex w-full items-center gap-3 rounded-2xl bg-mist p-3 text-left transition-colors hover:bg-line aria-[current=page]:bg-mint"
                      :aria-current="route.path === item.to ? 'page' : undefined"
                      @click="mobileOpen = false"
                    >
                      <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white text-ink" aria-hidden="true"><UIcon :name="item.icon" class="size-5" /></span>
                      <span class="min-w-0 flex-1">
                        <span class="block text-[15px] font-semibold text-ink">{{ item.label }}</span>
                        <span v-if="item.description" class="block text-xs leading-snug text-ink-soft">{{ item.description }}</span>
                      </span>
                      <UIcon name="i-lucide-chevron-right" class="size-4 shrink-0 text-ink-faint" aria-hidden="true" />
                    </NuxtLink>
                    <button v-else type="button" class="flex w-full items-center gap-3 rounded-2xl bg-mist p-3 text-left transition-colors hover:bg-line" @click="item.action?.()">
                      <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white text-ink" aria-hidden="true"><UIcon :name="item.icon" class="size-5" /></span>
                      <span class="min-w-0 flex-1 text-[15px] font-semibold text-ink">{{ item.label }}</span>
                      <UIcon name="i-lucide-chevron-right" class="size-4 shrink-0 text-ink-faint" aria-hidden="true" />
                    </button>
                  </li>
                </ul>
              </div>
            </Transition>
          </div>

          <div class="flex shrink-0 gap-2 border-t border-line px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
            <NuxtLink v-if="!isAuthenticated" to="/login" class="flex min-h-12 flex-1 items-center justify-center rounded-full bg-mist px-4 text-sm font-semibold text-ink" @click.prevent="goLogin">Se connecter</NuxtLink>
            <NuxtLink :to="appointmentNewUrl" class="flex min-h-12 flex-1 items-center justify-center gap-2 rounded-full bg-ink px-4 text-sm font-semibold text-white" @click="mobileOpen = false">
              Réserver<UIcon name="i-lucide-plus" class="size-4" aria-hidden="true" />
            </NuxtLink>
          </div>
        </div>
      </dialog>
    </Teleport>
    </ClientOnly>
  </header>
</template>

<script setup lang="ts">
import { apiFetch } from '~/utils/api';

const { holdCount } = useBookingApiHold();
const route = useRoute();
const { isAuthenticated } = useAuth();
const { user, roleLabel, userMenuItems, userDisplayName } = useHeaderUserMenu();
const { appointmentNewUrl } = useAppointmentNewUrl();

const notifications = useState<any[]>('notifications.list', () => []);

const scrolled = ref(false);
const mobileOpen = ref(false);
const mobileDialog = ref<HTMLDialogElement | null>(null);
const mobileTrigger = ref<HTMLButtonElement | null>(null);
const isBooking = computed(() => route.path.startsWith('/rendez-vous'));
let previousBodyOverflow = '';
let desktopQuery: MediaQueryList | undefined;
function closeMenuOnDesktop() {
  if (desktopQuery?.matches) mobileOpen.value = false;
}
const userMenuOpen = ref(false);
const userMenuRef = ref<HTMLElement | null>(null);
const notificationsMenuOpen = ref(false);
const notificationsMenuRef = ref<HTMLElement | null>(null);

const loginHref = computed(
  () => `/login?returnTo=${encodeURIComponent(route.fullPath)}`,
);
/** Le lien affiché reste « /login » (une seule URL pour les moteurs) ; la page de retour est ajoutée au clic. */
function goLogin() {
  mobileOpen.value = false;
  void navigateTo(loginHref.value);
}

const patientMenuItems = computed(() => [
  { label: 'Réserver une visite', to: appointmentNewUrl.value },
  { label: 'Laboratoires', to: '/laboratoires' },
  { label: 'Infirmiers', to: '/infirmiers' },
  { label: 'Comment ça marche', to: '/pour-les-patients' },
  { label: 'Guides pratiques', to: '/guides' },
]);

/** Pages infirmiers / laboratoires (présentation + tarifs sur une seule page) : liens directs, pas de menu. */
const directLinks = [
  { label: 'Infirmiers', to: '/pour-les-infirmiers' },
  { label: 'Laboratoires', to: '/pour-les-laboratoires' },
  { label: 'Pros de santé', to: '/pour-les-professionnels' },
];

type DrillItem = { label: string; description?: string; icon: string; to?: string; action?: () => void };
type DrillGroup = { key: string; label: string; intro?: string; items: DrillItem[] };

/** Rubriques du menu mobile (mêmes destinations que le menu ordinateur, avec icône et précision). */
const drillGroups = computed<DrillGroup[]>(() => {
  const groups: DrillGroup[] = [
    {
      key: 'patients',
      label: 'Patients',
      intro: 'Prise de sang et soins infirmiers chez vous.',
      items: [
        { label: 'Réserver une visite', description: 'Choisissez le soin et l’horaire', icon: 'i-lucide-calendar-plus', to: appointmentNewUrl.value },
        { label: 'Laboratoires', description: 'Les laboratoires près de chez vous', icon: 'i-lucide-flask-conical', to: '/laboratoires' },
        { label: 'Infirmiers', description: 'Les infirmiers près de chez vous', icon: 'i-lucide-syringe', to: '/infirmiers' },
        { label: 'Comment ça marche', description: 'Le parcours, étape par étape', icon: 'i-lucide-route', to: '/pour-les-patients' },
        { label: 'Guides pratiques', description: 'Prix, ordonnance, jeûne, résultats', icon: 'i-lucide-book-open', to: '/guides' },
      ],
    },
    {
      key: 'pros',
      label: 'Professionnels',
      intro: 'Recevez des rendez-vous ou orientez vos patients.',
      items: [
        { label: 'Infirmiers', description: 'Recevez des demandes de soins dans votre zone', icon: 'i-lucide-syringe', to: '/pour-les-infirmiers' },
        { label: 'Laboratoires', description: 'Recevez des prises de sang à domicile', icon: 'i-lucide-flask-conical', to: '/pour-les-laboratoires' },
        { label: 'Pros de santé', description: 'Médecins, sages-femmes, pharmaciens…', icon: 'i-lucide-stethoscope', to: '/pour-les-professionnels' },
      ],
    },
  ];
  if (isAuthenticated.value && user.value) {
    groups.unshift({
      key: 'account',
      label: 'Mon compte',
      intro: [userDisplayName.value, roleLabel.value].filter(Boolean).join(' · '),
      items: (userMenuItems.value as any[])
        .filter((item) => item.type !== 'divider')
        .map((item) => ({ label: item.label, icon: item.icon || 'i-lucide-circle', action: () => handleMobileUserItem(item) })),
    });
  }
  return groups;
});
const drillKey = ref<string | null>(null);
const drillGroup = computed(() => drillGroups.value.find((g) => g.key === drillKey.value) ?? null);
watch(mobileOpen, (open) => {
  if (!open) drillKey.value = null;
});

const navigationGroups = computed(() => [
  { label: 'Patients', items: patientMenuItems.value },
]);

function toggleNotificationsMenu() {
  if (!notificationsMenuOpen.value) {
    userMenuOpen.value = false;
  }
  notificationsMenuOpen.value = !notificationsMenuOpen.value;
}

function toggleUserMenu() {
  if (!userMenuOpen.value) {
    notificationsMenuOpen.value = false;
  }
  userMenuOpen.value = !userMenuOpen.value;
}

function handleUserMenuItemClick(item: { click?: () => void }) {
  item.click?.();
  userMenuOpen.value = false;
}

function handleMobileUserItem(item: { click?: () => void }) {
  item.click?.();
  mobileOpen.value = false;
}

function handleNotificationClick(item: { disabled?: boolean; click?: () => void }) {
  if (item.disabled) return;
  item.click?.();
  notificationsMenuOpen.value = false;
}

// Cloche : badge = total serveur, « tout lire » en un appel (toutes les non lues, pas seulement les 10 affichées)
const { unreadCount, unreadChangedSinceLastPoll, markAllRead: markAllNotificationsAsRead } = useBellUnread();

watch(notificationsMenuOpen, async (isOpen) => {
  if (isOpen) await markAllNotificationsAsRead();
});

const handleClickOutside = (event: MouseEvent) => {
  if (userMenuRef.value && !userMenuRef.value.contains(event.target as Node)) {
    userMenuOpen.value = false;
  }
  if (notificationsMenuRef.value && !notificationsMenuRef.value.contains(event.target as Node)) {
    notificationsMenuOpen.value = false;
  }
};

function onScroll() {
  scrolled.value = window.scrollY > 10;
}

watch(
  () => route.path,
  () => {
    mobileOpen.value = false;
    userMenuOpen.value = false;
    notificationsMenuOpen.value = false;
  },
);

watch(mobileOpen, async (open) => {
  if (!import.meta.client) return;
  await nextTick();
  if (open) {
    userMenuOpen.value = false;
    notificationsMenuOpen.value = false;
    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    mobileDialog.value?.showModal();
  } else {
    mobileDialog.value?.close();
    document.body.style.overflow = previousBodyOverflow;
    mobileTrigger.value?.focus({ preventScroll: true });
  }
});

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
  window.removeEventListener('scroll', onScroll);
  if (import.meta.client) {
    if (mobileOpen.value) document.body.style.overflow = previousBodyOverflow;
    desktopQuery?.removeEventListener('change', closeMenuOnDesktop);
  }
});


const notificationItems = computed<Array<{ label: string; description?: string; isRead?: boolean; disabled?: boolean; click?: () => void }>>(() => {
  if (!notifications.value.length) {
    return [{ label: 'Aucune notification', disabled: true }];
  }

  return notifications.value.slice(0, 10).map((notif) => ({
    label: notif.title
      ? `${notif.title}${notif.message ? ` — ${notif.message}` : ''}`
      : notif.message || 'Notification',
    description: notif.created_at
      ? new Date(notif.created_at).toLocaleString('fr-FR')
      : undefined,
    isRead: !!notif.read_at,
    click: () => {
      const data =
        typeof notif.data === 'string'
          ? (() => {
              try {
                return JSON.parse(notif.data);
              } catch {
                return {};
              }
            })()
          : notif.data || {};
      const aptId = notif.appointment_id || data?.appointment_id;
      if (!aptId) return;
      const role = user.value?.role;
      if (
        (notif.type === 'care_gallery_photo' || notif.type === 'care_gallery_comment') &&
        (role === 'pro' || role === 'nurse')
      ) {
        const base = role === 'pro' ? '/pro' : '/nurse';
        const pid =
          data?.photo_id != null && String(data.photo_id).trim() !== ''
            ? String(data.photo_id)
            : null;
        void navigateTo({
          path: `${base}/appointments/${aptId}`,
          query: { careGallery: '1', ...(pid ? { carePhoto: pid } : {}) },
        });
        return;
      }
      if (role === 'patient') {
        const hash = notif.type === 'results_ready' ? '#resultats' : '';
        navigateTo({ path: `/patient/appointments/${aptId}`, hash });
      } else if (role === 'nurse') {
        navigateTo(`/nurse/appointments/${aptId}`);
      } else if (role === 'lab' || role === 'subaccount') {
        navigateTo(`/lab/appointments/${aptId}`);
      } else if (role === 'pro') {
        navigateTo(`/pro/appointments/${aptId}`);
      } else if (role === 'preleveur') {
        navigateTo(`/preleveur/appointments/${aptId}`);
      } else if (role === 'super_admin' || role === 'admin') {
        navigateTo(`/admin/appointments/${aptId}`);
      }
    },
  }));
});

const { start: startPolling } = usePolling(
  async () => {
    if (isAuthenticated.value) {
      // Requête légère d'abord : la liste n'est rechargée que si le total non lu a bougé.
      if (!(await unreadChangedSinceLastPoll())) return;
      const res = await apiFetch('/notifications?limit=10', { method: 'GET' });
      if (res && res.success) notifications.value = res.data;
    }
  },
  30000,
  { shouldSkip: () => holdCount.value > 0 },
);

onMounted(async () => {
  desktopQuery = window.matchMedia('(min-width: 1024px)');
  desktopQuery.addEventListener('change', closeMenuOnDesktop);
  document.addEventListener('click', handleClickOutside);
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  if (isAuthenticated.value) {
    // Le polling charge les notifications dès son démarrage (pas de double chargement).
    startPolling();
  }
});
</script>

<style scoped>
.nav-link {
  display: inline-flex;
  align-items: center;
  min-height: 44px;
  border-radius: 9999px;
  padding: 0.5rem 0.625rem;
  font-size: 0.8125rem;
  font-weight: 500;
  text-align: left;
  color: var(--color-ink-soft);
  transition: background-color 150ms, color 150ms;
}
.nav-link:hover { background: var(--color-mist); color: var(--color-ink); }
.nav-link:focus-visible, summary:focus-visible { outline: 2px solid var(--color-primary-900); outline-offset: 2px; }
.nav-link[aria-current='page'] { color: var(--color-ink); font-weight: 600; }
</style>

<style scoped>
.drill-in-enter-active,
.drill-in-leave-active,
.drill-out-enter-active,
.drill-out-leave-active {
  transition: transform 260ms cubic-bezier(0.2, 0.8, 0.2, 1), opacity 200ms ease;
}
.drill-in-enter-from { transform: translateX(100%); }
.drill-in-leave-to { transform: translateX(-24%); opacity: 0; }
.drill-out-enter-from { transform: translateX(-24%); opacity: 0; }
.drill-out-leave-to { transform: translateX(100%); }
@media (prefers-reduced-motion: reduce) {
  .drill-in-enter-active, .drill-in-leave-active, .drill-out-enter-active, .drill-out-leave-active { transition: none; }
}
</style>
