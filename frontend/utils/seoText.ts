import { addressAreaLabel } from '@oneandlab/shared-utils';

/**
 * Textes SEO des fiches publiques : ville seule (jamais d'adresse postale), descriptions propres.
 */

const STREET_WORDS = /\b(rue|avenue|av\.?|bd|boulevard|chemin|ch\.?|all[ée]e|impasse|place|route|quai|cours|traverse|lotissement|r[ée]sidence|b[aâ]t(?:iment)?|appartement|apt)\b/i;

const SMALL_WORDS = new Set(['de', 'du', 'des', 'la', 'le', 'les', 'en', 'sur', 'sous', 'et', 'aux', 'au', 'lès', 'lez']);

/** « aix-en-provence » → « Aix-en-Provence », « PLAN-DE-CUQUES » → « Plan-de-Cuques ». */
function capitalizeCity(value: string): string {
  return value
    .toLowerCase()
    .split(/([\s'-])/)
    .map((part, i) => (i > 0 && SMALL_WORDS.has(part) ? part : part.charAt(0).toUpperCase() + part.slice(1)))
    .join('');
}

/**
 * « 48 Avenue fournacle 13013 Marseille », « 13013 Marseille, France » ou « Marseille » → « Marseille ».
 * Renvoie '' si aucune ville fiable (ex. « France » seul, adresse sans code postal).
 */
export function cityFromLocation(raw: unknown): string {
  if (typeof raw !== 'string') return '';
  const text = raw.replace(/\s+/g, ' ').trim();
  if (!text) return '';
  const withPostcode = text.match(/\b\d{5}\s+([A-Za-zÀ-ÿ' -]+?)\s*(?:,|$|\bcedex\b)/i);
  if (withPostcode?.[1]) {
    const city = withPostcode[1].trim();
    return city.toLowerCase() === 'france' ? '' : capitalizeCity(city);
  }
  const parts = text.split(',').map((p) => p.trim()).filter((p) => p && p.toLowerCase() !== 'france');
  const candidate = parts.find((p) => !/^\d/.test(p) && !STREET_WORDS.test(p)) ?? '';
  if (!candidate || candidate.length > 40) return '';
  return candidate === candidate.toLowerCase() || candidate === candidate.toUpperCase() ? capitalizeCity(candidate) : candidate;
}

/** Texte de meta description : sans emojis ni retours à la ligne, coupé au mot avec « … ». */
export function cleanMetaText(raw: unknown, max = 155): string {
  if (typeof raw !== 'string') return '';
  const text = raw
    .replace(/[\p{Extended_Pictographic}\u{FE0F}\u{200D}]/gu, '')
    .replace(/\s+/g, ' ')
    .trim();
  if (text.length <= max) return text;
  const cut = text.slice(0, max - 1);
  const lastSpace = cut.lastIndexOf(' ');
  return `${(lastSpace > max * 0.6 ? cut.slice(0, lastSpace) : cut).replace(/[\s,.;:!?-]+$/, '')}…`;
}

/** URL absolue d'image de partage : jamais de data URI ni de chemin relatif. */
export function absoluteShareImage(url: unknown, origin: string, fallbackPath = '/images/og-cary.jpg'): string {
  const base = origin.replace(/\/$/, '');
  if (typeof url === 'string') {
    const u = url.trim();
    if (/^https?:\/\//.test(u)) return u;
    if (u.startsWith('/') && !u.startsWith('//')) return `${base}${u}`;
  }
  return `${base}${fallbackPath}`;
}

/**
 * Zone affichée publiquement : arrondissement (« Marseille 13e ») ou « 13400 Aubagne », jamais la rue.
 * S'appuie sur addressAreaLabel (shared-utils) et se rabat sur la ville seule si le texte ressemble à une rue.
 */
export function publicAreaLabel(raw: unknown): string {
  if (typeof raw !== 'string' || !raw.trim()) return '';
  const area = addressAreaLabel(raw);
  const looksLikeStreet = STREET_WORDS.test(area) || /^\d{1,4}\b(?!\d)/.test(area.replace(/^\d{5}\b/, ''));
  if (area && !looksLikeStreet && area.toLowerCase() !== 'france') return area;
  return cityFromLocation(raw);
}

/** « aix-en-provence » → « Aix-en-Provence » (H1 et titres des pages ville). */
export function cityLabelFromSlug(slug: unknown): string {
  if (typeof slug !== 'string' || !slug.trim()) return ''
  return capitalizeCity(slug.trim())
}
