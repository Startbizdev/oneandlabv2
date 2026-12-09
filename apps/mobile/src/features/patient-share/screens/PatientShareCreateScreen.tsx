import { useEffect, useRef, useState } from 'react';
import { Pressable, View } from 'react-native';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Check, ImagePlus, X } from 'lucide-react-native';
import {
  OPINION_PHOTO_MAX,
  OPINION_REASONS,
  OPINION_URGENCIES,
  PATIENT_SHARE_PROFESSIONS,
  type PatientShareRecipientResult,
} from '@oneandlab/shared-constants';
import { FullWidthSegmentBar } from '@/components/ui/FullWidthSegmentBar';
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
import { patientSharesQueryKey, searchShareRecipients } from '../api/patient-share.service';
import { PatientShareSentCard } from '../components/PatientShareSentCard';
import { ShareToggleRow as ToggleRow } from '../components/ShareToggleRow';
import { shareFormInformedLabel, shareFormMissing, shareFormSubmitLabel } from '../utils/share-form';

/** Depuis un rendez-vous (`appointmentId`) ou depuis la fiche patient (`patientId` = dossier). */
type Props = { appointmentId: string; patientId?: string; kind: 'record' | 'opinion' };
type RecipientMode = 'search' | 'phone';

const reasonOptions = OPINION_REASONS.map((r) => ({ value: r.value as string, label: r.label }));
const urgencyOptions = OPINION_URGENCIES.map((u) => ({ value: u.value as string, label: u.label }));
const professionOptions = PATIENT_SHARE_PROFESSIONS.map((p) => ({ value: p.value as string, label: p.label }));

/**
 * Demande d'avis ou partage de fiche, depuis un rendez-vous ou la fiche patient. Destinataire cherché
 * parmi les professionnels inscrits (nom, prénom, profession), ou saisi avec son numéro (lien WhatsApp).
 */
