import * as FileSystem from 'expo-file-system/legacy';

export type DocumentPreviewKind = 'pdf' | 'image';

export function isPdfFileName(fileName?: string | null): boolean {
  return String(fileName ?? '')
    .toLowerCase()
    .endsWith('.pdf');
}

export function isImageFileName(fileName?: string | null): boolean {
  const lower = String(fileName ?? '').toLowerCase();
  return /\.(jpe?g|png|webp|heic|heif|gif)$/.test(lower);
}

export function resolveDocumentPreviewKind(fileName?: string | null): DocumentPreviewKind {
  if (isPdfFileName(fileName)) return 'pdf';
  return 'image';
}

/** Signature des premiers octets : `%PDF` ou une image connue (JPEG, PNG, GIF, WebP, HEIC). */
export function kindFromHeadBytes(bytes: Uint8Array): DocumentPreviewKind | null {
  const ascii = (from: number, to: number) => String.fromCharCode(...Array.from(bytes.slice(from, to)));
  if (ascii(0, 4) === '%PDF') return 'pdf';
  if (bytes[0] === 0xff && bytes[1] === 0xd8) return 'image';
  if (bytes[0] === 0x89 && ascii(1, 4) === 'PNG') return 'image';
  if (ascii(0, 3) === 'GIF') return 'image';
  if (ascii(0, 4) === 'RIFF' && ascii(8, 12) === 'WEBP') return 'image';
  if (ascii(4, 8) === 'ftyp') return 'image';
  return null;
}

async function readHeadBytes(uri: string, length = 12): Promise<Uint8Array> {
  const b64 = await FileSystem.readAsStringAsync(uri, {
    encoding: FileSystem.EncodingType.Base64,
    position: 0,
    length,
  });
  const bin = atob(b64);
  return Uint8Array.from(bin, (ch) => ch.charCodeAt(0));
}

/**
 * Nature réelle d'un fichier local : l'extension du nom s'il en a une, sinon le contenu
 * (un PDF nommé sans `.pdf` ne doit pas partir dans la visionneuse photo).
 */
export async function detectLocalFileKind(
  localUri: string,
  fileName?: string | null,
): Promise<DocumentPreviewKind | null> {
  if (isPdfFileName(fileName) || isPdfFileName(localUri)) return 'pdf';
  if (isImageFileName(fileName) || isImageFileName(localUri)) return 'image';
  try {
    return kindFromHeadBytes(await readHeadBytes(localUri));
  } catch {
    return null;
  }
}
