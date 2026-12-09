import { useEffect, useState } from 'react';
import { View } from 'react-native';
import { useRouter } from 'expo-router';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useRefetchOnScreenRefocus } from '@/lib/hooks/use-refetch-on-screen-refocus';
import { CircleCheck, CircleX, Link2Off, MessageCircle } from 'lucide-react-native';
import {
  OPINION_HISTORY_STATUS_LABELS,
  PATIENT_SHARE_STATE_LABELS,
  type PatientShareContent,
} from '@oneandlab/shared-constants';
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
import {
  OPINION_BADGE,
  opinionStatus,
  personShortName,
  SHARE_CLOSED_COPY,
  SHARE_STATE_BADGE,
  shareDayTime,
  shareRecipientName,
} from '../utils/share-labels';
import { patientShareDiscussionHref, sharedPatientFileId } from '../utils/share-navigation';

type Props = { shareId: string };

/**
 * Contenu d'un partage : vue destinataire (fiche, demande d'avis) ou vue du partageur (avec l'état).
 * Fiche partagée active : le destinataire arrive directement sur la fiche du patient, dans « Mes patients ».
 * Demande d'avis : l'état lisible (en attente, avis donné, close) en tête, la question, le patient, puis la réponse
 * dans la discussion avec un bouton qui dit ce qu'il fait.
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
  const staffPrefix = role === 'pro' ? '/(pro)' : '/(nurse)';

  useEffect(() => {
    if (patientFileId && (role === 'pro' || role === 'nurse')) {
      router.replace(staffPatientHref(staffPrefix, patientFileId));
    }
  }, [patientFileId, role, router, staffPrefix]);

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
      onDone(null, content?.opinion ? 'Accès retiré' : 'Partage révoqué');
      void query.refetch();
    },
    onError: (e) => handleApiError(e, toast, 'patientShare.revoke', 'Révocation impossible. Réessayez.'),
  });
  const close = useMutation({
    mutationFn: () => closeOpinionRequest(shareId),
    onSuccess: (next) => onDone(next, 'Demande terminée'),
    onError: (e) => handleApiError(e, toast, 'patientShare.close', 'Action impossible. Réessayez.'),
  });

  const state = content?.share.state;
  const opinion = content?.opinion;
  const isSharer = Boolean(content?.is_sharer);
  const canRevoke = isSharer && (state === 'pending' || state === 'opened' || state === 'active');
  const recipient = content ? (content.share.recipient.label ?? shareRecipientName(content.share)) : '';
  // L'autre professionnel : le destinataire pour le demandeur, le demandeur pour le destinataire.
  const counterpart = content ? (isSharer ? recipient : content.sharer) : '';
  const other = personShortName(counterpart);
  const status = opinion && state ? opinionStatus(opinion, state) : null;

  const manageItems: SettingsRowProps[] = [];
  if (opinion?.can_close) {
    manageItems.push({
      icon: CircleCheck,
      label: 'Terminer la demande',
      description: 'La discussion passe en lecture seule.',
      inlineAction: true,
      onPress: () => setConfirm('close'),
    });
  }
  if (canRevoke) {
    manageItems.push({
      icon: Link2Off,
      label: opinion ? 'Retirer l’accès' : 'Révoquer le partage',
      description: opinion ? `${other} ne verra plus la demande.` : `${other} n’aura plus accès à la fiche.`,
      destructive: true,
      inlineAction: true,
      onPress: () => setConfirm('revoke'),
    });
  }
  if (content?.can_decline) {
    manageItems.push({ icon: CircleX, label: 'Refuser le partage', destructive: true, inlineAction: true, onPress: () => setConfirm('decline') });
  }
  const confirmCopy = {
    close: { title: 'Terminer la demande d’avis ?', message: 'La discussion passe en lecture seule pour vous deux.', label: 'Terminer' },
    decline: {
      title: 'Refuser ce partage ?',
      message: 'Le patient quitte votre liste et vous n’avez plus accès à sa fiche. Le soignant qui l’a partagé est prévenu.',
      label: 'Refuser',
    },
    revoke: {
      title: opinion ? 'Retirer l’accès à la demande ?' : 'Révoquer ce partage ?',
      message: opinion
        ? `${recipient} ne verra plus la demande, ses photos ni la discussion.`
        : state === 'active'
          ? `${recipient} n’aura plus accès à la fiche du patient ni à la discussion.`
          : `${recipient} ne pourra plus ouvrir le partage.`,
      label: opinion ? 'Retirer l’accès' : 'Révoquer',
    },
  } as const;

  // Réponse d'une demande d'avis : une phrase d'état et le bouton qui mène à la discussion.
  const reply = (() => {
    if (!opinion || !content) return null;
    const answeredAt = shareDayTime(opinion.answered_at);
    if (opinion.closed_at) {
      return { text: `Demande terminée le ${shareDayTime(opinion.closed_at)}. La discussion reste lisible.`, cta: 'Voir la discussion', primary: false };
    }
    if (opinion.answered_at) {
      return isSharer
        ? { text: `${other} a répondu le ${answeredAt}.`, cta: 'Lire la réponse', primary: true }
        : { text: `Vous avez répondu le ${answeredAt}.`, cta: 'Voir la discussion', primary: false };
    }
    return isSharer
      ? { text: `En attente de la réponse de ${other}.`, cta: 'Ouvrir la discussion', primary: false }
      : { text: `${other} attend votre avis.`, cta: 'Répondre', primary: true };
  })();

  const replySection =
    reply && content?.can_chat ? (
      <SettingsSection title="Réponse">
        <View style={styles.reply}>
          <AppText variant="secondary">{reply.text}</AppText>
          <Button
            title={reply.cta}
            fullWidth
            variant={reply.primary ? 'primary' : 'outline'}
            leftIcon={<MessageCircle size={iconSize.sm} color={reply.primary ? c.onPrimary : c.textLink} strokeWidth={ICON_STROKE_WIDTH} />}
            onPress={() => router.push(patientShareDiscussionHref(content.share.id))}
          />
        </View>
      </SettingsSection>
    ) : null;

  const title = content ? (content.kind === 'opinion' ? 'Demande d’avis' : 'Fiche partagée') : undefined;
  const sentLine = content
    ? [
        `${isSharer ? 'Envoyée' : 'Reçue'} le ${shareDayTime(content.share.created_at)}`,
        content.share.channel === 'in_app' ? '' : 'par WhatsApp',
      ]
        .filter(Boolean)
        .join(' · ')
    : '';

  return (
    <ProfileSubScreenLayout
      hideSave
      title={title}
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
          {/* En-tête : état, interlocuteur, date. Le type (« Demande d'avis ») est dans la barre du haut. */}
          <View style={styles.header}>
            {status ? (
              <Badge label={OPINION_HISTORY_STATUS_LABELS[status]} variant={OPINION_BADGE[status]} />
            ) : (
              <Badge label={PATIENT_SHARE_STATE_LABELS[content.share.state]} variant={SHARE_STATE_BADGE[content.share.state]} />
            )}
            <AppText variant="headline">
              {isSharer ? 'À' : 'De'} {counterpart}
            </AppText>
            <AppText variant="caption">{sentLine}</AppText>
          </View>

          {content.record ? <PatientShareRecordCard record={content.record} /> : null}
          {opinion ? (
            <OpinionRequestCard
              opinion={opinion}
              reply={replySection}
              onOpenPatient={
                isSharer && content.patient_dossier_id && (role === 'pro' || role === 'nurse')
                  ? () => router.push(staffPatientHref(staffPrefix, String(content.patient_dossier_id)))
                  : undefined
              }
            />
          ) : null}

          {!opinion && content.can_chat ? (
            <Button
              title="Discuter"
              fullWidth
              leftIcon={<MessageCircle size={iconSize.sm} color={c.onPrimary} strokeWidth={ICON_STROKE_WIDTH} />}
              onPress={() => router.push(patientShareDiscussionHref(content.share.id))}
            />
          ) : null}

          {/* Actions de gestion, plus rares : en rangées sous les actions principales, et non en boutons empilés. */}
          {manageItems.length > 0 ? <SettingsSection title={opinion ? 'Gérer la demande' : 'Gérer le partage'} items={manageItems} /> : null}
          <PatientShareJournalCard shareId={content.share.id} kind={content.kind} />
        </View>
      )}
    </ProfileSubScreenLayout>
  );
}

function buildStyles(_t: Theme) {
  return {
    stack: { gap: spacing[5] },
    header: { alignItems: 'flex-start', gap: spacing[1] },
    reply: { gap: spacing[3], padding: spacing[4] },
  } as const;
}
