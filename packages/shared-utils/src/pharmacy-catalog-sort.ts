import { haversineKm, type GeoPoint } from './tour-geo';

/** Tri proposé à l'écran de choix : arrondissement (code postal) ou proximité (géolocalisation). */
export type PharmacyCatalogSort = 'arrondissement' | 'distance';

export type SortablePharmacy = {
  id: string;
  display_name: string;
  postal_code?: string | null;
  latitude?: number | null;
  longitude?: number | null;
  is_favorite?: boolean;
  last_ordered_at?: string | null;
};

/** Minuscules sans accents ni espaces superflus : « Pharmacie de l'Étoile » ≈ « pharmacie de l'etoile ». */
export function normalizePharmacySearch(value: string | null | undefined): string {
  return String(value ?? '')
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .toLowerCase()
    .replace(/\s+/g, ' ')
    .trim();
}

/** Recherche par nom, insensible aux accents et à la casse ; une requête vide garde tout. */
export function filterPharmaciesByName<T extends SortablePharmacy>(items: T[], query: string | null | undefined): T[] {
  const q = normalizePharmacySearch(query);
  if (!q) return items;
  return items.filter((item) => normalizePharmacySearch(item.display_name).includes(q));
}

export function pharmacyGeoPoint(item: SortablePharmacy): GeoPoint | null {
  const lat = Number(item.latitude);
  const lng = Number(item.longitude);
  if (item.latitude == null || item.longitude == null || !Number.isFinite(lat) || !Number.isFinite(lng)) return null;
  if (lat === 0 && lng === 0) return null;
  return { lat, lng };
}

/** Distance en km depuis la position de l'utilisateur, ou null sans coordonnées de part ou d'autre. */
export function pharmacyDistanceKm(item: SortablePharmacy, origin: GeoPoint | null | undefined): number | null {
  const point = pharmacyGeoPoint(item);
  if (!point || !origin) return null;
  return haversineKm(origin, point);
}

/** Dernière pharmacie où l'utilisateur a commandé (la plus récente), parmi la liste proposée. */
export function lastUsedPharmacyId(items: SortablePharmacy[]): string | null {
  let best: SortablePharmacy | null = null;
  for (const item of items) {
    if (!item.last_ordered_at) continue;
    if (!best || String(item.last_ordered_at) > String(best.last_ordered_at)) best = item;
  }
  return best?.id ?? null;
}

export type PharmacyCatalogSortOptions = {
  sort: PharmacyCatalogSort;
  /** Position de l'utilisateur ; absente (permission refusée), le tri par proximité se replie sur l'arrondissement. */
  origin?: GeoPoint | null;
  /** Code postal de référence (adresse du patient) : son arrondissement passe en premier. */
  postalCode?: string | null;
};

/** Tri effectivement appliqué : la proximité sans position retombe sur l'arrondissement. */
export function effectivePharmacySort(options: PharmacyCatalogSortOptions): PharmacyCatalogSort {
  return options.sort === 'distance' && options.origin ? 'distance' : 'arrondissement';
}

/**
 * Favoris d'abord, puis la dernière pharmacie utilisée, puis selon le tri choisi ;
 * le nom (ordre français) départage. Ne modifie pas le tableau reçu.
 */
export function sortPharmacyCatalog<T extends SortablePharmacy>(items: T[], options: PharmacyCatalogSortOptions): T[] {
  const sort = effectivePharmacySort(options);
  const lastUsed = lastUsedPharmacyId(items);
  const refPostal = String(options.postalCode ?? '').trim();
  const postal = (item: T) => String(item.postal_code ?? '').trim();
  const byName = (a: T, b: T) => a.display_name.localeCompare(b.display_name, 'fr', { sensitivity: 'base' });

  return [...items].sort((a, b) => {
    const fav = Number(!a.is_favorite) - Number(!b.is_favorite);
    if (fav !== 0) return fav;
    const recent = Number(a.id !== lastUsed) - Number(b.id !== lastUsed);
    if (recent !== 0) return recent;
    if (sort === 'distance') {
      const da = pharmacyDistanceKm(a, options.origin);
      const db = pharmacyDistanceKm(b, options.origin);
      if (da !== db) {
        if (da == null) return 1;
        if (db == null) return -1;
        return da - db;
      }
      return byName(a, b);
    }
    const pa = postal(a);
    const pb = postal(b);
    if (refPostal) {
      const same = Number(pa !== refPostal) - Number(pb !== refPostal);
      if (same !== 0) return same;
    }
    if (pa !== pb) {
      if (!pa) return 1;
      if (!pb) return -1;
      return pa.localeCompare(pb);
    }
    return byName(a, b);
  });
}

/** « 750 m » / « 2,4 km » pour l'affichage d'une distance. */
export function formatPharmacyDistance(km: number | null | undefined): string | null {
  if (km == null || !Number.isFinite(km)) return null;
  if (km < 1) return `${Math.max(50, Math.round((km * 1000) / 50) * 50)} m`;
  return `${km.toLocaleString('fr-FR', { maximumFractionDigits: 1 })} km`;
}
