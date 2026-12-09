import { View } from 'react-native';
import { Cluster } from '@/components/layout/primitives';
import { StatusBadge } from '@/components/ui/Badge';
import { buildRdvListCardTypography } from '@/features/appointments/components/rdv-list-card-typography';
import { spacing, AppText, useStyles, type Theme } from '@/theme';

interface Props {
  label: string;
  status: string;
}

export function RdvListCardCreneauRow({ label, status }: Props) {
  const styles = useStyles(buildStyles);

  return (
    <Cluster
      gap={spacing[2]}
      align="start"
      style={styles.row}
      actions={
        <View style={styles.statusWrap}>
          <StatusBadge status={status} size="sm" />
        </View>
      }
    >
      {label ? (
        <AppText style={styles.label}>{label}</AppText>
      ) : null}
    </Cluster>
  );
}

function buildStyles(t: Theme) {
  const type = buildRdvListCardTypography(t);

  return {
    row: {
      minWidth: 0,
      width: '100%' as const,
    },
    label: {
      ...type.slot,
      flex: 1,
      minWidth: 0,
    },
    statusWrap: {
      flexShrink: 0,
    },
  };
}
