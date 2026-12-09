import { View } from 'react-native';
import { useQuery } from '@tanstack/react-query';
import { PATIENT_SHARE_EVENT_LABELS } from '@oneandlab/shared-constants';
import { Card } from '@/components/ui/Card';
import { AppText, spacing, useStyles, type Theme } from '@/theme';
import { fetchPatientShareJournal, patientShareJournalQueryKey } from '../api/patient-share.service';
import { shareDate } from '../utils/share-labels';

/** Historique du partage (partageur et destinataire) : création, ajout à la liste, consultations, refus, révocation. */
export function PatientShareJournalCard({ shareId }: { shareId: string }) {
  const styles = useStyles(buildStyles);
  const query = useQuery({ queryKey: patientShareJournalQueryKey(shareId), queryFn: () => fetchPatientShareJournal(shareId), staleTime: 0 });

  return (
    <Card>
      <AppText variant="caption">Historique du partage</AppText>
      {query.isLoading ? (
        <AppText variant="secondary" style={styles.row}>
          Chargement…
        </AppText>
      ) : query.isError || !query.data ? (
        <AppText variant="secondary" style={styles.row}>
          Journal indisponible.
        </AppText>
      ) : (
        query.data.events.map((event, index) => (
          <View key={`${event.event}-${index}`} style={styles.row}>
            <AppText>{PATIENT_SHARE_EVENT_LABELS[event.event] ?? event.event}</AppText>
            <AppText variant="caption">
              {shareDate(event.created_at)}
              {event.actor ? ` · ${event.actor}` : ''}
            </AppText>
          </View>
        ))
      )}
      <AppText variant="caption" style={styles.row}>
        Ce journal ne peut être ni modifié ni effacé.
      </AppText>
    </Card>
  );
}

function buildStyles(_t: Theme) {
  return {
    row: { marginTop: spacing[2] },
  } as const;
}
