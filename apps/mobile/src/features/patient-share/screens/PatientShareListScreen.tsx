import { Fragment } from 'react';
import { View } from 'react-native';
import { useRouter } from 'expo-router';
import { useQuery } from '@tanstack/react-query';
import { ChevronRight, Share2 } from 'lucide-react-native';
import { PATIENT_SHARE_STATE_LABELS, type PatientShareSummary } from '@oneandlab/shared-constants';
import { Badge } from '@/components/ui/Badge';
import { EmptyState } from '@/components/ui/EmptyState';
import { ErrorState } from '@/components/ui/ErrorState';
import { ListRowShell } from '@/components/ui/ListRowShell';
import { buildSettingsStyles } from '@/components/ui/SettingsRow';
import { SkeletonList } from '@/components/ui/skeletons';
import { ProfileSubScreenLayout } from '@/features/profile/screens/ProfileSubScreenLayout';
import { AppText, ICON_STROKE_WIDTH, iconSize, spacing, useStyles, type Theme } from '@/theme';
import { useAppColors } from '@/theme/use-app-colors';
import { fetchPatientShares, patientSharesQueryKey } from '../api/patient-share.service';
import { SHARE_STATE_BADGE, shareDateLine, shareKindLabel, shareRecipientLine } from '../utils/share-labels';

/** Partages envoyés : état et ouverture ; la révocation se fait depuis le détail du partage. */
export function PatientShareListScreen() {
  const settings = useStyles(buildSettingsStyles);
  const styles = useStyles(buildStyles);
  const router = useRouter();
  const c = useAppColors();
  const query = useQuery({ queryKey: patientSharesQueryKey, queryFn: fetchPatientShares });

  const rows = query.data ?? [];

  return (
    <ProfileSubScreenLayout hideSave>
      {query.isLoading ? (
        <SkeletonList count={3} itemHeight={84} />
      ) : query.isError && !query.data ? (
        <ErrorState title="Partages indisponibles" error={query.error} onRetry={() => void query.refetch()} />
      ) : rows.length === 0 ? (
        <EmptyState
          Icon={Share2}
          title="Aucun partage"
          description="Partagez une fiche ou demandez un avis depuis une fiche patient ou le détail d’un rendez-vous."
        />
      ) : (
        <View style={settings.section}>
          <View style={settings.sectionCard}>
            {rows.map((share, index) => {
              return (
                <Fragment key={share.id}>
                  {index > 0 ? <View style={styles.divider} /> : null}
                  <ListRowShell
                    style={settings.row}
                    onBodyPress={() => router.push({ pathname: '/profile/partages/[id]', params: { id: share.id } })}
                    bodyAccessibilityLabel={`${shareKindLabel(share.kind)} avec ${shareRecipientLine(share)}, ${PATIENT_SHARE_STATE_LABELS[share.state]}`}
                    body={
                      <View style={styles.texts}>
                        {/* Ordre de lecture : qui reçoit, pour quel patient, quand. Le canal et le type tiennent sur la 2e ligne. */}
                        <AppText style={settings.label} numberOfLines={1}>
                          {shareRecipientLine(share)}
                        </AppText>
                        <AppText variant="secondary" numberOfLines={1}>
                          {share.patient?.first_name} {share.patient?.last_name} · {shareKindLabel(share.kind)}
                          {share.channel === 'whatsapp' ? ' · WhatsApp' : ''}
                        </AppText>
                        <AppText variant="caption" numberOfLines={2}>
                          {shareDateLine(share, { short: true })}
                        </AppText>
                        <View style={styles.badgeRow}>
                          <Badge label={PATIENT_SHARE_STATE_LABELS[share.state]} variant={SHARE_STATE_BADGE[share.state]} />
                        </View>
                      </View>
                    }
                    trailing={<ChevronRight size={iconSize.sm} color={c.textTertiary} strokeWidth={ICON_STROKE_WIDTH} />}
                  />
                </Fragment>
              );
            })}
          </View>
          <AppText variant="caption" style={styles.footer}>
            Un partage reste actif jusqu’à sa révocation ; un lien WhatsApp est personnel et valable 7 jours.
          </AppText>
        </View>
      )}
    </ProfileSubScreenLayout>
  );
}

function buildStyles(theme: Theme) {
  return {
    divider: { ...buildSettingsStyles(theme).divider, marginLeft: spacing[4] },
    footer: { paddingHorizontal: spacing[1] },
    texts: { ...buildSettingsStyles(theme).texts, gap: spacing[1] },
    badgeRow: { flexDirection: 'row', marginTop: spacing[1] },
  } as const;
}
