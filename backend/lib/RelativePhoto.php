<?php

declare(strict_types=1);

require_once __DIR__ . '/Crypto.php';
require_once __DIR__ . '/HttpStatusException.php';
require_once __DIR__ . '/storage/MedicalFileStore.php';

/**
 * Photo d'un proche (patient_relatives.photo_*) : remplace l'avatar dessiné quand elle existe.
 * Fichier chiffré (DEK propre) dans MedicalFileStore, jamais public : servi par GET /patient-relatives/{id}/photo
 * au titulaire et aux soignants ayant accès à son dossier (contrôle dans l'endpoint).
 * Les images JPEG / PNG / WebP sont réencodées en JPEG (côté ≤ MAX_SIDE) : métadonnées EXIF (position GPS) retirées.
 */
final class RelativePhoto
{
    public const MAX_BYTES = 10 * 1024 * 1024;
    public const MAX_SIDE = 1024;

    /** @var list<string> */
    public const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];

    private const STORAGE_DIR = 'relative-photos';

    /**
     * Chemin d'API (relatif à la base /api) de la photo, ou null sans photo. Le paramètre v change à chaque photo :
     * les clients peuvent mettre l'image en cache par URL.
     *
     * @param array<string, mixed> $row ligne patient_relatives (id, photo_path)
     */
    public static function apiPath(array $row): ?string
    {
        $path = (string) ($row['photo_path'] ?? '');
        $id = (string) ($row['id'] ?? '');
        if ($path === '' || $id === '') {
            return null;
        }

        return '/patient-relatives/' . rawurlencode($id) . '/photo?v=' . substr(sha1($path), 0, 12);
    }

    /** MIME réel du fichier (contenu, pas l'en-tête du client), normalisé ; null si non accepté. */
    public static function detectMime(string $bytes): ?string
    {
        $mime = strtolower((string) (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes));
        if ($mime === 'image/jpg') {
            $mime = 'image/jpeg';
        }
        if ($mime === 'application/octet-stream' && self::looksLikeHeif($bytes)) {
            // Anciennes versions de libmagic : HEIC non reconnu.
            $mime = 'image/heic';
        }

        return in_array($mime, self::ALLOWED_MIME, true) ? $mime : null;
    }

    /**
     * Enregistre (ou remplace) la photo d'un proche du titulaire.
     *
     * @return string chemin d'API de la nouvelle photo
     * @throws HttpStatusException 404 proche d'un autre titulaire, 422 fichier refusé
     */
    public static function store(PDO $db, Crypto $crypto, string $relativeId, string $holderId, string $bytes): string
    {
        $previous = self::ownedPhotoPath($db, $relativeId, $holderId);
        $size = strlen($bytes);
        if ($size === 0) {
            throw HttpStatusException::unprocessable('Photo vide ou illisible.');
        }
        if ($size > self::MAX_BYTES) {
            throw HttpStatusException::unprocessable('Photo trop volumineuse (10 Mo maximum).');
        }
        $mime = self::detectMime($bytes);
        if ($mime === null) {
            throw HttpStatusException::unprocessable('Format non accepté. Utilisez une photo JPEG, PNG, WebP ou HEIC.');
        }
        [$bytes, $mime] = self::normalize($bytes, $mime);

        $encrypted = $crypto->encryptFile($bytes);
        $payload = base64_decode($encrypted['encrypted'], true);
        if ($payload === false) {
            throw new RuntimeException('Chiffrement de la photo du proche impossible');
        }
        $path = MedicalFileStore::pathFor(self::STORAGE_DIR, $relativeId . '-' . bin2hex(random_bytes(6)) . '.encrypted');
        MedicalFileStore::put($path, $payload);

        $stmt = $db->prepare('
            UPDATE patient_relatives
            SET photo_path = ?, photo_dek = ?, photo_mime = ?, photo_updated_at = NOW(), updated_at = NOW()
            WHERE id = ? AND patient_id = ?
        ');
        $stmt->execute([$path, $encrypted['dek'], $mime, $relativeId, $holderId]);
        if ($stmt->rowCount() === 0) {
            // Proche supprimé entre-temps : ne pas laisser de fichier orphelin.
            MedicalFileStore::delete($path);
            throw HttpStatusException::notFound('Proche introuvable');
        }
        if ($previous !== null) {
            self::deleteFile($previous);
        }

        return (string) self::apiPath(['id' => $relativeId, 'photo_path' => $path]);
    }

    /**
     * Retire la photo (l'avatar dessiné reprend sa place). Sans photo : succès.
     *
     * @throws HttpStatusException 404 proche d'un autre titulaire
     */
    public static function delete(PDO $db, string $relativeId, string $holderId): void
    {
        $previous = self::ownedPhotoPath($db, $relativeId, $holderId);
        if ($previous === null) {
            return;
        }
        $db->prepare('
            UPDATE patient_relatives
            SET photo_path = NULL, photo_dek = NULL, photo_mime = NULL, photo_updated_at = NULL, updated_at = NOW()
            WHERE id = ? AND patient_id = ?
        ')->execute([$relativeId, $holderId]);
        self::deleteFile($previous);
    }

    /**
     * Titulaire du proche et photo déchiffrée (null : proche inconnu ; bytes null : pas de photo).
     *
     * @return array{holder_id: string, mime: ?string, bytes: ?string}|null
     */
    public static function read(PDO $db, Crypto $crypto, string $relativeId): ?array
    {
        $stmt = $db->prepare('SELECT patient_id, photo_path, photo_dek, photo_mime FROM patient_relatives WHERE id = ? LIMIT 1');
        $stmt->execute([$relativeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $result = ['holder_id' => (string) $row['patient_id'], 'mime' => null, 'bytes' => null];
        $path = (string) ($row['photo_path'] ?? '');
        if ($path === '' || empty($row['photo_dek'])) {
            return $result;
        }
        $stored = MedicalFileStore::get($path);
        if ($stored === null) {
            return $result;
        }
        $result['bytes'] = $crypto->decryptFile(base64_encode($stored), (string) $row['photo_dek']);
        $result['mime'] = (string) ($row['photo_mime'] ?: 'image/jpeg');

        return $result;
    }

    /** Supprime le fichier d'une photo (proche supprimé, photo remplacée) ; erreur journalisée, jamais bloquante. */
    public static function deleteFile(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }
        try {
            MedicalFileStore::delete($path);
        } catch (Throwable $e) {
            error_log('[RelativePhoto] suppression du fichier impossible : ' . $e->getMessage());
        }
    }

    /** @throws HttpStatusException 404 si le proche n'appartient pas au titulaire */
    private static function ownedPhotoPath(PDO $db, string $relativeId, string $holderId): ?string
    {
        $stmt = $db->prepare('SELECT photo_path FROM patient_relatives WHERE id = ? AND patient_id = ? LIMIT 1');
        $stmt->execute([$relativeId, $holderId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw HttpStatusException::notFound('Proche introuvable');
        }
        $path = (string) ($row['photo_path'] ?? '');

        return $path === '' ? null : $path;
    }

    /**
     * JPEG / PNG / WebP : décodés puis réencodés en JPEG (orientation EXIF appliquée, côté ≤ MAX_SIDE, métadonnées retirées).
     * Une image qui ne se décode pas est refusée. HEIC (non décodable par GD) et serveur sans GD : octets d'origine.
     *
     * @return array{0: string, 1: string}
     */
    private static function normalize(string $bytes, string $mime): array
    {
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || !function_exists('imagecreatefromstring')) {
            return [$bytes, $mime];
        }
        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            throw HttpStatusException::unprocessable('Photo illisible. Choisissez une autre image.');
        }
        $src = self::applyExifOrientation($src, $bytes, $mime);
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        $targetW = max(1, (int) round($w * $scale));
        $targetH = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($targetW, $targetH);
        // Fond blanc pour les PNG transparents (JPEG sans transparence).
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $w, $h);
        ob_start();
        imagejpeg($dst, null, 85);
        $out = (string) ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        return $out === '' ? [$bytes, $mime] : [$out, 'image/jpeg'];
    }

    private static function applyExifOrientation(GdImage $image, string $bytes, string $mime): GdImage
    {
        if ($mime !== 'image/jpeg' || !function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($bytes));
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $image;
        }
        $rotated = imagerotate($image, $angle, 0);
        if ($rotated === false) {
            return $image;
        }
        imagedestroy($image);

        return $rotated;
    }

    /** Boîte ISO-BMFF « ftyp » d'une image HEIF / HEIC. */
    private static function looksLikeHeif(string $bytes): bool
    {
        return strlen($bytes) >= 12
            && substr($bytes, 4, 4) === 'ftyp'
            && in_array(substr($bytes, 8, 4), ['heic', 'heix', 'hevc', 'hevx', 'heim', 'heis', 'mif1', 'msf1'], true);
    }
}
