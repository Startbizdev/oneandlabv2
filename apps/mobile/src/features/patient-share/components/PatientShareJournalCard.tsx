import { View } from 'react-native';
import { useQuery } from '@tanstack/react-query';
import { PATIENT_SHARE_EVENT_LABELS } from '@oneandlab/shared-constants';
import { SettingsSection } from '@/components/ui/SettingsSection';
import { AppText, spacing, useStyles, type Theme } from '@/theme';
import { fetchPatientShareJournal, patientShareJournalQueryKey } from '../api/patient-share.service';
import { personShortName, shareDayTime } from '../utils/share-labels';

/** Demande d'avis : le journal parle de la demande, pas du « partage » technique qui la porte. */
const OPINION_EVENT_LABELS: Record<string, string> = {
  created: 'Demande envoyée',
  link_viewed: 'Lien affiché (sans connexion)',
  opened: 'Demande ouverte',
  opinion_answered: 'Avis donné',
  opinion_closed: 'Demande terminée',
  revoked: 'Accès retiré',
  declined: 'Demande refusée',
};

/**
 * Historique du partage (partageur et destinataire) : création, ajout à la liste, consultations, refus, révocation.
 * Même présentation que les autres sections de l'écran (titre au-dessus, lignes dans une carte).
 */
export function PatientShareJournalCard({ shareId, kind = 'record' }: { shareId: string; kind?: 'record' | 'opinion' }) {
  const styles = useStyles(buildStyles);
  const query = useQuery({ queryKey: patientShareJournalQueryKey(shareId), queryFn: () => fetchPatientShareJournal(shareId), staleTime: 0 });

  const rows = query.isLoading ? (
    <View key="loading" style={styles.row}>
      <AppText variant="secondary">Chargement…</AppText>
    </View>
  ) : query.isError || !query.data ? (
    <View key="error" style={styles.row}>
      <AppText variant="secondary">Journal indisponible.</AppText>
    </View>
  ) : (
    query.data.events.map((event, index) => (
      <View key={`${event.event}-${index}`} style={styles.row}>
        <AppText>
          {(kind === 'opinion' ? OPINION_EVENT_LABELS[event.event] : undefined) ?? PATIENT_SHARE_EVENT_LABELS[event.event] ?? event.event}
        </AppText>
        <AppText variant="caption">
          {shareDayTime(event.created_at)}
          {event.actor ? ` · ${personShortName(event.actor)}` : ''}
        </AppText>
      </View>
    ))
  );

  return (
    <View style={styles.wrap}>
      <SettingsSection title="Historique" iconless>
        {rows}
      </SettingsSection>
      <AppText variant="caption" style={styles.note}>
        Ce journal ne peut être ni modifié ni effacé.
      </AppText>
    </View>
  );
}

function buildStyles(_t: Theme) {
  return {
    wrap: { gap: spacing[2] },
    row: { paddingHorizontal: spacing[4], paddingVertical: spacing[3], gap: spacing[0.5] },
    note: { paddingHorizontal: spacing[1] },
  } as const;
}
