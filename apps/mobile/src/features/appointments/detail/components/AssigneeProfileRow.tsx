import { useAppColors } from '@/theme/use-app-colors';
import { Image, Pressable, StyleSheet, View } from 'react-native';
import { ChevronRight, Mail, MessageCircle, Phone } from 'lucide-react-native';
import { Cluster, Row } from '@/components/layout/primitives';
import { ProfileAvatar } from '@/components/ui/ProfileAvatar';
import { Button } from '@/components/ui/Button';
import { CompactAssigneeRating } from '@/features/appointments/detail/components/CompactAssigneeRating';
import type { AssigneeReviewSummary } from '@/features/appointments/detail/utils/assignee-review-display';
import { buildEmailContactAction, buildPhoneContactActions } from '@/utils/contact-actions';
import { radius, spacing, iconSize, AppText, useStyles, font, type Theme } from '@/theme';

interface Props {
  /** Titre du poste (ex. Infirmier(e), Laboratoire). */
  title: string;
  name: string;
  profileImageUrl?: string | null;
  avatarSeed?: string;
  gender?: string | null;
  phone?: string;
  email?: string;
  subtitle?: string;
  reviewSummary?: AssigneeReviewSummary | null;
  onViewProfile?: () => void;
  brandLogo?: 'cary';
  showDivider?: boolean;
}

const CONTACT_ICONS = {
  phone: Phone,
  message: MessageCircle,
  mail: Mail,
} as const;

const AVATAR_SIZE = 40;

/** Carte profil compacte : identité → poste → lien profil → avis → contacts. */
export function AssigneeProfileRow({
  title,
  name,
  profileImageUrl,
  avatarSeed,
  gender,
  phone,
  email,
  subtitle,
  reviewSummary,
  onViewProfile,
  brandLogo,
  showDivider = true,
}: Props) {
  const c = useAppColors();
  const styles = useStyles(buildStyles);

  const emailAction = buildEmailContactAction(email);
  const contactActions = emailAction ? [...buildPhoneContactActions(phone), emailAction] : buildPhoneContactActions(phone);

  const avatar =
    brandLogo === 'cary' ? (
      <Image
        source={require('../../../../../assets/logo-cary.png')}
        style={styles.logo}
        accessibilityLabel="Cary"
      />
    ) : (
      <ProfileAvatar
        profileImageUrl={profileImageUrl}
        seed={avatarSeed || name}
        gender={gender}
        size={AVATAR_SIZE}
        style={styles.avatar}
      />
    );

  const identity = (
    <Cluster
      gap={spacing[3]}
      align="start"
      leading={<View style={styles.avatarWrap}>{avatar}</View>}
      actions={
        onViewProfile ? (
          <ChevronRight size={iconSize.md} color={c.textTertiary} strokeWidth={2} />
        ) : undefined
      }
    >
      <View style={styles.meta}>
        <AppText style={styles.name} numberOfLines={2}>
          {name}
        </AppText>
        <AppText style={styles.role} numberOfLines={1}>
          {title}
        </AppText>

        <CompactAssigneeRating summary={reviewSummary} />

        {subtitle ? (
          <AppText style={styles.subtitle} numberOfLines={2}>
            {subtitle}
          </AppText>
        ) : null}
      </View>
    </Cluster>
  );

  return (
    <View style={styles.block}>
      {/* Profil : on touche l'identité (chevron) ; les boutons restent sur une ligne pour les contacts. */}
      {onViewProfile ? (
        <Pressable
          onPress={onViewProfile}
          accessibilityRole="button"
          accessibilityLabel={`Voir le profil de ${name}`}
          style={({ pressed }) => pressed && styles.pressed}
        >
          {identity}
        </Pressable>
      ) : (
        identity
      )}

      {contactActions.length > 0 ? (
        <Row gap={spacing[1.5]} style={styles.actionsRow}>
          {contactActions.map((action) => {
            const Icon = CONTACT_ICONS[action.icon];
            return (
              <Button
                key={action.key}
                title={action.label}
                variant="muted"
                size="sm"
                leftIcon={<Icon size={iconSize.xs} color={c.textSecondary} strokeWidth={2.25} />}
                onPress={action.onPress}
                style={styles.actionButton}
              />
            );
          })}
        </Row>
      ) : null}

      {showDivider ? <View style={styles.divider} /> : null}
    </View>
  );
}

function buildStyles({ colors: c, fontSize }: Theme) {
  return {
  block: {
    paddingVertical: spacing[2.5],
    gap: spacing[2],
  },
  avatarWrap: {
    flexShrink: 0,
    paddingTop: 1,
  },
  meta: {
    gap: 2,
  },
  name: {
    ...font.bold,
    fontSize: fontSize.base,
    color: c.textPrimary,
    lineHeight: fontSize.base * 1.2,
  },
  role: {
    ...font.medium,
    fontSize: fontSize.sm,
    color: c.textSecondary,
    lineHeight: fontSize.sm * 1.25,
  },
  subtitle: {
    marginTop: spacing[0.5],
    ...font.regular,
    fontSize: fontSize.xs,
    color: c.textTertiary,
    lineHeight: fontSize.xs * 1.45,
  },
  actionsRow: {
    width: '100%' as const,
  },
  pressed: { opacity: 0.6 },
  actionButton: {
    flex: 1,
    minWidth: 0,
    // Hauteur tactile standard (44) : mêmes boutons que les contacts du patient.
    paddingHorizontal: spacing[1],
    // Trois boutons sur une ligne même sur un petit écran (320 pt) : icône collée au libellé.
    gap: spacing[1],
  },
  avatar: {
    borderWidth: StyleSheet.hairlineWidth,
    borderColor: c.borderLight,
    borderRadius: radius.full,
  },
  logo: {
    width: AVATAR_SIZE,
    height: AVATAR_SIZE,
    borderRadius: radius.full,
    borderWidth: StyleSheet.hairlineWidth,
    borderColor: c.borderLight,
    backgroundColor: c.surface,
    resizeMode: 'contain' as const,
  },
  divider: {
    height: StyleSheet.hairlineWidth,
    backgroundColor: c.borderLight,
    marginTop: spacing[1],
  },
};
}
