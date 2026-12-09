import type { ReactNode } from 'react';
import { View } from 'react-native';
import { UserRound } from 'lucide-react-native';
import type { OpinionRequestView } from '@oneandlab/shared-constants';
import { Badge } from '@/components/ui/Badge';
import { SettingsRow } from '@/components/ui/SettingsRow';
import { SettingsSection } from '@/components/ui/SettingsSection';
import { AppText, spacing, useStyles, type Theme } from '@/theme';
import { shareDayTime } from '../utils/share-labels';
import { OpinionRequestPhoto } from './OpinionRequestPhoto';

const URGENCY_BADGE = { urgent: 'error', '48h': 'warning', none: 'neutral' } as const;

type Props = {
  opinion: OpinionRequestView;
  /** Section réponse (état + accès à la discussion), placée juste après la question. */
  reply?: ReactNode;
  /** Demandeur avec accès à la fiche : la ligne patient l'ouvre. */
  onOpenPatient?: () => void;
};

/**
 * Demande d'avis : la question (motif, urgence, message, photos), puis le patient (identité réduite pour le
 * destinataire). L'état et la réponse sont portés par l'écran.
 */
export function OpinionRequestCard({ opinion, reply, onOpenPatient }: Props) {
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
      <SettingsSection title="Demande">
        <View style={styles.card}>
          <View style={styles.reasonRow}>
            <AppText variant="headline" style={styles.flex}>
              {opinion.reason_label}
            </AppText>
            {opinion.urgency !== 'none' ? (
              <Badge
                dot={false}
                label={opinion.urgency_label}
                variant={URGENCY_BADGE[opinion.urgency as keyof typeof URGENCY_BADGE] ?? 'neutral'}
              />
            ) : null}
          </View>
          {opinion.reason_detail ? <AppText variant="secondary">{opinion.reason_detail}</AppText> : null}
          <AppText>{opinion.message}</AppText>
          {requestPhotos.length ? (
            <View style={styles.photos}>
              {requestPhotos.map((p) => (
                <OpinionRequestPhoto key={p.id} photoId={p.id} />
              ))}
            </View>
          ) : null}
        </View>
      </SettingsSection>

      {reply}

      <SettingsSection title="Patient">
        <SettingsRow
          icon={UserRound}
          label={patientName}
          description={patientDetails || undefined}
          onPress={onOpenPatient}
          accessibilityHint={onOpenPatient ? 'Ouvre la fiche du patient' : undefined}
        />
      </SettingsSection>

      {/* Réponse écrite avec l'ancien formulaire, avant la discussion. */}
      {opinion.answer ? (
        <SettingsSection title="Réponse">
          <View style={styles.card}>
            <AppText>{opinion.answer.text}</AppText>
            {answerPhotos.length ? (
              <View style={styles.photos}>
                {answerPhotos.map((p) => (
                  <OpinionRequestPhoto key={p.id} photoId={p.id} />
                ))}
              </View>
            ) : null}
            <AppText variant="caption">
              {opinion.answer.answered_by} · {shareDayTime(opinion.answer.answered_at)}
            </AppText>
          </View>
        </SettingsSection>
      ) : null}
    </View>
  );
}

function buildStyles(_t: Theme) {
  return {
    stack: { gap: spacing[4] },
    card: { gap: spacing[3], padding: spacing[4] },
    reasonRow: { flexDirection: 'row', alignItems: 'center', gap: spacing[2] },
    flex: { flex: 1, minWidth: 0 },
    photos: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing[2] },
  } as const;
}
