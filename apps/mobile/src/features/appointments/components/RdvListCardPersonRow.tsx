import { useAppColors } from '@/theme/use-app-colors';
import { useEffect } from 'react';
import { StyleSheet, View } from 'react-native';
import Animated, {
  Easing,
  useAnimatedStyle,
  useSharedValue,
  withDelay,
  withRepeat,
  withSequence,
  withTiming,
} from 'react-native-reanimated';
import { Cluster, Row } from '@/components/layout/primitives';
import { ProfileAvatar } from '@/components/ui/ProfileAvatar';
import { CompactAssigneeRating } from '@/features/appointments/detail/components/CompactAssigneeRating';
import {
  formatReviewsCount,
  type AssigneeReviewSummary,
} from '@/features/appointments/detail/utils/assignee-review-display';
import type { RdvMaquetteCounterparty } from '@/utils/rdv-maquette-card-display';
import { radius, spacing, AppText, useStyles, font, type Theme } from '@/theme';
import { lh } from '@/theme/typography';

/** Ligne intervenant — compact (legacy) ou pied de carte (avatar + nom). */
const AVATAR_BY_SIZE = { compact: 28, footer: 36 } as const;
/** Avatar du pied de carte : sert aussi à centrer le chevron de la carte. */
export const RDV_LIST_CARD_FOOTER_AVATAR = AVATAR_BY_SIZE.footer;

/** Pied de carte : « Infirmier(e) · Nouveau sur Cary » ou « Infirmier(e) · 4,8 · 12 avis ». */
export function rdvListCardPersonSubline(
  subtitle: string | undefined,
  showRating: boolean | undefined,
  summary: AssigneeReviewSummary | null | undefined,
): string {
  const parts = [subtitle?.trim() ?? ''];
  if (showRating) {
    parts.push(
      summary && summary.reviewsCount > 0
        ? `${summary.averageRating.toFixed(1).replace('.', ',')} · ${formatReviewsCount(summary.reviewsCount)}`
        : 'Nouveau sur Cary',
    );
  }
  return parts.filter(Boolean).join(' · ');
}
const ASSIGNMENT_LABEL = 'Assignation en cours';
const DOT_SIZE = 5;
const DOT_STAGGER_MS = 180;
const DOT_CYCLE_MS = 480;

interface Props {
  person: RdvMaquetteCounterparty;
  blurred?: boolean;
  seed?: string;
  /** `footer` = pied de carte liste RDV (plus visible). */
  size?: keyof typeof AVATAR_BY_SIZE;
}

function AssignmentPulseDots() {
  const c = useAppColors();
  const styles = useStyles(buildPendingDotsStyles);

  return (
    <View style={styles.dots} accessibilityElementsHidden importantForAccessibility="no-hide-descendants">
      <Row gap={spacing[1]} align="center">
        {[0, 1, 2].map((index) => (
          <AssignmentDot key={index} index={index} color={c.primary} />
        ))}
      </Row>
    </View>
  );
}

function AssignmentDot({ index, color }: { index: number; color: string }) {
  const scale = useSharedValue(0.72);
  const opacity = useSharedValue(0.35);

  useEffect(() => {
    scale.value = withDelay(
      index * DOT_STAGGER_MS,
      withRepeat(
        withSequence(
          withTiming(1, { duration: DOT_CYCLE_MS, easing: Easing.out(Easing.quad) }),
          withTiming(0.72, { duration: DOT_CYCLE_MS, easing: Easing.in(Easing.quad) }),
        ),
        -1,
        false,
      ),
    );
    opacity.value = withDelay(
      index * DOT_STAGGER_MS,
      withRepeat(
        withSequence(
          withTiming(1, { duration: DOT_CYCLE_MS, easing: Easing.out(Easing.quad) }),
          withTiming(0.35, { duration: DOT_CYCLE_MS, easing: Easing.in(Easing.quad) }),
        ),
        -1,
        false,
      ),
    );
  }, [index, opacity, scale]);

  const animStyle = useAnimatedStyle(() => ({
    transform: [{ scale: scale.value }],
    opacity: opacity.value,
  }));

  return (
    <Animated.View
      style={[
        {
          width: DOT_SIZE,
          height: DOT_SIZE,
          borderRadius: DOT_SIZE / 2,
          backgroundColor: color,
        },
        animStyle,
      ]}
    />
  );
}

function AssignmentPendingRow({ size }: { size: keyof typeof AVATAR_BY_SIZE }) {
  const styles = useStyles(
    size === 'footer' ? buildPendingStylesFooter : buildPendingStylesCompact,
  );
  const labelOpacity = useSharedValue(0.72);

  useEffect(() => {
    labelOpacity.value = withRepeat(
      withSequence(
        withTiming(1, { duration: 900, easing: Easing.inOut(Easing.sin) }),
        withTiming(0.72, { duration: 900, easing: Easing.inOut(Easing.sin) }),
      ),
      -1,
      true,
    );
  }, [labelOpacity]);

  const labelAnimStyle = useAnimatedStyle(() => ({
    opacity: labelOpacity.value,
  }));

  return (
    <View accessibilityRole="text" accessibilityLabel={ASSIGNMENT_LABEL}>
      <Row gap={spacing[2]} align="center" style={styles.pendingRow}>
        <AssignmentPulseDots />
        <Animated.Text style={[styles.pendingLabel, labelAnimStyle]}>
          {ASSIGNMENT_LABEL}
        </Animated.Text>
      </Row>
    </View>
  );
}

