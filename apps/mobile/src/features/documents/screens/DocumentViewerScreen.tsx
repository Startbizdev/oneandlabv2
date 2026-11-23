import { useState } from 'react';
import { ActivityIndicator, StyleSheet, View } from 'react-native';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { WebView } from 'react-native-webview';
import { Share, X } from 'lucide-react-native';
import { ErrorState } from '@/components/ui/ErrorState';
import { IconActionButton } from '@/components/ui/IconActionButton';
import { StackChromeScreen } from '@/navigation/StackChromeScreen';
import { exportLocalFile } from '@/lib/downloads/open-local-file';
import { useToast } from '@/providers/ToastProvider';
import { ICON_STROKE_WIDTH, iconSize, useStyles, type Theme } from '@/theme';
import { useAppColors } from '@/theme/use-app-colors';

/** Dossier du fichier : WKWebView n'a le droit de lire que sous ce chemin. */
function parentDirectory(uri: string): string {
  const cut = uri.lastIndexOf('/');
  return cut > 0 ? uri.slice(0, cut + 1) : uri;
}

/**
 * Visionneuse plein écran (iOS) d'un fichier déjà téléchargé : PDF (pages, défilement, zoom)
 * ou image (zoom au pincement). Enregistrer / partager passe par la feuille système.
 */
export function DocumentViewerScreen() {
  const c = useAppColors();
  const styles = useStyles(buildStyles);
  const router = useRouter();
  const { show: toast } = useToast();
  const { uri = '', name = '', kind } = useLocalSearchParams<{ uri?: string; name?: string; kind?: string }>();
  const [loading, setLoading] = useState(true);
  const [failed, setFailed] = useState(false);
  const [exportBusy, setExportBusy] = useState(false);

  const title = kind === 'pdf' ? 'Document PDF' : 'Document';
  const close = () => {
    if (router.canGoBack()) router.back();
  };

  const handleExport = async () => {
    if (!uri || exportBusy) return;
    setExportBusy(true);
    const res = await exportLocalFile(uri, name || undefined);
    setExportBusy(false);
    if (!res.ok) toast(res.error ?? 'Enregistrement impossible', { type: 'error' });
  };

  return (
    <StackChromeScreen
      title={title}
      headerLeft={
        <IconActionButton label="Fermer le document" onPress={close} variant="muted" backgroundColor={c.surfaceAlt}>
          <X size={iconSize.sm} color={c.textSecondary} strokeWidth={ICON_STROKE_WIDTH} />
        </IconActionButton>
      }
      headerRight={
        uri ? (
          <IconActionButton
            label="Enregistrer ou partager le document"
            onPress={() => void handleExport()}
            loading={exportBusy}
            disabled={exportBusy}
            variant="secondary"
            backgroundColor={c.primaryLight}
          >
            <Share size={iconSize.sm} color={c.primary} strokeWidth={ICON_STROKE_WIDTH} />
          </IconActionButton>
        ) : null
      }
    >
      <View style={styles.container}>
        {!uri || failed ? (
          <ErrorState
            title="Document illisible"
            error={new Error('Le fichier ne peut pas être affiché. Utilisez « Enregistrer » pour l’ouvrir ailleurs.')}
            onRetry={uri ? () => setFailed(false) : undefined}
          />
        ) : (
          <>
            <WebView
              source={{ uri }}
              style={styles.webview}
              originWhitelist={['*']}
              allowFileAccess
              allowingReadAccessToURL={parentDirectory(uri)}
              scalesPageToFit
              onLoadStart={() => setLoading(true)}
              onLoadEnd={() => setLoading(false)}
              onError={() => setFailed(true)}
            />
            {loading ? (
              <View style={styles.loader} accessibilityLabel="Ouverture du document">
                <ActivityIndicator size="large" color={c.primary} />
              </View>
            ) : null}
          </>
        )}
      </View>
    </StackChromeScreen>
  );
}

function buildStyles({ colors: c }: Theme) {
  return {
    container: { minWidth: 0, flex: 1, backgroundColor: c.background },
    webview: { minWidth: 0, flex: 1, backgroundColor: c.background },
    loader: {
      ...StyleSheet.absoluteFillObject,
      alignItems: 'center' as const,
      justifyContent: 'center' as const,
      backgroundColor: c.background,
    },
  };
}
