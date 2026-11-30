import { ImageManipulator, SaveFormat } from 'expo-image-manipulator';
import * as ImagePicker from 'expo-image-picker';
import { RELATIVE_PHOTO_JPEG_QUALITY, RELATIVE_PHOTO_SIDE, squareCropRect } from './relative-photo-helpers';

export type RelativePhotoSource = 'camera' | 'library';

export type PreparedRelativePhoto = { uri: string; fileName: string; mimeType: 'image/jpeg' };

/** Carré centré, réduit à RELATIVE_PHOTO_SIDE px, réencodé en JPEG (HEIC et photos lourdes compris, EXIF retiré). */
async function prepare(asset: ImagePicker.ImagePickerAsset): Promise<PreparedRelativePhoto> {
  const context = ImageManipulator.manipulate(asset.uri);
  let image = await context.renderAsync();
  const crop = squareCropRect(image.width || asset.width, image.height || asset.height);
  context.crop(crop);
  if (crop.width > RELATIVE_PHOTO_SIDE) {
    context.resize({ width: RELATIVE_PHOTO_SIDE, height: RELATIVE_PHOTO_SIDE });
  }
  image = await context.renderAsync();
  const saved = await image.saveAsync({ compress: RELATIVE_PHOTO_JPEG_QUALITY, format: SaveFormat.JPEG });
  return { uri: saved.uri, fileName: `proche-${Date.now()}.jpg`, mimeType: 'image/jpeg' };
}

const PICKER_OPTIONS: ImagePicker.ImagePickerOptions = {
  mediaTypes: ['images'],
  allowsEditing: true,
  aspect: [1, 1],
  quality: 1,
  exif: false,
};

/**
 * Photo d'un proche depuis l'appareil photo ou la galerie, recadrée en carré.
 * null si l'utilisateur annule ; erreur PERMISSION_CAMERA / PERMISSION_LIBRARY si l'accès est refusé.
 */
export async function pickRelativePhoto(source: RelativePhotoSource): Promise<PreparedRelativePhoto | null> {
  if (source === 'camera') {
    const perm = await ImagePicker.requestCameraPermissionsAsync();
    if (!perm.granted) throw new Error('PERMISSION_CAMERA');
  } else {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) throw new Error('PERMISSION_LIBRARY');
  }
  const res =
    source === 'camera'
      ? await ImagePicker.launchCameraAsync(PICKER_OPTIONS)
      : await ImagePicker.launchImageLibraryAsync(PICKER_OPTIONS);
  const asset = res.canceled ? undefined : res.assets[0];
  if (!asset?.uri) return null;
  return prepare(asset);
}

export function relativePhotoErrorMessage(err: unknown): string {
  const code = err instanceof Error ? err.message : '';
  if (code === 'PERMISSION_CAMERA') {
    return 'Accès à l’appareil photo refusé. Autorisez-le dans les réglages du téléphone pour prendre une photo.';
  }
  if (code === 'PERMISSION_LIBRARY') {
    return 'Accès aux photos refusé. Autorisez-le dans les réglages du téléphone pour choisir une photo.';
  }
  return 'Impossible de préparer cette photo. Réessayez ou choisissez-en une autre.';
}
