import { describe, expect, it } from 'vitest';
import { RELATIVE_PHOTO_ACCEPT, squareCropRect } from '~/utils/relative-photo';

describe('photo d’un proche (web)', () => {
  it('recadre un carré centré', () => {
    expect(squareCropRect(4032, 3024)).toEqual({ x: 504, y: 0, side: 3024 });
    expect(squareCropRect(1080, 1920)).toEqual({ x: 0, y: 420, side: 1080 });
    expect(squareCropRect(500, 500)).toEqual({ x: 0, y: 0, side: 500 });
  });

  it('propose les formats acceptés par le serveur', () => {
    expect(RELATIVE_PHOTO_ACCEPT.split(',')).toEqual(['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif']);
  });
});
