/** Côté (px) de la photo envoyée : net sur l'avatar le plus grand (3x), quelques dizaines de Ko en JPEG. */
export const RELATIVE_PHOTO_SIDE = 768;
export const RELATIVE_PHOTO_JPEG_QUALITY = 0.8;

export type CropRect = { originX: number; originY: number; width: number; height: number };

/** Carré centré le plus grand possible dans une image (le recadrage du sélecteur n'est pas toujours carré). */
export function squareCropRect(width: number, height: number): CropRect {
  const side = Math.max(1, Math.floor(Math.min(width, height)));
  return {
    originX: Math.max(0, Math.floor((width - side) / 2)),
    originY: Math.max(0, Math.floor((height - side) / 2)),
    width: side,
    height: side,
  };
}

const CACHE_PREFIX = 'relative-photo-';

function safeSegment(value: string): string {
  return value.replace(/[^A-Za-z0-9-]/g, '').slice(0, 64);
}

/** Préfixe des fichiers en cache d'un proche (purge au remplacement ou au retrait de la photo). */
export function relativePhotoCachePrefix(relativeId: string): string {
  return `${CACHE_PREFIX}${safeSegment(relativeId)}-`;
}

/**
 * Nom du fichier en cache pour `photo_api_path` (`/patient-relatives/{id}/photo?v={empreinte}`) :
 * une nouvelle photo change l'empreinte, donc le fichier. null si le chemin n'est pas celui d'une photo de proche.
 */
export function relativePhotoCacheFileName(photoApiPath: string | null | undefined): string | null {
  const match = /^\/patient-relatives\/([^/?#]+)\/photo(?:\?v=([A-Za-z0-9]+))?$/.exec(photoApiPath?.trim() ?? '');
  if (!match) return null;
  const id = safeSegment(decodeURIComponent(match[1]));
  if (!id) return null;
  return `${relativePhotoCachePrefix(id)}${safeSegment(match[2] ?? 'latest') || 'latest'}.jpg`;
}
