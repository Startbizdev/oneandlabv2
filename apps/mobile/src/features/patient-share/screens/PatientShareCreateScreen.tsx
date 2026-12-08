import { useRef, useState } from 'react';
import { Pressable, View } from 'react-native';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { ImagePlus, X } from 'lucide-react-native';
import {
  OPINION_PHOTO_MAX,
  OPINION_REASONS,
  OPINION_URGENCIES,
  PATIENT_SHARE_PROFESSIONS,
} from '@oneandlab/shared-constants';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { Input } from '@/components/ui/Input';
import { SelectField } from '@/components/ui/SelectField';
import { Textarea } from '@/components/ui/Textarea';
import { fetchAppointment } from '@/features/appointments/api/appointments.service';
import { ProfileSubScreenLayout } from '@/features/profile/screens/ProfileSubScreenLayout';
import { carePhotoPickErrorMessage, type CarePhotoPickResult } from '@/lib/uploads/pick-care-photo';
import { useToast } from '@/providers/ToastProvider';
import { AppText, iconSize, ICON_STROKE_WIDTH, MIN_TOUCH_TARGET, radius, spacing, useStyles, type Theme } from '@/theme';
import { useAppColors } from '@/theme/use-app-colors';
import {
  addOpinionRequestPhoto,
  createOpinionRequest,
  createPatientShare,
  lookupShareRecipient,
  pickOpinionPhoto,
  type CreatedShare,
  type RecipientLookup,
} from '../api/opinion-request.service';
import { patientSharesQueryKey } from '../api/patient-share.service';
import { PatientShareSentCard } from '../components/PatientShareSentCard';
import { ShareToggleRow as ToggleRow } from '../components/ShareToggleRow';
import { shareFormReady, shareFormSubmitLabel } from '../utils/share-form';

type Props = { appointmentId: string; kind: 'record' | 'opinion' };

const reasonOptions = OPINION_REASONS.map((r) => ({ value: r.value as string, label: r.label }));
const urgencyOptions = OPINION_URGENCIES.map((u) => ({ value: u.value as string, label: u.label }));
const professionOptions = PATIENT_SHARE_PROFESSIONS.map((p) => ({ value: p.value as string, label: p.label }));

