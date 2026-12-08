import { useEffect, useRef, useState } from 'react';
import { View } from 'react-native';
import { useRouter } from 'expo-router';
import { useQueryClient } from '@tanstack/react-query';
import { Link2Off } from 'lucide-react-native';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/EmptyState';
import { getRoleHome } from '@/features/auth/hooks/use-auth-guard';
import { DeepLinkLoadingView } from '@/features/navigation/components/DeepLinkLoadingView';
import { patientShareLinkHref, usePendingDeepLinkStore } from '@/features/navigation/store/pending-deep-link-store';
import { useAuthStore, isMobileRole } from '@/store/auth-store';
import { spacing, useStyles, type Theme } from '@/theme';
import { openPatientShareLink, patientShareQueryKey, shareClosedReason, type ShareClosedReason } from '../api/patient-share.service';
import { SHARE_CLOSED_COPY } from '../utils/share-labels';

const PRO_ROLES = new Set(['nurse', 'pro', 'preleveur']);

/**
 * `https://cary.bio/p/fiche/{token}` et `/p/avis/{token}` : sans session, le lien est mémorisé et rejoué
 * après connexion ; connecté en professionnel, le lien est ouvert (rattaché à ce compte) puis le contenu s'affiche.
 */
export function PatientShareLinkScreen({ kind, token }: { kind: 'record' | 'opinion'; token: string }) {
  const router = useRouter();
  const queryClient = useQueryClient();
  const styles = useStyles(buildStyles);
  const isHydrated = useAuthStore((s) => s.isHydrated);
  const sessionToken = useAuthStore((s) => s.token);
  const role = useAuthStore((s) => s.user?.role);
  const startedRef = useRef(false);
  const [closed, setClosed] = useState<ShareClosedReason | null>(null);
  const [attempt, setAttempt] = useState(0);
  const [networkError, setNetworkError] = useState(false);

  useEffect(() => {
    if (!isHydrated || startedRef.current) return;
    const shareToken = token.trim();
    if (!sessionToken) {
      if (shareToken) usePendingDeepLinkStore.getState().remember(patientShareLinkHref(kind, shareToken));
      return;
    }
    if (!role || !isMobileRole(role)) return;
    startedRef.current = true;
    if (!shareToken) {
      setClosed('invalid');
      return;
    }
    if (!PRO_ROLES.has(role)) {
      setClosed('patient');
      return;
    }
    void (async () => {
      try {
        const content = await openPatientShareLink(shareToken);
        queryClient.setQueryData(patientShareQueryKey(content.share.id), content);
        router.replace({ pathname: '/profile/partages/[id]', params: { id: content.share.id } });
      } catch (error) {
        const reason = shareClosedReason(error);
        if (reason) setClosed(reason);
        else {
          startedRef.current = false;
          setNetworkError(true);
        }
      }
    })();
  }, [attempt, isHydrated, kind, queryClient, role, router, sessionToken, token]);

  if (closed || networkError) {
    const copy = closed
      ? SHARE_CLOSED_COPY[closed]
      : { title: 'Connexion impossible', description: 'Vérifiez votre connexion puis réessayez.' };
    return (
      <View style={styles.root}>
        <EmptyState
          Icon={Link2Off}
          title={copy.title}
          description={copy.description}
          actionLabel={networkError ? 'Réessayer' : undefined}
          onAction={
            networkError
              ? () => {
                  setNetworkError(false);
                  setAttempt((n) => n + 1);
                }
              : undefined
          }
        />
        {role ? <Button title="Retour à l’accueil" variant="ghost" onPress={() => router.replace(getRoleHome(role))} /> : null}
      </View>
    );
  }

  return <DeepLinkLoadingView label={kind === 'opinion' ? 'Ouverture de la demande d’avis…' : 'Ouverture de la fiche…'} />;
}

function buildStyles({ colors: c }: Theme) {
  return {
    root: { flex: 1, justifyContent: 'center', padding: spacing[4], gap: spacing[3], backgroundColor: c.background },
  } as const;
}