export function PatientShareCreateScreen({ appointmentId, patientId = '', kind }: Props) {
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
  const [mode, setMode] = useState<RecipientMode>('search');
  const [searchText, setSearchText] = useState('');
  const [searchProfession, setSearchProfession] = useState('');
  const [debounced, setDebounced] = useState({ q: '', profession: '' });
  const [picked, setPicked] = useState<PatientShareRecipientResult | null>(null);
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

  useEffect(() => {
    const timer = setTimeout(() => setDebounced({ q: searchText.trim(), profession: searchProfession }), 350);
    return () => clearTimeout(timer);
  }, [searchText, searchProfession]);
  const searchEnabled = mode === 'search' && !picked && (debounced.q.length >= 2 || debounced.profession !== '');
  const results = useQuery({
    queryKey: ['patient-share-create', 'recipients', debounced.q, debounced.profession],
    queryFn: () => searchShareRecipients(debounced.q, debounced.profession),
    enabled: searchEnabled,
    staleTime: 30_000,
  });

  const fromSearch = mode === 'search' && picked !== null;
  const recipientProfileId = fromSearch ? picked.id : match && useInApp ? match.id : null;
  // Le bouton reste actif : un envoi incomplet dit ce qui manque au lieu d'un bouton grisé muet.
  const missing = shareFormMissing({
    kind,
    searchMode: mode === 'search',
    pickedRecipientId: mode === 'search' ? (picked?.id ?? null) : null,
    recipient,
    message,
    reason,
    reasonDetail,
    patientInformed,
  });
  const [attempted, setAttempted] = useState(false);
  const shownMissing = attempted ? missing : [];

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

  const subject = appointmentId !== '' ? { appointment_id: appointmentId } : { patient_id: patientId };

  const ensureOpinion = async (): Promise<string> => {
    if (!created.current) {
      const id = await createOpinionRequest({
        ...subject,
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
    if (sending) return;
    if (missing.length > 0) {
      setAttempted(true);
      setError(null);
      toast(missing.length === 1 ? missing[0].label : `Il manque ${missing.length} éléments : voir en bas du formulaire.`, {
        type: 'error',
      });
      return;
    }
    setSending(true);
    setError(null);
    try {
      const opinionId = isOpinion ? await ensureOpinion() : undefined;
      const res = await createPatientShare({
        kind,
        ...subject,
        opinion_request_id: opinionId,
        patient_informed: patientInformed,
        recipient_source: fromSearch ? 'search' : 'phone',
        recipient_profile_id: recipientProfileId,
        ...(fromSearch ? {} : { recipient }),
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
    >
      <View style={styles.stack}>
        <View style={styles.intro}>
          <AppText variant="headline">{isOpinion ? 'Demander un avis' : 'Partager la fiche patient'}</AppText>
          {aptLabel ? <AppText variant="secondary">{aptLabel}</AppText> : null}
          <AppText variant="caption">
            {isOpinion
              ? 'Le destinataire voit le prénom, l’âge, le sexe et le secteur du patient, votre message et vos photos.'
              : 'Le patient est ajouté à ses patients, avec « partagé par » vous : identité, soins, rendez-vous, transmissions et ordonnances. Ni modification, ni carte Vitale ou mutuelle, ni carnet de santé.'}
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
            <FullWidthSegmentBar
              accessibilityLabel="Choisir le destinataire"
              accessibilityRole="radiogroup"
              segments={[
                { id: 'search', label: 'Sur Cary' },
                { id: 'phone', label: 'Par téléphone' },
              ]}
              value={mode}
              onChange={(m) => setMode(m)}
            />
            {mode === 'search' ? (
              picked ? (
                <View style={styles.match}>
                  <View style={styles.toggleRow}>
                    <Check size={iconSize.sm} color={c.primary} strokeWidth={ICON_STROKE_WIDTH} />
                    <View style={styles.flex}>
                      <AppText>{picked.label}</AppText>
                      <AppText variant="caption">
                        {[picked.profession_label, picked.city].filter(Boolean).join(' · ')}
                      </AppText>
                    </View>
                    <Button title="Changer" size="mini" variant="ghost" onPress={() => setPicked(null)} />
                  </View>
                  <AppText variant="caption">Il reçoit une notification dans Cary : aucun lien à transmettre.</AppText>
                </View>
              ) : (
                <>
                  <Input
                    label="Nom ou prénom"
                    value={searchText}
                    onChangeText={setSearchText}
                    autoComplete="off"
                    autoCorrect={false}
                    placeholder="Ex. Benoit"
                  />
                  <SelectField
                    label="Profession"
                    value={searchProfession}
                    options={[{ value: '', label: 'Toutes' }, ...professionOptions]}
                    onChange={setSearchProfession}
                    placeholder="Toutes"
                    sheetTitle="Profession"
                  />
                  {searchEnabled ? (
                    results.isLoading ? (
                      <AppText variant="secondary">Recherche…</AppText>
                    ) : results.isError ? (
                      <AppText variant="secondary">Recherche indisponible. Réessayez.</AppText>
                    ) : (results.data ?? []).length === 0 ? (
                      <AppText variant="secondary">
                        Aucun professionnel trouvé. Choisissez « Par téléphone » pour l’inviter par WhatsApp.
                      </AppText>
                    ) : (
                      <View style={styles.results}>
                        {(results.data ?? []).map((r) => (
                          <Pressable
                            key={r.id}
                            onPress={() => setPicked(r)}
                            accessibilityRole="button"
                            accessibilityLabel={`Choisir ${r.label}`}
                            style={({ pressed }) => [styles.result, pressed && styles.resultPressed]}
                          >
                            <AppText>{r.label}</AppText>
                            <AppText variant="caption">{[r.profession_label, r.city].filter(Boolean).join(' · ')}</AppText>
                          </Pressable>
                        ))}
                      </View>
                    )
                  ) : (
                    <AppText variant="caption">Tapez au moins 2 lettres, ou choisissez une profession.</AppText>
                  )}
                </>
              )
            ) : (
              <>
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
              </>
            )}
          </View>
        </Card>

        <View style={styles.informed}>
          <ToggleRow label={shareFormInformedLabel(kind)} value={patientInformed} onChange={setPatientInformed} />
          <AppText variant="caption" style={styles.informedHint}>
            Obligatoire : une phrase à l’oral suffit.
          </AppText>
        </View>
        {shownMissing.length > 0 ? (
          <View style={styles.missing} accessibilityRole="alert" accessibilityLiveRegion="polite">
            <AppText variant="secondary" style={styles.missingTitle}>
              Pour envoyer :
            </AppText>
            {shownMissing.map((m) => (
              <AppText key={m.field} variant="secondary" style={styles.error}>
                • {m.label}
              </AppText>
            ))}
          </View>
        ) : null}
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
    informed: { gap: spacing[0.5] },
    informedHint: { color: c.textTertiary, paddingHorizontal: spacing[1] },
    missing: { gap: spacing[1], padding: spacing[3], borderRadius: radius.md, backgroundColor: c.errorLight },
    missingTitle: { color: c.textPrimary, fontWeight: '600' },
    results: { gap: spacing[1] },
    result: { gap: spacing[0.5], paddingVertical: spacing[2], paddingHorizontal: spacing[3], borderRadius: radius.md, minHeight: MIN_TOUCH_TARGET },
    resultPressed: { backgroundColor: c.surfaceAlt },
  } as const;
}
