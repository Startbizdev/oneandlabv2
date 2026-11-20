<?php

declare(strict_types=1);

/**
 * Photos des fiches publiques : les photos enregistrées en data URI (base64) sont servies par une URL
 * d'image mise en cache, redimensionnée, au lieu d'être recopiées dans chaque réponse JSON et chaque page HTML.
 */
final class PublicProfilePhoto
{
    /** Largeurs servies (px) ; 320 couvre les vignettes d'annuaire et l'en-tête de fiche en écran dense. */
    public const WIDTHS = [160, 320, 640];
    public const DEFAULT_WIDTH = 320;

    /** URL à exposer pour la photo d'un profil public (inchangée si ce n'est pas un data URI). */
    public static function url(string $profileId, ?string $value, int $width = self::DEFAULT_WIDTH): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        if (!str_starts_with($value, 'data:image/')) {
            return $value;
        }

        return self::apiBase() . '/public/profile-photo/' . rawurlencode($profileId)
            . '?v=' . substr(sha1($value), 0, 12) . '&w=' . self::normalizeWidth($width);
    }

    public static function normalizeWidth(mixed $width): int
    {
        $w = (int) $width;

        return in_array($w, self::WIDTHS, true) ? $w : self::DEFAULT_WIDTH;
    }

    /**
     * Décode un data URI d'image.
     *
     * @return array{mime: string, bytes: string}|null
     */
    public static function decode(string $value): ?array
    {
        if (!preg_match('#^data:(image/(?:jpeg|jpg|png|webp|gif));base64,(.+)$#s', $value, $m)) {
            return null;
        }
        $bytes = base64_decode($m[2], true);
        if ($bytes === false || $bytes === '') {
            return null;
        }

        return ['mime' => $m[1] === 'image/jpg' ? 'image/jpeg' : $m[1], 'bytes' => $bytes];
    }

    /**
     * Image prête à servir : redimensionnée à $width (sans agrandir), en WebP si possible, sinon JPEG.
     * Résultat mis en cache sur disque. Sans GD, l'image d'origine est servie telle quelle.
     *
     * @return array{mime: string, bytes: string, ext: string}|null
     */
    public static function render(string $value, int $width, bool $acceptsWebp): ?array
    {
        $original = self::decode($value);
        if ($original === null) {
            return null;
        }
        if (!function_exists('imagecreatefromstring')) {
            return ['mime' => $original['mime'], 'bytes' => $original['bytes'], 'ext' => 'orig'];
        }
        $webp = $acceptsWebp && function_exists('imagewebp');
        $ext = $webp ? 'webp' : 'jpg';
        $cacheFile = self::cacheDir() . '/' . sha1($value) . '-' . $width . '.' . $ext;
        if (is_file($cacheFile)) {
            $cached = file_get_contents($cacheFile);
            if (is_string($cached) && $cached !== '') {
                return ['mime' => $webp ? 'image/webp' : 'image/jpeg', 'bytes' => $cached, 'ext' => $ext];
            }
        }

        $src = @imagecreatefromstring($original['bytes']);
        if ($src === false) {
            return ['mime' => $original['mime'], 'bytes' => $original['bytes'], 'ext' => 'orig'];
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $targetW = min($width, $w);
        $targetH = max(1, (int) round($h * $targetW / max(1, $w)));
        $dst = imagecreatetruecolor($targetW, $targetH);
        // Fond blanc pour les PNG transparents (JPEG n'a pas de transparence).
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $w, $h);

        ob_start();
        if ($webp) {
            imagewebp($dst, null, 80);
        } else {
            imagejpeg($dst, null, 82);
        }
        $bytes = (string) ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);
        if ($bytes === '') {
            return ['mime' => $original['mime'], 'bytes' => $original['bytes'], 'ext' => 'orig'];
        }
        @file_put_contents($cacheFile, $bytes, LOCK_EX);

        return ['mime' => $webp ? 'image/webp' : 'image/jpeg', 'bytes' => $bytes, 'ext' => $ext];
    }

    private static function cacheDir(): string
    {
        $preferred = __DIR__ . '/../storage/cache/profile-photos';
        if (is_dir($preferred) || @mkdir($preferred, 0775, true)) {
            if (is_writable($preferred)) {
                return $preferred;
            }
        }
        $tmp = rtrim(sys_get_temp_dir(), '/\\') . '/cary-profile-photos';
        if (!is_dir($tmp)) {
            @mkdir($tmp, 0775, true);
        }

        return $tmp;
    }

    private static function apiBase(): string
    {
        $front = rtrim((string) ($_ENV['FRONTEND_URL'] ?? getenv('FRONTEND_URL') ?: ''), '/');
        if ($front !== '') {
            return $front . '/api';
        }
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost:8888');

        return 'http://' . $host . '/api';
    }
}
