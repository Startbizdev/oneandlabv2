import { Platform } from 'react-native';
import { palette } from '@/theme/colors';

export interface HealthPlatformUiConfig {
  name: string;
  connectTitle: string;
  connectedSubtitle: string;
  disconnectedSubtitle: string;
  /** Phrase d'accueil : mesures réellement importées depuis cette plateforme. */
  measuresSentence: string;
  /** « Autorisez Cary à lire … » */
  readsLabel: string;
  /** Pas / activité importés (Apple Santé) ; absent sur Health Connect. */
  showsActivity: boolean;
  iconBg: string;
  iconColor: string;
}

export function getHealthPlatformUiConfig(): HealthPlatformUiConfig {
  if (Platform.OS === 'ios') {
    return {
      name: 'Apple Santé',
      connectTitle: 'Connecter Apple Santé',
      connectedSubtitle: 'Poids, activité et fréquence cardiaque',
      disconnectedSubtitle: 'Autorisez Cary à lire vos données Santé',
      measuresSentence: 'Vos pas, votre activité, votre fréquence cardiaque et votre poids au même endroit.',
      readsLabel: 'vos pas, votre fréquence cardiaque et votre poids',
      showsActivity: true,
      iconBg: palette.thirdParty.appleHealth,
      iconColor: palette.white,
    };
  }

  return {
    name: 'Health Connect',
    connectTitle: 'Connecter Health Connect',
    connectedSubtitle: 'Poids et fréquence cardiaque',
    disconnectedSubtitle: 'Autorisez Cary via Health Connect',
    measuresSentence: 'Votre poids et votre fréquence cardiaque au même endroit.',
    readsLabel: 'votre poids et votre fréquence cardiaque',
    /** Health Connect : pas, distance et calories ne sont plus demandés (règle de portée minimale Google Play). */
    showsActivity: false,
    iconBg: palette.thirdParty.healthConnect,
    iconColor: palette.white,
  };
}

export function formatHealthSyncRelative(iso?: string | null): string {
  if (!iso) return 'Pas encore synchronisé';
  const then = new Date(iso).getTime();
  if (Number.isNaN(then)) return 'Pas encore synchronisé';
  const diffMs = Date.now() - then;
  const minutes = Math.floor(diffMs / 60_000);
  if (minutes < 1) return 'À l’instant';
  if (minutes < 60) return `Il y a ${minutes} min`;
  const hours = Math.floor(minutes / 60);
  if (hours < 24) return `Il y a ${hours} h`;
  const days = Math.floor(hours / 24);
  if (days === 1) return 'Hier';
  return `Il y a ${days} j`;
}
