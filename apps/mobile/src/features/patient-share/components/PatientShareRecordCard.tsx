import { View } from 'react-native';
import { MapPin } from 'lucide-react-native';
import type { PatientShareRecord } from '@oneandlab/shared-constants';
import { Card } from '@/components/ui/Card';
import { AppText, spacing, useStyles, type Theme } from '@/theme';
import { useAppColors } from '@/theme/use-app-colors';
import { shareDate } from '../utils/share-labels';

/** Fiche minimale en lecture seule : identité, âge, adresse, soins en cours. */
export function PatientShareRecordCard({ record }: { record: PatientShareRecord }) {
  const styles = useStyles(buildStyles);
  const c = useAppColors();
  const details = [record.age !== null ? `${record.age} ans` : '', record.gender ?? ''].filter(Boolean).join(' · ');

  return (
    <View style={styles.stack}>
      <Card>
        <AppText variant="caption">Patient</AppText>
        <AppText variant="headline" style={styles.name}>
          {`${record.first_name} ${record.last_name}`.trim() || 'Patient'}
        </AppText>
        {details ? <AppText variant="secondary">{details}</AppText> : null}
        {record.address ? (
          <View style={styles.addressRow}>
            <MapPin size={16} color={c.textSecondary} />
            <AppText style={styles.address}>{record.address}</AppText>
          </View>
        ) : null}
      </Card>
      <Card>
        <AppText variant="caption">Soins en cours</AppText>
        {record.current_care.length === 0 ? (
          <AppText variant="secondary" style={styles.name}>
            Aucun soin à venir.
          </AppText>
        ) : (
          record.current_care.map((care) => (
            <View key={care.label} style={styles.careRow}>
              <AppText style={styles.careLabel}>{care.label}</AppText>
              <AppText variant="caption">
                {[care.next_at ? `prochain le ${shareDate(care.next_at)}` : '', care.count > 1 ? `${care.count} passages` : '']
                  .filter(Boolean)
                  .join(' · ')}
              </AppText>
            </View>
          ))
        )}
      </Card>
    </View>
  );
}

function buildStyles(_t: Theme) {
  return {
    stack: { gap: spacing[3] },
    name: { marginTop: spacing[1] },
    addressRow: { flexDirection: 'row', gap: spacing[2], marginTop: spacing[3], alignItems: 'flex-start' },
    address: { flex: 1 },
    careRow: { marginTop: spacing[2] },
    careLabel: { marginBottom: spacing[0.5] },
  } as const;
}
