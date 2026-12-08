import { useState } from 'react';
import { View } from 'react-native';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { ImagePlus, X } from 'lucide-react-native';
import type { OpinionRequestView, PatientShareContent } from '@oneandlab/shared-constants';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { Textarea } from '@/components/ui/Textarea';
import { useToast } from '@/providers/ToastProvider';
import type { CarePhotoPickResult } from '@/lib/uploads/pick-care-photo';
import { carePhotoPickErrorMessage } from '@/lib/uploads/pick-care-photo';
import { AppText, iconSize, ICON_STROKE_WIDTH, spacing, useStyles, type Theme } from '@/theme';
import { useAppColors } from '@/theme/use-app-colors';
import { answerOpinionRequest, pickOpinionPhoto } from '../api/opinion-request.service';
import { patientShareQueryKey, patientSharesQueryKey } from '../api/patient-share.service';
import { shareDate } from '../utils/share-labels';
import { OpinionRequestPhoto } from './OpinionRequestPhoto';

const URGENCY_BADGE = { urgent: 'error', '48h': 'warning', none: 'neutral' } as const;

type Props = { opinion: OpinionRequestView; shareId: string; isSharer: boolean };

/** Demande d'avis : motif, message, photos, patient (identité réduite), puis réponse unique. */
export function OpinionRequestCard({ opinion, shareId, isSharer }: Props) {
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
        <AppText variant="caption" style={styles.meta}>
          Envoyée le {shareDate(opinion.created_at)}
        </AppText>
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
      ) : opinion.can_answer ? (
        <OpinionAnswerForm shareId={shareId} />
      ) : (
        <AppText variant="secondary" style={styles.waiting}>
          {isSharer ? 'En attente de réponse.' : 'Cette demande n’attend plus de réponse.'}
        </AppText>
      )}
    </View>
  );
}

function OpinionAnswerForm({ shareId }: { shareId: string }) {
  const styles = useStyles(buildStyles);
  const c = useAppColors();
  const qc = useQueryClient();
  const { show: toast } = useToast();
  const [text, setText] = useState('');
  const [photo, setPhoto] = useState<CarePhotoPickResult | null>(null);

  const answer = useMutation({
    mutationFn: () => answerOpinionRequest(shareId, text.trim(), photo),
    onSuccess: (content: PatientShareContent) => {
      qc.setQueryData(patientShareQueryKey(shareId), content);
      void qc.invalidateQueries({ queryKey: patientSharesQueryKey });
      toast('Réponse envoyée', { type: 'success' });
    },
  });

  const addPhoto = async () => {
    try {
      const picked = await pickOpinionPhoto();
      if (picked) setPhoto(picked);
    } catch (e) {
      toast(carePhotoPickErrorMessage(e), { type: 'error' });
    }
  };

  return (
    <Card>
      <View style={styles.form}>
        <Textarea
          label="Votre avis"
          value={text}
          onChangeText={setText}
          maxLength={2000}
          placeholder="Votre réponse est transmise une seule fois au demandeur."
          error={answer.isError ? (answer.error instanceof Error ? answer.error.message : 'Réponse non envoyée. Réessayez.') : undefined}
        />
        {photo ? (
          <View style={styles.reasonRow}>
            <AppText variant="secondary" style={styles.flex} numberOfLines={1}>
              Photo jointe : {photo.fileName}
            </AppText>
            <Button
              title="Retirer"
              variant="ghost"
              size="mini"
              leftIcon={<X size={iconSize.sm} color={c.textSecondary} strokeWidth={ICON_STROKE_WIDTH} />}
              onPress={() => setPhoto(null)}
            />
          </View>
        ) : (
          <Button
            title="Ajouter une photo (facultatif)"
            variant="outline"
            size="sm"
            leftIcon={<ImagePlus size={iconSize.sm} color={c.textPrimary} strokeWidth={ICON_STROKE_WIDTH} />}
            onPress={() => void addPhoto()}
          />
        )}
        <Button
          title="Envoyer ma réponse"
          fullWidth
          loading={answer.isPending}
          disabled={text.trim().length < 2}
          onPress={() => answer.mutate()}
        />
      </View>
    </Card>
  );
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
    form: { gap: spacing[3] },
  } as const;
}
