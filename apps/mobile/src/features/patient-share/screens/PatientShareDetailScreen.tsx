import type { ReactNode } from 'react';
import { View } from 'react-native';
import { useQuery } from '@tanstack/react-query';
import { useRefetchOnScreenRefocus } from '@/lib/hooks/use-refetch-on-screen-refocus';
import { Link2Off } from 'lucide-react-native';
import { PATIENT_SHARE_STATE_LABELS, type PatientShareContent } from '@oneandlab/shared-constants';
import { Badge } from '@/components/ui/Badge';
import { EmptyState } from '@/components/ui/EmptyState';
import { ErrorState } from '@/components/ui/ErrorState';
import { SkeletonList } from '@/components/ui/skeletons';
import { ProfileSubScreenLayout } from '@/features/profile/screens/ProfileSubScreenLayout';
import { AppText, spacing, useStyles, type Theme } from '@/theme';
import { fetchPatientShare, patientShareQueryKey, shareClosedReason } from '../api/patient-share.service';
import { PatientShareJournalCard } from '../components/PatientShareJournalCard';
import { OpinionRequestCard } from '../components/OpinionRequestCard';
import { PatientShareRecordCard } from '../components/PatientShareRecordCard';
import { SHARE_CLOSED_COPY, SHARE_STATE_BADGE, shareDateLine, shareKindLabel, shareRecipientName } from '../utils/share-labels';

type Props = {
  shareId: string;
  /** Blocs propres au type (demande d'avis, journal) sous le contenu. */
  renderExtra?: (content: PatientShareContent) => ReactNode;
};

/** Contenu d'un partage : vue destinataire (fiche, demande d'avis) ou vue du partageur (avec l'état du lien). */
export function PatientShareDetailScreen({ shareId, renderExtra }: Props) {
  const styles = useStyles(buildStyles);
  const query = useQuery({
    queryKey: patientShareQueryKey(shareId),
    queryFn: () => fetchPatientShare(shareId),
    enabled: shareId !== '',
    retry: false,
    // État du lien, réponse : toujours relus à l'ouverture et au retour sur l'écran.
    staleTime: 0,
  });
  useRefetchOnScreenRefocus(query.refetch);
  const closed = query.isError ? shareClosedReason(query.error) : null;
  const content = query.data;

  return (
    <ProfileSubScreenLayout hideSave>
      {query.isLoading ? (
        <SkeletonList count={2} itemHeight={120} />
      ) : closed ? (
        <EmptyState Icon={Link2Off} title={SHARE_CLOSED_COPY[closed].title} description={SHARE_CLOSED_COPY[closed].description} />
      ) : query.isError || !content ? (
        <ErrorState title="Partage indisponible" error={query.error} onRetry={() => void query.refetch()} />
      ) : (
        <View style={styles.stack}>
          <View style={styles.header}>
            <View style={styles.headerText}>
              <AppText variant="headline">{shareKindLabel(content.kind)}</AppText>
              <AppText variant="secondary">
                {content.is_sharer
                  ? `Avec ${shareRecipientName(content.share)} · ${content.share.channel === 'in_app' ? 'dans Cary' : 'WhatsApp'}`
                  : `Partagé par ${content.sharer}`}
              </AppText>
              {content.is_sharer ? <AppText variant="caption">{shareDateLine(content.share)}</AppText> : null}
            </View>
            <Badge label={PATIENT_SHARE_STATE_LABELS[content.share.state]} variant={SHARE_STATE_BADGE[content.share.state]} />
          </View>
          {content.record ? <PatientShareRecordCard record={content.record} /> : null}
          {content.opinion ? (
            <OpinionRequestCard opinion={content.opinion} shareId={content.share.id} isSharer={content.is_sharer} />
          ) : null}
          {renderExtra?.(content)}
          {content.is_sharer ? <PatientShareJournalCard shareId={content.share.id} /> : null}
          {content.record ? (
            <AppText variant="caption" style={styles.footer}>
              Fiche en lecture seule, partagée par {content.sharer}.
            </AppText>
          ) : null}
        </View>
      )}
    </ProfileSubScreenLayout>
  );
}

function buildStyles(_t: Theme) {
  return {
    stack: { gap: spacing[4] },
    header: { flexDirection: 'row', alignItems: 'flex-start', gap: spacing[3] },
    headerText: { flex: 1, gap: spacing[1] },
    footer: { paddingHorizontal: spacing[1] },
  } as const;
}
