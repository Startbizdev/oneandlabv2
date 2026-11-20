<?php

declare(strict_types=1);

/**
 * Photos des fiches publiques : les photos enregistrées en data URI (base64) sont servies par une URL
 * d'image mise en cache, au lieu d'être recopiées dans chaque réponse JSON et chaque page HTML.
 */
final class PublicProfilePhoto
{
    /** URL à exposer pour la photo d'un profil public (inchangée si ce n'est pas un data URI). */
    public static function url(string $profileId, ?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        if (!str_starts_with($value, 'data:image/')) {
            return $value;
        }

        return self::apiBase() . '/public/profile-photo/' . rawurlencode($profileId) . '?v=' . substr(sha1($value), 0, 12);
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
