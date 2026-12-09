import { carouselItemWidth } from '../components/PatientServiceTiles';

jest.mock('expo-router', () => ({ useRouter: () => ({ push: jest.fn() }) }));
jest.mock('expo-haptics', () => ({ impactAsync: jest.fn(), ImpactFeedbackStyle: { Light: 'light' } }));

/** Bord gauche du carrousel jusqu'au premier cercle (voir START dans le composant). */
const START = 8;
const GAP = 4;

describe('carrousel des services', () => {
  it.each([320, 360, 375, 393, 411, 430, 600])('coupe la dernière tuile visible en son milieu (écran de %i)', (width) => {
    const item = carouselItemWidth(width, 8);
    const whole = Math.round((width - START - item / 2) / (item + GAP));
    expect(START + whole * (item + GAP) + item / 2).toBeCloseTo(width, 5);
    expect(item).toBeGreaterThan(70);
    expect(item).toBeLessThan(110);
  });

  it('garde la largeur normale quand tous les services tiennent (tablette)', () => {
    expect(carouselItemWidth(768, 8)).toBe(84);
    expect(carouselItemWidth(1024, 8)).toBe(84);
  });
});
