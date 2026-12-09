import { useEffect, useState } from 'react';
import { View } from 'react-native';
import { useRouter } from 'expo-router';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useRefetchOnScreenRefocus } from '@/lib/hooks/use-refetch-on-screen-refocus';
import { CircleCheck, CircleX, Link2Off, MessageCircle, UserRound } from 'lucide-react-native';
import { PATIENT_SHARE_STATE_LABELS, type PatientShareContent } from '@oneandlab/shared-constants';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { ConfirmSheet } from '@/components/ui/ConfirmSheet';
import { EmptyState } from '@/components/ui/EmptyState';
import { ErrorState } from '@/components/ui/ErrorState';
import { SettingsSection } from '@/components/ui/SettingsSection';
import type { SettingsRowProps } from '@/components/ui/SettingsRow';
import { SkeletonList } from '@/components/ui/skeletons';
import { ProfileSubScreenLayout } from '@/features/profile/screens/ProfileSubScreenLayout';
import { handleApiError } from '@/lib/errors/handle-api-error';
import { staffPatientHref } from '@/navigation/role-hrefs';
import { useToast } from '@/providers/ToastProvider';
import { useAuthStore } from '@/store/auth-store';
import { AppText, iconSize, ICON_STROKE_WIDTH, spacing, useStyles, type Theme } from '@/theme';
import { useAppColors } from '@/theme/use-app-colors';
import {
  closeOpinionRequest,
  declinePatientShare,
  fetchPatientShare,
  patientShareQueryKey,
  patientSharesQueryKey,
  revokePatientShare,
  shareClosedReason,
} from '../api/patient-share.service';
import { PatientShareJournalCard } from '../components/PatientShareJournalCard';
import { OpinionRequestCard } from '../components/OpinionRequestCard';
import { PatientShareRecordCard } from '../components/PatientShareRecordCard';
import { SHARE_CLOSED_COPY, SHARE_STATE_BADGE, shareDateLine, shareKindLabel, shareRecipientName } from '../utils/share-labels';
import { patientShareDiscussionHref, sharedPatientFileId } from '../utils/share-navigation';

type Props = { shareId: string };

/**
 * Contenu d'un partage : vue destinataire (fiche, demande d'avis) ou vue du partageur (avec l'état).
 * Fiche partagée active : le destinataire arrive directement sur la fiche du patient, dans « Mes patients ».
 */
