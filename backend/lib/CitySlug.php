<?php

declare(strict_types=1);

/**
 * Normalisation de noms de villes en slugs SEO (ex. « Saint-Étienne » → « saint-etienne »).
 */
final class CitySlug
{
    public static function from(string $city): string
    {
        $s = trim($city);
        if ($s === '') {
            return '';
        }

        $s = mb_strtolower($s, 'UTF-8');
        if (function_exists('transliterator_transliterate')) {
            $transliterated = transliterator_transliterate('Any-Latin; Latin-ASCII', $s);
            if (is_string($transliterated) && $transliterated !== '') {
                $s = $transliterated;
            }
        } else {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
            if (is_string($converted) && $converted !== '') {
                $s = $converted;
            }
        }

        $s = strtolower($s);
        $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
        $s = preg_replace('/-+/', '-', $s) ?? '';

        return trim($s, '-');
    }

    /**
     * Ville seule à partir d'un texte qui peut être une adresse complète :
     * « 48 Avenue fournacle 13013 Marseille » → « Marseille » ; « Aubagne » → « Aubagne » ;
     * « 1 Rue martiny » (sans code postal) ou « France » → ''.
     */
    public static function cityName(string $raw): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $raw));
        if ($text === '') {
            return '';
        }
        if (preg_match('/\b\d{5}\s+([^,\d]+?)\s*(?:,|$)/u', $text, $m)) {
            $city = trim((string) preg_replace('/\s+cedex.*$/iu', '', $m[1]));
            return mb_strtolower($city, 'UTF-8') === 'france' ? '' : $city;
        }
        $parts = array_values(array_filter(
            array_map('trim', explode(',', $text)),
            static fn (string $p): bool => $p !== '' && mb_strtolower($p, 'UTF-8') !== 'france'
        ));
        foreach ($parts as $part) {
            if (!preg_match('/^\d/u', $part)
                && !preg_match('/\b(rue|avenue|av|bd|boulevard|chemin|all[ée]e|impasse|place|route|quai|cours|traverse|r[ée]sidence|lotissement)\b/iu', $part)) {
                return $part;
            }
        }

        return '';
    }

    /**
     * Zone affichable publiquement pour un infirmier : « 13013 Marseille » ou « Aubagne », jamais la rue.
     * Renvoie '' si aucune zone fiable.
     */
    public static function publicArea(string $raw): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $raw));
        if ($text === '') {
            return '';
        }
        if (preg_match('/\b(\d{5})\s+([^,\d]+?)\s*(?:,|$)/u', $text, $m)) {
            $city = trim((string) preg_replace('/\s+cedex.*$/iu', '', $m[2]));
            return $city !== '' && mb_strtolower($city, 'UTF-8') !== 'france' ? $m[1] . ' ' . $city : '';
        }

        return self::cityName($text);
    }

    /**
     * Accepte un nom de ville brut ou un slug déjà normalisé.
     */
    public static function matches(string $cityPlain, string $query): bool
    {
        $name = self::cityName($cityPlain);
        $plain = $name !== '' ? $name : trim($cityPlain);
        $q = trim($query);
        if ($plain === '' || $q === '') {
            return false;
        }

        if (mb_strtolower($plain, 'UTF-8') === mb_strtolower($q, 'UTF-8')) {
            return true;
        }

        $plainSlug = self::from($plain);
        if ($plainSlug === '') {
            return false;
        }

        return $plainSlug === self::from($q) || $plainSlug === $q;
    }

    /**
     * @param list<string> $cityPlains
     * @return list<string>
     */
    public static function filterMatching(array $cityPlains, string $query): array
    {
        $matched = [];
        foreach ($cityPlains as $city) {
            $trimmed = trim((string) $city);
            if ($trimmed !== '' && self::matches($trimmed, $query)) {
                $matched[$trimmed] = $trimmed;
            }
        }

        return array_values($matched);
    }
}