export function RdvListCardPersonRow({
  person,
  blurred = false,
  seed,
  size = 'compact',
}: Props) {
  const styles = useStyles(
    size === 'footer' ? buildPersonStylesFooter : buildPersonStylesCompact,
  );

  if (person.assignmentPending) {
    return <AssignmentPendingRow size={size} />;
  }

  const name = person.name?.trim();
  if (!name) return null;
  const roleLabel = person.subtitle?.trim();
  const subline =
    size === 'footer' ? rdvListCardPersonSubline(roleLabel, person.showRating, person.reviewSummary) : '';

  return (
    <Cluster
      gap={spacing[size === 'footer' ? 2.5 : 2]}
      leading={
        <ProfileAvatar
          profileImageUrl={person.profileImageUrl}
          seed={seed ?? name}
          gender={person.gender}
          size={AVATAR_BY_SIZE[size]}
          blurred={blurred}
          style={styles.avatar}
        />
      }
    >
      {size === 'footer' ? (
        <View style={styles.metaCol}>
          <AppText style={styles.name} numberOfLines={1}>
            {name}
          </AppText>
          {subline ? (
            <AppText style={styles.subline} numberOfLines={1}>
              {subline}
            </AppText>
          ) : null}
        </View>
      ) : (
      <View style={styles.metaCol}>
        <AppText style={styles.nameLine}>
          <AppText style={styles.name}>{name}</AppText>
          {roleLabel ? (
            <>
              <AppText style={styles.name}>, </AppText>
              <AppText style={styles.roleInline}>{roleLabel}</AppText>
            </>
          ) : null}
        </AppText>
        {person.showRating ? (
          <CompactAssigneeRating summary={person.reviewSummary} showNewWhenEmpty />
        ) : null}
      </View>
      )}
    </Cluster>
  );
}

function buildPendingDotsStyles() {
  return {
    dots: {
      flexShrink: 0,
    },
  };
}

function buildPendingStylesCompact(t: Theme) {
  return buildPendingStyles(t, 'compact');
}

function buildPendingStylesFooter(t: Theme) {
  return buildPendingStyles(t, 'footer');
}

function buildPendingStyles({ colors: c, fontSize }: Theme, size: keyof typeof AVATAR_BY_SIZE) {
  const isFooter = size === 'footer';
  return {
    pendingRow: {
      alignSelf: 'flex-start' as const,
      maxWidth: '100%' as const,
      paddingVertical: spacing[isFooter ? 1.5 : 1],
      paddingHorizontal: spacing[2.5],
      borderRadius: radius.full,
      backgroundColor: c.primaryLight,
      borderWidth: StyleSheet.hairlineWidth,
      borderColor: c.primaryMid,
    },
    pendingLabel: {
      flexShrink: 1,
      minWidth: 0,
      ...font.semiBold,
      fontSize: isFooter ? fontSize.sm : fontSize.xs,
      lineHeight: lh(isFooter ? fontSize.sm : fontSize.xs),
      color: c.primaryDark,
      letterSpacing: -0.05,
    },
  };
}

function buildPersonStylesCompact(t: Theme) {
  return buildPersonStyles(t, 'compact');
}

function buildPersonStylesFooter(t: Theme) {
  return buildPersonStyles(t, 'footer');
}

function buildPersonStyles({ colors: c, fontSize }: Theme, size: keyof typeof AVATAR_BY_SIZE) {
  const isFooter = size === 'footer';
  return {
    avatar: {
      borderWidth: StyleSheet.hairlineWidth,
      borderColor: c.borderLight,
    },
    metaCol: {
      gap: isFooter ? 0 : spacing[0.5],
      minWidth: 0,
    },
    nameLine: {
      minWidth: 0,
    },
    name: {
      ...font.semiBold,
      fontSize: fontSize.sm,
      lineHeight: isFooter ? lh(fontSize.sm, 1.35) : lh(fontSize.sm),
      color: c.textPrimary,
      letterSpacing: -0.1,
    },
    subline: {
      ...font.regular,
      fontSize: fontSize.xs,
      lineHeight: lh(fontSize.xs, 1.35),
      color: c.textTertiary,
    },
    roleInline: {
      ...font.medium,
      fontSize: isFooter ? fontSize.sm : fontSize.xs,
      lineHeight: lh(isFooter ? fontSize.sm : fontSize.xs),
      color: c.textTertiary,
    },
  };
}
