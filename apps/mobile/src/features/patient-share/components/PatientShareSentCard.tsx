import { useState } from 'react';
import { Linking, View } from 'react-native';
import * as Clipboard from 'expo-clipboard';
import { useRouter } from 'expo-router';
import { inAppShareWhatsappUrl } from '@oneandlab/shared-utils';
import { Check, Copy, Send } from 'lucide-react-native';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { getWebAppBase } from '@/config/env';
import { useToast } from '@/providers/ToastProvider';
import { AppText, iconSize, ICON_STROKE_WIDTH, radius, spacing, useStyles, type Theme } from '@/theme';
import { useAppColors } from '@/theme/use-app-colors';
import type { CreatedShare } from '../api/opinion-request.service';
import { shareRecipientName } from '../utils/share-labels';

type Props = {
  result: CreatedShare;
  kind: 'record' | 'opinion';
};

/** Confirmation après création : notification dans Cary, ou lien personnel à transmettre. */
export function PatientShareSentCard({ result, kind }: Props) {
  const styles = useStyles(buildStyles);
  const c = useAppColors();
  const router = useRouter();
  const [copied, setCopied] = useState(false);
  const { show: toast } = useToast();
  const recipient = shareRecipientName(result.share);
  const url = result.path ? `${getWebAppBase()}${result.path}` : '';

  // wa.me ouvre WhatsApp s'il est installé, sinon la page web de WhatsApp ; en dernier recours, copier le lien.
  const openWhatsapp = async (waUrl: string) => {
    try {
      await Linking.openURL(waUrl);
    } catch {
      toast(
        result.share.channel === 'in_app'
          ? 'WhatsApp indisponible sur ce téléphone.'
          : 'WhatsApp indisponible : copiez le lien et envoyez-le par SMS.',
        { type: 'error' },
      );
    }
  };

  const copy = async () => {
    if (!url) return;
    await Clipboard.setStringAsync(url);
    setCopied(true);
  };

  return (
    <Card>
      <View style={styles.body}>
        <View style={styles.icon}>
          <Check size={iconSize.lg} color={c.success} strokeWidth={ICON_STROKE_WIDTH} />
        </View>
        {result.share.channel === 'in_app' ? (
          <>
            <AppText variant="headline">Envoyé dans Cary</AppText>
            <AppText variant="secondary" style={styles.center}>
              {recipient} a reçu une notification.
            </AppText>
            <Button
              title="Prévenir aussi par WhatsApp"
              variant="outline"
              fullWidth
              leftIcon={<Send size={iconSize.sm} color={c.textPrimary} strokeWidth={ICON_STROKE_WIDTH} />}
              onPress={() => void openWhatsapp(inAppShareWhatsappUrl(kind, getWebAppBase(), result.share.id))}
            />
            <AppText variant="caption" style={styles.center}>
              Vous choisissez le contact. Le message contient seulement un lien vers Cary.
            </AppText>
          </>
        ) : (
          <>
            <AppText variant="headline">Lien personnel créé</AppText>
            <AppText variant="secondary" style={styles.center}>
              Envoyez-le à {recipient}. Il est valable 7 jours et s’ouvre après connexion.
            </AppText>
            {result.whatsapp ? (
              <Button
                title="Envoyer par WhatsApp"
                fullWidth
                size="lg"
                leftIcon={<Send size={iconSize.sm} color={c.onPrimary} strokeWidth={ICON_STROKE_WIDTH} />}
                onPress={() => void openWhatsapp(result.whatsapp?.url ?? '')}
              />
            ) : null}
            <Button
              title={copied ? 'Lien copié' : 'Copier le lien'}
              variant="outline"
              fullWidth
              leftIcon={<Copy size={iconSize.sm} color={c.textPrimary} strokeWidth={ICON_STROKE_WIDTH} />}
              onPress={() => void copy()}
            />
            <AppText variant="caption" style={styles.center}>
              WhatsApp n’est pas installé ? Copiez le lien et envoyez-le par SMS.
            </AppText>
          </>
        )}
        <Button
          title={kind === 'opinion' ? 'Voir la demande' : 'Voir le partage'}
          variant="ghost"
          onPress={() => router.replace({ pathname: '/profile/partages/[id]', params: { id: result.share.id } })}
        />
      </View>
    </Card>
  );
}

function buildStyles({ colors: c }: Theme) {
  return {
    body: { alignItems: 'center', gap: spacing[3] },
    icon: {
      width: spacing[12],
      height: spacing[12],
      borderRadius: radius.full,
      backgroundColor: c.successLight,
      alignItems: 'center',
      justifyContent: 'center',
    },
    center: { textAlign: 'center' },
  } as const;
}
