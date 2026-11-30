import * as FileSystem from 'expo-file-system/legacy';
import { getApiBase } from '@/config/env';
import { getAuthToken } from '@/lib/auth-token';
import { relativePhotoCacheFileName, relativePhotoCachePrefix } from './relative-photo-helpers';

function cacheDir(): string | null {
  return FileSystem.cacheDirectory ?? null;
}

/**
 * Photo d'un proche (servie avec authentification) copiée dans le cache de l'app pour l'affichage.
 * Renvoie l'URI locale, ou null (photo absente, réseau) : l'avatar dessiné s'affiche alors.
 */
export async function loadRelativePhotoLocalUri(photoApiPath: string): Promise<string | null> {
  const dir = cacheDir();
  const fileName = relativePhotoCacheFileName(photoApiPath);
  if (!dir || !fileName) return null;
  const dest = `${dir}${fileName}`;

  const cached = await FileSystem.getInfoAsync(dest);
  if (cached.exists && cached.size > 0) return dest;

  const token = getAuthToken();
  try {
    const result = await FileSystem.downloadAsync(`${getApiBase()}${photoApiPath}`, dest, {
      headers: token ? { Authorization: `Bearer ${token}` } : {},
    });
    if (result.status >= 200 && result.status < 300) {
      const saved = await FileSystem.getInfoAsync(dest);
      if (saved.exists && saved.size > 0) return dest;
    }
  } catch (error) {
    console.warn('[relative-photo] téléchargement impossible', error);
  }
  await FileSystem.deleteAsync(dest, { idempotent: true });
  return null;
}

/** Retire du cache les photos d'un proche (remplacée ou supprimée) : rien ne reste sur l'appareil. */
export async function clearRelativePhotoCache(relativeId: string): Promise<void> {
  const dir = cacheDir();
  if (!dir) return;
  const prefix = relativePhotoCachePrefix(relativeId);
  try {
    const names = await FileSystem.readDirectoryAsync(dir);
    await Promise.all(
      names
        .filter((name) => name.startsWith(prefix))
        .map((name) => FileSystem.deleteAsync(`${dir}${name}`, { idempotent: true })),
    );
  } catch (error) {
    console.warn('[relative-photo] nettoyage du cache impossible', error);
  }
}
