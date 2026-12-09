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
        snapToInterval={TILE + spacing[2] + GAP}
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

/** Cercle de la tuile ; l'icône 3D le remplit presque entièrement. */
const TILE = 96;
const GAP = spacing[4];
/** Marge horizontale de la liste des rendez-vous : le carrousel déborde jusqu'aux bords de l'écran. */
const EDGE = spacing[4];

function buildStyles({ colors: c }: Theme) {
  return {
    wrap: { gap: spacing[3] },
    title: { color: c.textPrimary },
    scroller: { marginHorizontal: -EDGE },
    row: { paddingHorizontal: EDGE, gap: GAP },
    item: { width: TILE + spacing[2], alignItems: 'center', gap: spacing[2] },
    pressed: { opacity: 0.7, transform: [{ scale: 0.97 }] },
    tile: {
      width: TILE,
      height: TILE,
      borderRadius: radius.full,
      backgroundColor: c.surfaceAlt,
      alignItems: 'center',
      justifyContent: 'center',
    },
    image: { width: TILE - spacing[2], height: TILE - spacing[2] },
    label: { color: c.textPrimary, textAlign: 'center', fontWeight: '600' },
  } as const;
}
