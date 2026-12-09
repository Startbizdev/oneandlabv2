import { View } from 'react-native';
import type { OpinionRequestView } from '@oneandlab/shared-constants';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { AppText, spacing, useStyles, type Theme } from '@/theme';
import { shareDate } from '../utils/share-labels';
import { OpinionRequestPhoto } from './OpinionRequestPhoto';

const URGENCY_BADGE = { urgent: 'error', '48h': 'warning', none: 'neutral' } as const;

type Props = { opinion: OpinionRequestView; isSharer: boolean };

/** Demande d'avis : motif, message, photos, patient (identité réduite) et état de la réponse. */
export function OpinionRequestCard({ opinion, isSharer }: Props) {
  const styles = useStyles(buildStyles);
  const requestPhotos = opinion.photos.filter((p) => p.side === 'request');
  const answerPhotos = opinion.photos.filter((p) => p.side === 'answer');
  const patient = opinion.patient;
  const patientName = [patient.first_name, patient.last_name].filter(Boolean).join(' ') || 'Patient';
  const patientDetails = [patient.age !== null ? `${patient.age} ans` : '', patient.gender ?? '', patient.sector]
    .filter(Boolean)
    .join(' · ');

  return (
    <View style={styles.stack}>
      <Card>
        <View style={styles.reasonRow}>
          <Badge
            dot={false}
            label={opinion.urgency_label}
            variant={URGENCY_BADGE[opinion.urgency as keyof typeof URGENCY_BADGE] ?? 'neutral'}
          />
          <AppText style={styles.flex}>{opinion.reason_label}</AppText>
        </View>
        {opinion.reason_detail ? <AppText variant="secondary">{opinion.reason_detail}</AppText> : null}
        <AppText style={styles.message}>{opinion.message}</AppText>
        {requestPhotos.length ? (
          <View style={styles.photos}>
            {requestPhotos.map((p) => (
              <OpinionRequestPhoto key={p.id} photoId={p.id} />
            ))}
          </View>
        ) : null}
        {/* Le partageur voit déjà la date d'envoi dans l'en-tête du partage. */}
        {isSharer ? null : (
          <AppText variant="caption" style={styles.meta}>
            Envoyée le {shareDate(opinion.created_at)}
          </AppText>
        )}
      </Card>

      <Card>
        <AppText variant="caption">Patient</AppText>
        <AppText variant="headline" style={styles.meta}>
          {patientName}
        </AppText>
        {patientDetails ? <AppText variant="secondary">{patientDetails}</AppText> : null}
      </Card>

      {opinion.answer ? (
        <Card>
          <AppText variant="caption">Réponse</AppText>
          <AppText style={styles.message}>{opinion.answer.text}</AppText>
          {answerPhotos.length ? (
            <View style={styles.photos}>
              {answerPhotos.map((p) => (
                <OpinionRequestPhoto key={p.id} photoId={p.id} />
              ))}
            </View>
          ) : null}
          <AppText variant="caption" style={styles.meta}>
            {opinion.answer.answered_by} · {shareDate(opinion.answer.answered_at)}
          </AppText>
        </Card>
      ) : null}
      <AppText variant="secondary" style={styles.waiting}>
        {opinionStatusLine(opinion, isSharer)}
      </AppText>
    </View>
  );
}

/** État de la demande : la réponse se fait dans la discussion entre les deux professionnels. */
export function opinionStatusLine(opinion: Pick<OpinionRequestView, 'answered_at' | 'closed_at'>, isSharer: boolean): string {
  if (opinion.closed_at) return `Demande close le ${shareDate(opinion.closed_at)}. La discussion reste lisible.`;
  if (opinion.answered_at) return `Réponse reçue le ${shareDate(opinion.answered_at)}, dans la discussion.`;
  return isSharer ? 'En attente de réponse dans la discussion.' : 'Répondez dans la discussion.';
}

function buildStyles(_t: Theme) {
  return {
    stack: { gap: spacing[3] },
    reasonRow: { flexDirection: 'row', alignItems: 'center', gap: spacing[2] },
    flex: { flex: 1, minWidth: 0 },
    message: { marginTop: spacing[3] },
    photos: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing[2], marginTop: spacing[3] },
    meta: { marginTop: spacing[2] },
    waiting: { paddingHorizontal: spacing[1] },
  } as const;
}