export function PatientShareDetailScreen({ shareId }: Props) {
  const styles = useStyles(buildStyles);
  const c = useAppColors();
  const router = useRouter();
  const qc = useQueryClient();
  const { show: toast } = useToast();
  const role = useAuthStore((s) => s.user?.role);
  const [confirm, setConfirm] = useState<'decline' | 'close' | 'revoke' | null>(null);
  const query = useQuery({
    queryKey: patientShareQueryKey(shareId),
    queryFn: () => fetchPatientShare(shareId),
    enabled: shareId !== '',
    retry: false,
    // État, réponse : toujours relus à l'ouverture et au retour sur l'écran.
    staleTime: 0,
  });
  useRefetchOnScreenRefocus(query.refetch);
  const closed = query.isError ? shareClosedReason(query.error) : null;
  const content = query.data;
  const patientFileId = content ? sharedPatientFileId(content, role) : null;

  useEffect(() => {
    if (patientFileId && (role === 'pro' || role === 'nurse')) {
      router.replace(staffPatientHref(role === 'pro' ? '/(pro)' : '/(nurse)', patientFileId));
    }
  }, [patientFileId, role, router]);

  const onDone = (next: PatientShareContent | null, message: string) => {
    setConfirm(null);
    if (next) qc.setQueryData(patientShareQueryKey(shareId), next);
    void qc.invalidateQueries({ queryKey: patientSharesQueryKey });
    toast(message, { type: 'success' });
  };
  const decline = useMutation({
    mutationFn: () => declinePatientShare(shareId),
    onSuccess: () => {
      onDone(null, 'Partage refusé');
      void qc.invalidateQueries({ queryKey: ['patients'] });
      void query.refetch();
    },
    onError: (e) => handleApiError(e, toast, 'patientShare.decline', 'Refus impossible. Réessayez.'),
  });
  const revoke = useMutation({
    mutationFn: () => revokePatientShare(shareId),
    onSuccess: () => {
      onDone(null, 'Partage révoqué');
      void query.refetch();
    },
    onError: (e) => handleApiError(e, toast, 'patientShare.revoke', 'Révocation impossible. Réessayez.'),
  });
  const close = useMutation({
    mutationFn: () => closeOpinionRequest(shareId),
    onSuccess: (next) => onDone(next, 'Demande close'),
    onError: (e) => handleApiError(e, toast, 'patientShare.close', 'Clôture impossible. Réessayez.'),
  });

  const state = content?.share.state;
  const canRevoke = Boolean(content?.is_sharer) && (state === 'pending' || state === 'opened' || state === 'active');
  const recipient = content ? (content.share.recipient.label ?? shareRecipientName(content.share)) : '';
  const manageItems: SettingsRowProps[] = [];
  if (content?.opinion?.can_close) {
    manageItems.push({
      icon: CircleCheck,
      label: 'Clore la demande',
      description: 'La discussion passe en lecture seule.',
      inlineAction: true,
      onPress: () => setConfirm('close'),
    });
  }
  if (canRevoke) {
    manageItems.push({
      icon: Link2Off,
      label: 'Révoquer le partage',
      description: 'Le destinataire n’aura plus accès.',
      destructive: true,
      inlineAction: true,
      onPress: () => setConfirm('revoke'),
    });
  }
  if (content?.can_decline) {
    manageItems.push({ icon: CircleX, label: 'Refuser le partage', destructive: true, inlineAction: true, onPress: () => setConfirm('decline') });
  }
  const confirmCopy = {
    close: { title: 'Clore la demande d’avis ?', message: 'La discussion passe en lecture seule pour vous deux.', label: 'Clore la demande' },
    decline: {
      title: 'Refuser ce partage ?',
      message: 'Le patient quitte votre liste et vous n’avez plus accès à sa fiche. Le soignant qui l’a partagé est prévenu.',
      label: 'Refuser',
    },
    revoke: {
      title: 'Révoquer ce partage ?',
      message:
        state === 'active'
          ? `${recipient} n’aura plus accès à la fiche du patient ni à la discussion.`
          : `${recipient} ne pourra plus ouvrir le partage.`,
      label: 'Révoquer',
    },
  } as const;

  return (
    <ProfileSubScreenLayout
      hideSave
      overlay={
        <ConfirmSheet
          visible={confirm !== null}
          title={confirm ? confirmCopy[confirm].title : ''}
          message={confirm ? confirmCopy[confirm].message : undefined}
          confirmLabel={confirm ? confirmCopy[confirm].label : ''}
          tone={confirm === 'close' ? 'primary' : 'destructive'}
          loading={decline.isPending || close.isPending || revoke.isPending}
          onConfirm={() => (confirm === 'close' ? close.mutate() : confirm === 'revoke' ? revoke.mutate() : decline.mutate())}
          onClose={() => setConfirm(null)}
        />
      }
    >
      {query.isLoading || patientFileId ? (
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
                  ? `Avec ${content.share.recipient.label ?? shareRecipientName(content.share)} · ${content.share.channel === 'in_app' ? 'dans Cary' : 'WhatsApp'}`
                  : `Partagé par ${content.sharer}`}
              </AppText>
              {content.is_sharer ? <AppText variant="caption">{shareDateLine(content.share)}</AppText> : null}
            </View>
            <Badge label={PATIENT_SHARE_STATE_LABELS[content.share.state]} variant={SHARE_STATE_BADGE[content.share.state]} />
          </View>
          {content.record ? <PatientShareRecordCard record={content.record} /> : null}
          {content.opinion ? <OpinionRequestCard opinion={content.opinion} isSharer={content.is_sharer} /> : null}
          <View style={styles.actions}>
            {content.can_chat ? (
              <Button
                title="Discuter"
                fullWidth
                leftIcon={<MessageCircle size={iconSize.sm} color={c.onPrimary} strokeWidth={ICON_STROKE_WIDTH} />}
                onPress={() => router.push(patientShareDiscussionHref(content.share.id))}
              />
            ) : null}
            {content.is_sharer && content.patient_dossier_id && (role === 'pro' || role === 'nurse') ? (
              <Button
                title="Voir la fiche patient"
                variant="outline"
                fullWidth
                leftIcon={<UserRound size={iconSize.sm} color={c.textPrimary} strokeWidth={ICON_STROKE_WIDTH} />}
                onPress={() =>
                  router.push(staffPatientHref(role === 'pro' ? '/(pro)' : '/(nurse)', String(content.patient_dossier_id)))
                }
              />
            ) : null}
          </View>
          {/* Actions de gestion, plus rares : en rangées sous les actions principales, et non en boutons empilés. */}
          {manageItems.length > 0 ? <SettingsSection title={content.opinion ? 'Gérer la demande' : 'Gérer le partage'} items={manageItems} /> : null}
          <PatientShareJournalCard shareId={content.share.id} />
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
    actions: { gap: spacing[2] },
  } as const;
}
