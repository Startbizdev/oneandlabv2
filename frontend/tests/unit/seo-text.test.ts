import { describe, expect, it } from 'vitest';
import { absoluteShareImage, cityFromLocation, cleanMetaText, publicAreaLabel } from '~/utils/seoText';

describe('textes SEO des fiches publiques', () => {
  it('ne garde que la ville, jamais la rue', () => {
    expect(cityFromLocation('48 Avenue fournacle 13013 Marseille')).toBe('Marseille');
    expect(cityFromLocation('3 Avenue des Goums, 13400 Aubagne, France')).toBe('Aubagne');
    expect(cityFromLocation('aix-en-provence')).toBe('Aix-en-Provence');
    expect(cityFromLocation('France')).toBe('');
    expect(cityFromLocation('1 Rue martiny')).toBe('');
  });

  it('zone publique : arrondissement ou code postal + ville', () => {
    expect(publicAreaLabel('48 Avenue fournacle 13013 Marseille')).toBe('Marseille 13e');
    expect(publicAreaLabel('3 Avenue des Goums, 13400 Aubagne, France')).toBe('13400 Aubagne');
    expect(publicAreaLabel('France')).toBe('');
    expect(publicAreaLabel('1 Rue martiny')).toBe('');
  });

  it('nettoie les descriptions', () => {
    expect(cleanMetaText('Bonjour 👋\n\nJe suis   infirmière')).toBe('Bonjour Je suis infirmière');
    const long = 'mot '.repeat(60);
    const out = cleanMetaText(long, 50);
    expect(out.length).toBeLessThanOrEqual(50);
    expect(out.endsWith('…')).toBe(true);
  });

  it('image de partage toujours absolue', () => {
    expect(absoluteShareImage('data:image/jpeg;base64,xx', 'https://cary.bio')).toBe('https://cary.bio/images/og-cary.jpg');
    expect(absoluteShareImage('/images/a.png', 'https://cary.bio/')).toBe('https://cary.bio/images/a.png');
    expect(absoluteShareImage('https://cdn.x/a.jpg', 'https://cary.bio')).toBe('https://cdn.x/a.jpg');
  });
});
