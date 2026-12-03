import { useCallback, useRef } from 'react';
import { useFocusEffect } from 'expo-router';

/**
 * Retour sur un écran déjà ouvert (retour arrière, changement d'onglet) : relit ses données,
 * même « fraîches » au sens du cache. Le premier affichage charge déjà tout seul.
 */
export function useRefetchOnScreenRefocus(refetch: () => unknown): void {
  const seen = useRef(false);
  const refetchRef = useRef(refetch);
  refetchRef.current = refetch;
  useFocusEffect(
    useCallback(() => {
      if (seen.current) void refetchRef.current();
      seen.current = true;
      return undefined;
    }, []),
  );
}
