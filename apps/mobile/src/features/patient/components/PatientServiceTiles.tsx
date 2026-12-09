import { useState } from 'react';
import { Image, Pressable, ScrollView, useWindowDimensions, View, type ImageSourcePropType } from 'react-native';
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
    image: require('../../../assets/home-tiles/infirmier.png'),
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
  const window = useWindowDimensions();
  // Largeur réelle du carrousel (de bord à bord), mesurée ; la fenêtre en attendant.
  const [width, setWidth] = useState<number | null>(null);
  const item = carouselItemWidth(width ?? window.width, TILES.length);

  return (
    <View style={styles.wrap} onLayout={(e) => setWidth(e.nativeEvent.layout.width + 2 * EDGE)}>
      <AppText variant="headline" accessibilityRole="header" style={styles.title}>
        Nos services
      </AppText>
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        style={styles.scroller}
        contentContainerStyle={styles.row}
        decelerationRate="fast"
        snapToInterval={item + GAP}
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
            style={({ pressed }) => [styles.item, { width: item }, pressed && styles.pressed]}
          >
            <View style={styles.tile}>
              <Image source={tile.image} style={styles.image} resizeMode="contain" />
            </View>
            <AppText variant="caption" numberOfLines={1} style={[styles.label, { width: item + GAP + spacing[3] }]}>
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
/** Largeur visée d'une tuile : cercles serrés, comme dans les applis de services. */
const TARGET_ITEM = 84;
const GAP = spacing[1];
/** Marge horizontale de la liste des rendez-vous : le carrousel déborde jusqu'aux bords de l'écran. */
const EDGE = spacing[4];
/** Retrait du premier cercle : aligné sur le titre « Nos services ». */
const START = EDGE - (TARGET_ITEM - TILE) / 2;

/**
 * Largeur d'une tuile pour que, sur tout écran, la dernière tuile visible soit coupée en son milieu
 * (on comprend qu'il faut faire glisser), en restant proche de la largeur visée.
 */
export function carouselItemWidth(width: number, count: number): number {
  const ideal = Math.round((width - START) / (TARGET_ITEM + GAP) - 0.5);
  // Écran large où tout tient (tablette) : rien à faire glisser, largeur visée.
  if (ideal >= count) return TARGET_ITEM;
  const whole = Math.max(1, ideal);
  return (width - START - whole * GAP) / (whole + 0.5);
}

function buildStyles({ colors: c }: Theme) {
  return {
    wrap: { gap: spacing[3] },
    title: { color: c.textPrimary },
    scroller: { marginHorizontal: -EDGE },
    row: { paddingLeft: START, paddingRight: START, gap: GAP },
    item: { alignItems: 'center', gap: spacing[1.5] },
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
