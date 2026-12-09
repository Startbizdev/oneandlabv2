import { Fragment, useState } from 'react';
import { View } from 'react-native';
import { useRouter } from 'expo-router';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { History, MessageCircle, Share2, Stethoscope } from 'lucide-react-native';
import type { PatientFileShares } from '@oneandlab/shared-constants';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { ConfirmSheet } from '@/components/ui/ConfirmSheet';
import { handleApiError } from '@/lib/errors/handle-api-error';
import { queryKeys } from '@/lib/query-keys';
import { useToast } from '@/providers/ToastProvider';
import { AppText, iconSize, ICON_STROKE_WIDTH, spacing, useStyles, type Theme } from '@/theme';
import { useAppColors } from '@/theme/use-app-colors';
import { declinePatientShare, patientSharesQueryKey, revokePatientShare } from '../api/patient-share.service';
import { shareDate } from '../utils/share-labels';
import { dropPatientFromStaffList } from '../utils/share-cache';
import { patientShareDiscussionHref } from '../utils/share-navigation';
import { PatientShareJournalCard } from './PatientShareJournalCard';

type Props = {
  patientId: string;
  shares: PatientFileShares | undefined;
  /** Retour à la liste après un refus (le patient n'y figure plus). */
  onLeave: () => void;
};

type Pending = { action: 'decline' | 'revoke'; shareId: string; who: string } | null;

/**
 * Fiche patient : partage reçu (« Partagé par … », discussion, historique, refus), partages envoyés
 * (discussion, révocation) et boutons « Partager la fiche » / « Demander un avis ».
 */
export function PatientFileSharesSection({ patientId, shares, onLeave }: Props) {
  const styles = useStyles(buildStyles);
  const c = useAppColors();
  const router = useRouter();
  const qc = useQueryClient();
  const { show: toast } = useToast();
  const [pending, setPending] = useState<Pending>(null);
  const [journalFor, setJournalFor] = useState<string | null>(null);
  const received = shares?.received ?? [];
  const sent = shares?.sent ?? [];
  const restricted = shares?.restricted ?? false;

  const act = useMutation({
    mutationFn: (p: NonNullable<Pending>) =>
      p.action === 'decline' ? declinePatientShare(p.shareId) : revokePatientShare(p.shareId),
    onSuccess: (_data, p) => {
      setPending(null);
      void qc.invalidateQueries({ queryKey: patientSharesQueryKey });
      void qc.invalidateQueries({ queryKey: queryKeys.patients.all });
      void qc.invalidateQueries({ queryKey: queryKeys.profile.user(patientId) });
      toast(p.action === 'decline' ? 'Partage refusé' : 'Partage révoqué', { type: 'success' });
      if (p.action === 'decline') {
        dropPatientFromStaffList(qc, patientId);
        onLeave();
      }
    },
    onError: (e, p) =>
      handleApiError(e, toast, `patientShare.${p.action}`, p.action === 'decline' ? 'Refus impossible.' : 'Révocation impossible.'),
  });

  const newShare = (kind: 'record' | 'opinion') =>
    router.push({ pathname: '/profile/partages/nouveau', params: { patient: patientId, kind } });
  const chatIcon = <MessageCircle size={iconSize.sm} color={c.textPrimary} strokeWidth={ICON_STROKE_WIDTH} />;

  return (
    <View style={styles.stack}>
      {received.map((r) => (
        <Fragment key={r.share_id}>
        <Card>
          <View style={styles.block}>
            <AppText variant="caption">Patient partagé avec vous</AppText>
            <AppText variant="headline">Partagé par {r.shared_by}</AppText>
            <AppText variant="secondary">
              Depuis le {shareDate(r.since)}. Vous voyez ses soins, rendez-vous, transmissions et ordonnances ; sa fiche
              reste modifiable par le soignant qui le suit.
            </AppText>
            <View style={styles.buttons}>
              <Button title="Discuter" size="sm" variant="secondary" leftIcon={chatIcon} onPress={() => router.push(patientShareDiscussionHref(r.share_id))} />
              <Button
                title={journalFor === r.share_id ? 'Masquer l’historique' : 'Historique du partage'}
                size="sm"
                variant="ghost"
                leftIcon={<History size={iconSize.sm} color={c.textPrimary} strokeWidth={ICON_STROKE_WIDTH} />}
                onPress={() => setJournalFor((id) => (id === r.share_id ? null : r.share_id))}
              />
              <Button
                title="Refuser le partage"
                size="sm"
                variant="dangerOutline"
                onPress={() => setPending({ action: 'decline', shareId: r.share_id, who: r.shared_by })}
              />
            </View>
          </View>
        </Card>
        {journalFor === r.share_id ? <PatientShareJournalCard shareId={r.share_id} /> : null}
        </Fragment>
      ))}

      {sent.length ? (
        <Card>
          <View style={styles.block}>
            <AppText variant="caption">Partagé avec</AppText>
            {sent.map((s) => (
              <View key={s.share_id} style={styles.sentRow}>
                <View style={styles.flex}>
                  <AppText>{s.shared_with}</AppText>
                  <AppText variant="caption">Depuis le {shareDate(s.since)}</AppText>
                </View>
                <Button title="Discuter" size="mini" variant="secondary" onPress={() => router.push(patientShareDiscussionHref(s.share_id))} />
                <Button
                  title="Révoquer"
                  size="mini"
                  variant="dangerOutline"
                  onPress={() => setPending({ action: 'revoke', shareId: s.share_id, who: s.shared_with })}
                />
              </View>
            ))}
          </View>
        </Card>
      ) : null}

      {restricted ? null : (
        <View style={styles.buttons}>
          <Button
            title="Partager la fiche"
            size="sm"
            variant="secondary"
            leftIcon={<Share2 size={iconSize.sm} color={c.textPrimary} strokeWidth={ICON_STROKE_WIDTH} />}
            onPress={() => newShare('record')}
          />
          <Button
            title="Demander un avis"
            size="sm"
            variant="secondary"
            leftIcon={<Stethoscope size={iconSize.sm} color={c.textPrimary} strokeWidth={ICON_STROKE_WIDTH} />}
            onPress={() => newShare('opinion')}
          />
        </View>
      )}

      <ConfirmSheet
        visible={pending !== null}
        title={pending?.action === 'decline' ? 'Refuser ce partage ?' : 'Révoquer ce partage ?'}
        message={
          pending?.action === 'decline'
            ? `Le patient quitte votre liste. ${pending.who} est prévenu(e).`
            : pending
              ? `Le patient quittera la liste de ${pending.who}, qui n’aura plus accès à sa fiche ni à la discussion.`
              : undefined
        }
        confirmLabel={pending?.action === 'decline' ? 'Refuser' : 'Révoquer'}
        loading={act.isPending}
        onConfirm={() => pending && act.mutate(pending)}
        onClose={() => setPending(null)}
      />
    </View>
  );
}

function buildStyles(_t: Theme) {
  return {
    stack: { gap: spacing[3] },
    block: { gap: spacing[2] },
    buttons: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing[2] },
    sentRow: { flexDirection: 'row', alignItems: 'center', gap: spacing[2] },
    flex: { flex: 1, minWidth: 0 },
  } as const;
}