/** Demande d'avis (ou partage de fiche) depuis un rendez-vous : destinataire saisi par son numéro. */
export function PatientShareCreateScreen({ appointmentId, kind }: Props) {
  const styles = useStyles(buildStyles);
  const c = useAppColors();
  const qc = useQueryClient();
  const { show: toast } = useToast();
  const isOpinion = kind === 'opinion';

  const [reason, setReason] = useState('wound');
  const [reasonDetail, setReasonDetail] = useState('');
  const [urgency, setUrgency] = useState('none');
  const [message, setMessage] = useState('');
  const [fullIdentity, setFullIdentity] = useState(false);
  const [photos, setPhotos] = useState<CarePhotoPickResult[]>([]);
  const [recipient, setRecipient] = useState({ first_name: '', last_name: '', profession: '', phone: '' });
  const [match, setMatch] = useState<RecipientLookup>(null);
  const [useInApp, setUseInApp] = useState(true);
  const [patientInformed, setPatientInformed] = useState(false);
  const [sending, setSending] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [result, setResult] = useState<CreatedShare | null>(null);
  /** Demande déjà créée : un nouvel essai ne la duplique pas ; photos déjà envoyées comptées. */
  const created = useRef<{ id: string; uploaded: number } | null>(null);
  const lastLookup = useRef('');

  const apt = useQuery({
    queryKey: ['patient-share-create', 'appointment', appointmentId],
    queryFn: async () => (await fetchAppointment(appointmentId)).data ?? null,
    enabled: appointmentId !== '',
  });
  const aptLabel = apt.data
    ? [
        apt.data.category_name,
        apt.data.scheduled_at
          ? new Date(String(apt.data.scheduled_at).replace(' ', 'T')).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long' })
          : '',
      ]
        .filter(Boolean)
        .join(' du ')
    : '';

  const recipientProfileId = match && useInApp ? match.id : null;
  const ready = shareFormReady({ kind, recipient, message, reason, reasonDetail, patientInformed });

  const setPhone = (phone: string) => {
    setRecipient((r) => ({ ...r, phone }));
    if (phone.replace(/\D/g, '') !== lastLookup.current) setMatch(null);
  };

  const lookup = async () => {
    const digits = recipient.phone.replace(/\D/g, '');
    if (digits.length < 10 || digits === lastLookup.current) return;
    lastLookup.current = digits;
    setMatch(await lookupShareRecipient(digits).catch(() => null));
  };

  const addPhoto = async () => {
    try {
      const picked = await pickOpinionPhoto();
      if (picked) setPhotos((p) => [...p, picked].slice(0, OPINION_PHOTO_MAX));
    } catch (e) {
      toast(carePhotoPickErrorMessage(e), { type: 'error' });
    }
  };

  const ensureOpinion = async (): Promise<string> => {
    if (!created.current) {
      const id = await createOpinionRequest({
        appointment_id: appointmentId,
        reason,
        reason_detail: reason === 'other' ? reasonDetail.trim() : '',
        urgency,
        message: message.trim(),
        include_full_identity: fullIdentity,
      });
      created.current = { id, uploaded: 0 };
    }
    const current = created.current;
    for (const photo of photos.slice(current.uploaded)) {
      await addOpinionRequestPhoto(current.id, photo);
      current.uploaded += 1;
    }
    return current.id;
  };

  const submit = async () => {
    if (!ready || sending) return;
    setSending(true);
    setError(null);
    try {
      const opinionId = isOpinion ? await ensureOpinion() : undefined;
      const res = await createPatientShare({
        kind,
        appointment_id: appointmentId,
        opinion_request_id: opinionId,
        patient_informed: patientInformed,
        recipient_profile_id: recipientProfileId,
        recipient,
      });
      void qc.invalidateQueries({ queryKey: patientSharesQueryKey });
      setResult(res);
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Envoi impossible. Réessayez.');
    } finally {
      setSending(false);
    }
  };

  if (result) {
    return (
      <ProfileSubScreenLayout hideSave>
        <PatientShareSentCard result={result} kind={kind} />
      </ProfileSubScreenLayout>
    );
  }

  return (
    <ProfileSubScreenLayout
      saveTitle={shareFormSubmitLabel(kind, recipientProfileId !== null)}
      onSave={() => void submit()}
      saving={sending}
      saveDisabled={!ready}
    >
      <View style={styles.stack}>
        <View style={styles.intro}>
          <AppText variant="headline">{isOpinion ? 'Demander un avis' : 'Partager la fiche patient'}</AppText>
          {aptLabel ? <AppText variant="secondary">{aptLabel}</AppText> : null}
          <AppText variant="caption">
            {isOpinion
              ? 'Le destinataire voit le prénom, l’âge, le sexe et le secteur du patient, votre message et vos photos.'
              : 'Fiche en lecture seule : identité, âge, adresse et soins en cours.'}
          </AppText>
        </View>

        {isOpinion ? (
          <Card>
            <View style={styles.fields}>
              <AppText variant="headline">Votre demande</AppText>
              <SelectField label="Motif" value={reason} options={reasonOptions} onChange={setReason} sheetTitle="Motif" />
              {reason === 'other' ? (
                <Input label="Précisez le motif" value={reasonDetail} onChangeText={setReasonDetail} maxLength={200} />
              ) : null}
              <SelectField label="Urgence" value={urgency} options={urgencyOptions} onChange={setUrgency} sheetTitle="Urgence" />
              <Textarea
                label="Message"
                hint="10 caractères au moins"
                value={message}
                onChangeText={setMessage}
                maxLength={2000}
                placeholder="Décrivez la situation et votre question."
              />
              <View style={styles.photoList}>
                {photos.map((p, i) => (
                  <View key={`${p.uri}-${i}`} style={styles.toggleRow}>
                    <AppText variant="secondary" style={styles.flex} numberOfLines={1}>
                      Photo {i + 1} · {p.fileName}
                    </AppText>
                    <Pressable
                      onPress={() => setPhotos((list) => list.filter((_, j) => j !== i))}
                      disabled={created.current !== null && i < created.current.uploaded}
                      accessibilityRole="button"
                      accessibilityLabel={`Retirer la photo ${i + 1}`}
                      hitSlop={spacing[2]}
                      style={styles.remove}
                    >
                      <X size={iconSize.sm} color={c.textSecondary} strokeWidth={ICON_STROKE_WIDTH} />
                    </Pressable>
                  </View>
                ))}
                {photos.length < OPINION_PHOTO_MAX ? (
                  <Button
                    title={`Ajouter une photo (${photos.length}/${OPINION_PHOTO_MAX})`}
                    variant="outline"
                    size="sm"
                    leftIcon={<ImagePlus size={iconSize.sm} color={c.textPrimary} strokeWidth={ICON_STROKE_WIDTH} />}
                    onPress={() => void addPhoto()}
                  />
                ) : null}
              </View>
              <ToggleRow
                label="Joindre l’identité complète (nom de famille)"
                value={fullIdentity}
                onChange={setFullIdentity}
                disabled={created.current !== null}
              />
            </View>
          </Card>
        ) : null}

        <Card>
          <View style={styles.fields}>
            <AppText variant="headline">Destinataire</AppText>
            <Input
              label="Prénom"
              value={recipient.first_name}
              onChangeText={(v) => setRecipient((r) => ({ ...r, first_name: v }))}
              autoComplete="off"
            />
            <Input
              label="Nom"
              value={recipient.last_name}
              onChangeText={(v) => setRecipient((r) => ({ ...r, last_name: v }))}
              autoComplete="off"
            />
            <SelectField
              label="Profession"
              value={recipient.profession}
              options={professionOptions}
              onChange={(v) => setRecipient((r) => ({ ...r, profession: v }))}
              placeholder="Choisir"
              sheetTitle="Profession"
            />
            <Input
              label="Téléphone portable"
              hint="Numéro français"
              value={recipient.phone}
              onChangeText={setPhone}
              onBlur={() => void lookup()}
              keyboardType="phone-pad"
              autoComplete="off"
              placeholder="06 12 34 56 78"
            />
            {match ? (
              <View style={styles.match}>
                <AppText>{match.label} est inscrit(e) sur Cary.</AppText>
                <ToggleRow label="Envoyer dans Cary (notification, sans lien à transmettre)" value={useInApp} onChange={setUseInApp} />
              </View>
            ) : null}
          </View>
        </Card>

        <ToggleRow label="Le patient est informé de ce partage" value={patientInformed} onChange={setPatientInformed} />
        {error ? (
          <AppText variant="secondary" style={styles.error}>
            {error}
          </AppText>
        ) : null}
      </View>
    </ProfileSubScreenLayout>
  );
}

function buildStyles({ colors: c }: Theme) {
  return {
    stack: { gap: spacing[4] },
    intro: { gap: spacing[1], paddingHorizontal: spacing[1] },
    fields: { gap: spacing[3] },
    photoList: { gap: spacing[2] },
    toggleRow: { flexDirection: 'row', alignItems: 'center', gap: spacing[3], minHeight: MIN_TOUCH_TARGET },
    flex: { flex: 1, minWidth: 0 },
    remove: { minWidth: MIN_TOUCH_TARGET, minHeight: MIN_TOUCH_TARGET, alignItems: 'center', justifyContent: 'center' },
    match: { gap: spacing[2], padding: spacing[3], borderRadius: radius.md, backgroundColor: c.primaryLight },
    error: { color: c.error, paddingHorizontal: spacing[1] },
  } as const;
}
