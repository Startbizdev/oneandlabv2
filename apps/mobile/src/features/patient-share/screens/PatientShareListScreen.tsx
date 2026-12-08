import { Fragment, useState } from 'react';
import { View } from 'react-native';
import { useRouter } from 'expo-router';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Share2 } from 'lucide-react-native';
import { PATIENT_SHARE_STATE_LABELS, type PatientShareSummary } from '@oneandlab/shared-constants';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { ConfirmSheet } from '@/components/ui/ConfirmSheet';
import { EmptyState } from '@/components/ui/EmptyState';
import { ErrorState } from '@/components/ui/ErrorState';
import { ListRowShell } from '@/components/ui/ListRowShell';
import { buildSettingsStyles } from '@/components/ui/SettingsRow';
import { SkeletonList } from '@/components/ui/skeletons';
import { ProfileSubScreenLayout } from '@/features/profile/screens/ProfileSubScreenLayout';
import { handleApiError } from '@/lib/errors/handle-api-error';
import { useToast } from '@/providers/ToastProvider';
import { AppText, spacing, useStyles, type Theme } from '@/theme';
import { fetchPatientShares, patientSharesQueryKey, revokePatientShare } from '../api/patient-share.service';
import { SHARE_STATE_BADGE, shareDateLine, shareKindLabel, shareRecipientName } from '../utils/share-labels';

/** Liens actifs : partages envoyés, état, révocation. */
export function PatientShareListScreen() {
  const settings = useStyles(buildSettingsStyles);
  const styles = useStyles(buildStyles);
  const router = useRouter();
  const queryClient = useQueryClient();
  const { show: toast } = useToast();
  const [toRevoke, setToRevoke] = useState<PatientShareSummary | null>(null);

  const query = useQuery({ queryKey: patientSharesQueryKey, queryFn: fetchPatientShares });
  const revoke = useMutation({
    mutationFn: (id: string) => revokePatientShare(id),
    onSuccess: () => {
      setToRevoke(null);
      toast('Partage révoqué', { type: 'success' });
    },
    onError: (err) => handleApiError(err, toast, 'patientShare.revoke', 'Révocation impossible. Réessayez.'),
    onSettled: () => queryClient.invalidateQueries({ queryKey: patientSharesQueryKey }),
  });

  const rows = query.data ?? [];

  return (
    <ProfileSubScreenLayout
      hideSave
      overlay={
        <ConfirmSheet
          visible={toRevoke !== null}
          title="Révoquer ce partage ?"
          message={toRevoke ? `${shareRecipientName(toRevoke)} ne pourra plus ouvrir le lien.` : undefined}
          confirmLabel="Révoquer"
          loading={revoke.isPending}
          onConfirm={() => toRevoke && revoke.mutate(toRevoke.id)}
          onClose={() => setToRevoke(null)}
        />
      }
    >
      {query.isLoading ? (
        <SkeletonList count={3} itemHeight={84} />
      ) : query.isError && !query.data ? (
        <ErrorState title="Partages indisponibles" error={query.error} onRetry={() => void query.refetch()} />
      ) : rows.length === 0 ? (
        <EmptyState
          Icon={Share2}
          title="Aucun partage"
          description="Partagez une fiche ou demandez un avis depuis le détail d’un rendez-vous."
        />
      ) : (
        <View style={settings.section}>
          <View style={settings.sectionCard}>
            {rows.map((share, index) => {
              const active = share.state === 'pending' || share.state === 'opened';
              return (
                <Fragment key={share.id}>
                  {index > 0 ? <View style={styles.divider} /> : null}
                  <ListRowShell
                    style={settings.row}
                    onBodyPress={() => router.push({ pathname: '/profile/partages/[id]', params: { id: share.id } })}
                    bodyAccessibilityLabel={`${shareKindLabel(share.kind)} avec ${shareRecipientName(share)}`}
                    body={
                      <View style={settings.texts}>
                        <AppText variant="caption">
                          {shareKindLabel(share.kind)} · {share.channel === 'in_app' ? 'dans Cary' : 'WhatsApp'}
                        </AppText>
                        <AppText style={settings.label}>{shareRecipientName(share)}</AppText>
                        <AppText variant="secondary">
                          Patient : {share.patient?.first_name} {share.patient?.last_name}
                        </AppText>
                        <AppText variant="caption">{shareDateLine(share)}</AppText>
                      </View>
                    }
                    trailing={
                      <View style={styles.trailing}>
                        <Badge label={PATIENT_SHARE_STATE_LABELS[share.state]} variant={SHARE_STATE_BADGE[share.state]} />
                        {active ? (
                          <Button title="Révoquer" size="mini" variant="dangerOutline" onPress={() => setToRevoke(share)} />
                        ) : null}
                      </View>
                    }
                  />
                </Fragment>
              );
            })}
          </View>
          <AppText variant="caption" style={styles.footer}>
            Un lien est personnel, valable 7 jours, et peut être révoqué à tout moment.
          </AppText>
        </View>
      )}
    </ProfileSubScreenLayout>
  );
}

function buildStyles(theme: Theme) {
  return {
    divider: { ...buildSettingsStyles(theme).divider, marginLeft: spacing[4] },
    trailing: { alignItems: 'flex-end', gap: spacing[2] },
    footer: { paddingHorizontal: spacing[1] },
  } as const;
}
