import type { ReactNode } from 'react';
import { useState } from 'react';
import { View } from 'react-native';
import * as Clipboard from 'expo-clipboard';
import { useRouter } from 'expo-router';
import { Check, Copy } from 'lucide-react-native';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { getWebAppBase } from '@/config/env';
import { AppText, iconSize, ICON_STROKE_WIDTH, radius, spacing, useStyles, type Theme } from '@/theme';
import { useAppColors } from '@/theme/use-app-colors';
import type { CreatedShare } from '../api/opinion-request.service';
import { shareRecipientName } from '../utils/share-labels';

type Props = {
  result: CreatedShare;
  kind: 'record' | 'opinion';
  /** Bouton d'envoi (WhatsApp) sous le lien. */
  renderSend?: (url: string) => ReactNode;
};

/** Confirmation après création : notification dans Cary, ou lien personnel à transmettre. */
export function PatientShareSentCard({ result, kind, renderSend }: Props) {
  const styles = useStyles(buildStyles);
  const c = useAppColors();
  const router = useRouter();
  const [copied, setCopied] = useState(false);
  const recipient = shareRecipientName(result.share);
  const url = result.path ? `${getWebAppBase()}${result.path}` : '';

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
          </>
        ) : (
          <>
            <AppText variant="headline">Lien personnel créé</AppText>
            <AppText variant="secondary" style={styles.center}>
              Envoyez-le à {recipient}. Il est valable 7 jours et s’ouvre après connexion.
            </AppText>
            {url ? renderSend?.(url) : null}
            <Button
              title={copied ? 'Lien copié' : 'Copier le lien'}
              variant="outline"
              fullWidth
              leftIcon={<Copy size={iconSize.sm} color={c.textPrimary} strokeWidth={ICON_STROKE_WIDTH} />}
              onPress={() => void copy()}
            />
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
