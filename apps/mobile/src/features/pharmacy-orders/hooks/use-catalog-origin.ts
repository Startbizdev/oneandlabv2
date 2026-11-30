import { useCallback, useState } from 'react';
import * as Location from 'expo-location';
import type { GeoPoint } from '@oneandlab/shared-utils';

export type CatalogOriginStatus = 'idle' | 'loading' | 'granted' | 'denied' | 'unavailable';

/** Au-delà, sans fix GPS (intérieur, GPS coupé), on n'attend plus : repli sur le tri par arrondissement. */
const POSITION_TIMEOUT_MS = 10_000;
/** Une position connue de moins de 10 min suffit pour trier des pharmacies. */
const LAST_KNOWN_MAX_AGE_MS = 10 * 60_000;

function withTimeout<T>(promise: Promise<T>, ms: number): Promise<T | null> {
  return new Promise((resolve) => {
    const timer = setTimeout(() => resolve(null), ms);
    promise.then(
      (value) => {
        clearTimeout(timer);
        resolve(value);
      },
      () => {
        clearTimeout(timer);
        resolve(null);
      },
    );
  });
}

/**
 * Position de l'utilisateur pour trier les pharmacies par proximité, demandée seulement quand il choisit ce tri.
 * Refus, échec ou délai dépassé : `origin` reste null et l'écran se replie sur le tri par arrondissement.
 */
export function useCatalogOrigin() {
  const [origin, setOrigin] = useState<GeoPoint | null>(null);
  const [status, setStatus] = useState<CatalogOriginStatus>('idle');

  const request = useCallback(async (): Promise<GeoPoint | null> => {
    setStatus('loading');
    try {
      const perm = await Location.requestForegroundPermissionsAsync();
      if (perm.status !== 'granted') {
        setStatus('denied');
        return null;
      }
      const pos =
        (await Location.getLastKnownPositionAsync({ maxAge: LAST_KNOWN_MAX_AGE_MS }).catch(() => null)) ??
        (await withTimeout(
          Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced }),
          POSITION_TIMEOUT_MS,
        ));
      if (!pos) {
        setStatus('unavailable');
        return null;
      }
      const point = { lat: pos.coords.latitude, lng: pos.coords.longitude };
      setOrigin(point);
      setStatus('granted');
      return point;
    } catch {
      setStatus('unavailable');
      return null;
    }
  }, []);

  return { origin, status, request };
}
