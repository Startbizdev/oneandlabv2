import { View } from 'react-native';
import { useRouter } from 'expo-router';
import { ChevronRight, Stethoscope } from 'lucide-react-native';
import { OPINION_HISTORY_STATUS_LABELS, type OpinionHistoryItem } from '@oneandlab/shared-constants';
import { Badge } from '@/components/ui/Badge';
import { SettingsRow } from '@/components/ui/SettingsRow';
import { SettingsSection } from '@/components/ui/SettingsSection';
import { iconSize, ICON_STROKE_WIDTH, spacing, useStyles, type Theme } from '@/theme';
import { useAppColors } from '@/theme/use-app-colors';
import { OPINION_BADGE, opinionPatientName, personShortName, shareDay } from '../utils/share-labels';
import { patientShareHref } from '../utils/share-navigation';

type Props = { opinions: OpinionHistoryItem[] };

/**
 * Demandes d'avis reçues, en tête de l'onglet Patients (comme sur le site) : le médecin les retrouve
 * avant même de les avoir ouvertes. Un toucher ouvre la demande.
 */
export function ReceivedOpinionsSection({ opinions }: Props) {
  const styles = useStyles(buildStyles);
  const c = useAppColors();
  const router = useRouter();
  if (!opinions.length) return null;

  return (
    <SettingsSection title="Demandes d’avis reçues">
      {opinions.map((o) => (
        <SettingsRow
          key={o.share_id}
          icon={Stethoscope}
          label={opinionPatientName(o)}
          description={`${o.reason_label || 'Demande d’avis'} · de ${personShortName(o.counterpart)} · ${shareDay(o.requested_at)}`}
          onPress={() => router.push(patientShareHref(o.share_id))}
          accessibilityHint={OPINION_HISTORY_STATUS_LABELS[o.status]}
          trailing={
            <View style={styles.trailing}>
              <Badge label={OPINION_HISTORY_STATUS_LABELS[o.status]} variant={OPINION_BADGE[o.status]} />
              <ChevronRight size={iconSize.sm} color={c.textTertiary} strokeWidth={ICON_STROKE_WIDTH} />
            </View>
          }
        />
      ))}
    </SettingsSection>
  );
}

function buildStyles(_: Theme) {
  return {
    trailing: { flexDirection: 'row', alignItems: 'center', gap: spacing[2] },
  } as const;
}
