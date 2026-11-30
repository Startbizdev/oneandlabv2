/** Photo d'un proche (web) : recadrage carré et compression avant envoi. Le serveur revérifie format et taille. */

export const RELATIVE_PHOTO_SIDE = 768;
export const RELATIVE_PHOTO_MAX_BYTES = 10 * 1024 * 1024;
export const RELATIVE_PHOTO_ACCEPT = 'image/jpeg,image/png,image/webp,image/heic,image/heif';

export type CropRect = { x: number; y: number; side: number };

/** Carré centré le plus grand possible dans l'image. */
export function squareCropRect(width: number, height: number): CropRect {
  const side = Math.max(1, Math.floor(Math.min(width, height)));
  return {
    x: Math.max(0, Math.floor((width - side) / 2)),
    y: Math.max(0, Math.floor((height - side) / 2)),
    side,
  };
}

export class RelativePhotoError extends Error {}

/**
 * Carré centré, côté ≤ RELATIVE_PHOTO_SIDE, JPEG (métadonnées EXIF retirées, orientation appliquée par le navigateur).
 * Une image que le navigateur ne sait pas lire (HEIC hors Safari) est refusée avec un message clair.
 */
export async function prepareRelativePhoto(file: File): Promise<Blob> {
  if (!file.type.startsWith('image/')) {
    throw new RelativePhotoError('Choisissez une image (JPEG, PNG, WebP ou HEIC).');
  }
  if (file.size > RELATIVE_PHOTO_MAX_BYTES * 3) {
    throw new RelativePhotoError('Photo trop volumineuse.');
  }
  let bitmap: ImageBitmap;
  try {
    bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
  } catch {
    throw new RelativePhotoError('Ce navigateur ne sait pas lire cette photo. Choisissez une image JPEG ou PNG.');
  }
  const crop = squareCropRect(bitmap.width, bitmap.height);
  const side = Math.min(crop.side, RELATIVE_PHOTO_SIDE);
  const canvas = document.createElement('canvas');
  canvas.width = side;
  canvas.height = side;
  const ctx = canvas.getContext('2d');
  if (!ctx) {
    bitmap.close();
    throw new RelativePhotoError('Préparation de la photo impossible.');
  }
  ctx.fillStyle = '#ffffff';
  ctx.fillRect(0, 0, side, side);
  ctx.drawImage(bitmap, crop.x, crop.y, crop.side, crop.side, 0, 0, side, side);
  bitmap.close();
  const blob = await new Promise<Blob | null>(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.85));
  if (!blob) throw new RelativePhotoError('Préparation de la photo impossible.');
  if (blob.size > RELATIVE_PHOTO_MAX_BYTES) throw new RelativePhotoError('Photo trop volumineuse (10 Mo maximum).');
  return blob;
}
