import {
  isImageFileName,
  isPdfFileName,
  kindFromHeadBytes,
  resolveDocumentPreviewKind,
} from '../downloads/document-file-kind';

const bytes = (...values: (number | string)[]) =>
  Uint8Array.from(values.flatMap((v) => (typeof v === 'string' ? Array.from(v, (ch) => ch.charCodeAt(0)) : [v])));

describe('document-file-kind', () => {
  describe('kindFromHeadBytes', () => {
    it('reconnaît un PDF sans extension à sa signature', () => {
      expect(kindFromHeadBytes(bytes('%PDF-1.7', 0x0a, 0x25, 0xe2))).toBe('pdf');
    });

    it('reconnaît les images courantes', () => {
      expect(kindFromHeadBytes(bytes(0xff, 0xd8, 0xff, 0xe0))).toBe('image');
      expect(kindFromHeadBytes(bytes(0x89, 'PNG', 0x0d, 0x0a))).toBe('image');
      expect(kindFromHeadBytes(bytes('RIFF', 0, 0, 0, 0, 'WEBP'))).toBe('image');
      expect(kindFromHeadBytes(bytes(0, 0, 0, 0x18, 'ftypheic'))).toBe('image');
    });

    it('ne devine pas un format inconnu', () => {
      expect(kindFromHeadBytes(bytes('PK', 3, 4, 0, 0))).toBeNull();
    });
  });

  describe('isPdfFileName', () => {
    it('detects pdf extension case-insensitively', () => {
      expect(isPdfFileName('ordonnance.PDF')).toBe(true);
      expect(isPdfFileName('scan.pdf')).toBe(true);
    });

    it('rejects non-pdf names', () => {
      expect(isPdfFileName('photo.jpg')).toBe(false);
      expect(isPdfFileName(null)).toBe(false);
    });
  });

  describe('isImageFileName', () => {
    it('accepts common image extensions', () => {
      expect(isImageFileName('a.jpeg')).toBe(true);
      expect(isImageFileName('b.PNG')).toBe(true);
      expect(isImageFileName('c.heic')).toBe(true);
    });

    it('rejects pdf and empty', () => {
      expect(isImageFileName('doc.pdf')).toBe(false);
      expect(isImageFileName(undefined)).toBe(false);
    });
  });

  describe('resolveDocumentPreviewKind', () => {
    it('prefers pdf over default image', () => {
      expect(resolveDocumentPreviewKind('x.pdf')).toBe('pdf');
    });

    it('defaults to image for non-pdf', () => {
      expect(resolveDocumentPreviewKind('x.webp')).toBe('image');
    });
  });
});
