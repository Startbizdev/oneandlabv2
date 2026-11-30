import { relativePhotoCacheFileName, relativePhotoCachePrefix, squareCropRect } from '../relative-photo-helpers';

const ID = '3f2b8c1e-9a4d-4e6f-8b7a-1c2d3e4f5a6b';

describe('squareCropRect', () => {
  it('centre le carré dans une photo paysage ou portrait', () => {
    expect(squareCropRect(4032, 3024)).toEqual({ originX: 504, originY: 0, width: 3024, height: 3024 });
    expect(squareCropRect(1080, 1920)).toEqual({ originX: 0, originY: 420, width: 1080, height: 1080 });
  });

  it('garde une photo déjà carrée et ne descend jamais sous 1 px', () => {
    expect(squareCropRect(800, 800)).toEqual({ originX: 0, originY: 0, width: 800, height: 800 });
    expect(squareCropRect(0, 0).width).toBe(1);
  });
});

describe('relativePhotoCacheFileName', () => {
  it('dérive un fichier par proche et par version de photo', () => {
    const name = relativePhotoCacheFileName(`/patient-relatives/${ID}/photo?v=a1b2c3d4e5f6`);
    expect(name).toBe(`relative-photo-${ID}-a1b2c3d4e5f6.jpg`);
    expect(name?.startsWith(relativePhotoCachePrefix(ID))).toBe(true);
    expect(relativePhotoCacheFileName(`/patient-relatives/${ID}/photo?v=ffffff000000`)).not.toBe(name);
  });

  it('refuse tout autre chemin (pas d’écriture hors du préfixe du cache)', () => {
    expect(relativePhotoCacheFileName(null)).toBeNull();
    expect(relativePhotoCacheFileName('')).toBeNull();
    expect(relativePhotoCacheFileName('/medical-documents/x/download')).toBeNull();
    expect(relativePhotoCacheFileName('/patient-relatives/../photo?v=1')).toBeNull();
    expect(relativePhotoCacheFileName('/patient-relatives/a%2F..%2Fb/photo?v=1')).toBe('relative-photo-ab-1.jpg');
  });
});
