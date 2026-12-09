import { Image, Pressable, ScrollView, View, type ImageSourcePropType } from 'react-native';
import { useRouter, type Href } from 'expo-router';
import * as Haptics from 'expo-haptics';
import { bookingNewHref, pharmacyOrderNewHref } from '@/navigation/role-hrefs';
import { AppText, radius, spacing, useStyles, type Theme } from '@/theme';

type Tile = { key: string; label: string; image: ImageSourcePropType; href: Href; hint: string };

/** Icônes 3D rendues avec Blender : `scripts/blender/patient-home-tiles.py`. */
const TILES: Tile[] = [
  {
    key: 'prise-de-sang',
    label: 'Prise de sang',
    image: require('../../../assets/home-tiles/prise-de-sang.png'),
    href: bookingNewHref('/(patient)', { care_type: 'blood_test' }),
    hint: 'Réserver une prise de sang à domicile',
  },
  {
    key: 'soins',
    label: 'Infirmier',
    image: require('../../../assets/home-tiles/soins-domicile.png'),
    href: bookingNewHref('/(patient)', { care_type: 'nursing' }),
    hint: 'Réserver un soin infirmier à domicile',
  },
  {
    key: 'pharmacie',
    label: 'Pharmacie',
    image: require('../../../assets/home-tiles/pharmacie.png'),
    href: pharmacyOrderNewHref('/(patient)'),
    hint: 'Envoyer une ordonnance à une pharmacie',
  },
  {
    key: 'resultats',
    label: 'Résultats',
    image: require('../../../assets/home-tiles/resultats.png'),
    href: '/(patient)/(tabs)/results',
    hint: 'Voir mes résultats d’analyses',
  },
  {
    key: 'carnet',
    label: 'Carnet',
    image: require('../../../assets/home-tiles/carnet.png'),
    href: '/(patient)/health-record',
    hint: 'Ouvrir mon carnet de santé',
  },
  {
    key: 'proches',
    label: 'Proches',
    image: require('../../../assets/home-tiles/proches.png'),
    href: '/(patient)/relatives',
    hint: 'Gérer les proches pour qui je réserve',
  },
  {
    key: 'documents',
    label: 'Documents',
    image: require('../../../assets/home-tiles/documents.png'),
    href: '/profile/documents',
    hint: 'Ordonnances, carte Vitale, mutuelle',
  },
  {
    key: 'assistant',
    label: 'Assistant',
    image: require('../../../assets/home-tiles/assistant.png'),
    href: '/(patient)/(tabs)/ai',
    hint: 'Poser une question à l’assistant Cary',
  },
];

/**
 * Services de Cary en tuiles, sur l'accueil du patient : il voit d'emblée qu'il peut réserver des soins et
 * commander en pharmacie. Défilement horizontal, de bord à bord.
 */
export function PatientServiceTiles() {
  const styles = useStyles(buildStyles);
  const router = useRouter();

  return (
    <View style={styles.wrap}>
      <AppText variant="headline" accessibilityRole="header" style={styles.title}>
        Nos services
      </AppText>
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        style={styles.scroller}
        contentContainerStyle={styles.row}
        decelerationRate="fast"
        snapToInterval={ITEM + GAP}
        snapToAlignment="start"
      >
        {TILES.map((tile) => (
          <Pressable
            key={tile.key}
            accessibilityRole="button"
            accessibilityLabel={tile.label}
            accessibilityHint={tile.hint}
            onPress={() => {
              void Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Light);
              router.push(tile.href);
            }}
            style={({ pressed }) => [styles.item, pressed && styles.pressed]}
          >
            <View style={styles.tile}>
              <Image source={tile.image} style={styles.image} resizeMode="contain" />
            </View>
            <AppText variant="caption" numberOfLines={1} style={styles.label}>
              {tile.label}
            </AppText>
          </Pressable>
        ))}
      </ScrollView>
    </View>
  );
}

/** Cercle de la tuile ; l'icône 3D y est centrée avec une marge régulière. */
const TILE = 68;
const ITEM = 92;
const GAP = spacing[1];
/** Marge horizontale de la liste des rendez-vous : le carrousel déborde jusqu'aux bords de l'écran. */
const EDGE = spacing[4];

function buildStyles({ colors: c }: Theme) {
  return {
    wrap: { gap: spacing[3] },
    title: { color: c.textPrimary },
    scroller: { marginHorizontal: -EDGE },
    row: { paddingHorizontal: EDGE - spacing[2], gap: GAP },
    item: { width: ITEM, alignItems: 'center', gap: spacing[1.5] },
    pressed: { opacity: 0.7, transform: [{ scale: 0.97 }] },
    tile: {
      width: TILE,
      height: TILE,
      borderRadius: radius.full,
      backgroundColor: c.surfaceAlt,
      alignItems: 'center',
      justifyContent: 'center',
    },
    // Même marge intérieure pour toutes les icônes : elles restent dans le cercle.
    image: { width: TILE - spacing[5], height: TILE - spacing[5] },
    label: { color: c.textPrimary, textAlign: 'center', fontWeight: '600' },
  } as const;
}
