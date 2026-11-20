<?php

declare(strict_types=1);

require_once __DIR__ . '/Crypto.php';

/**
 * Avis patients publics pour le site vitrine : uniquement les avis visibles (déjà affichés sur les fiches
 * publiques), même format de nom (prénom + initiale du nom), doublons retirés.
 */
final class PublicReviews
{
    /** Note minimale et longueur minimale du commentaire pour la sélection mise en avant. */
    public const MIN_RATING = 4;
    public const MIN_COMMENT_LENGTH = 15;

    /** « Marie » + « Dupont » → « Marie D. » ; sans prénom → « Patient ». */
    public static function displayName(string $firstName, string $lastName): string
    {
        $fn = trim($firstName);
        $ln = trim($lastName);
        if ($fn === '') {
            return 'Patient';
        }
        $initial = $ln !== '' ? mb_strtoupper(mb_substr($ln, 0, 1)) . '.' : '';

        return $initial !== '' ? $fn . ' ' . $initial : $fn;
    }

    /**
     * Sélection mise en avant : note ≥ 4, commentaire significatif, un seul avis par texte identique.
     *
     * @param list<array{rating: int|string, comment: ?string, reviewee_type: string, created_at: string, name: string}> $rows
     * @return list<array{rating: int, comment: string, name: string, type: string, date: string}>
     */
    public static function selectFeatured(array $rows, int $limit = 12): array
    {
        $seen = [];
        $out = [];
        foreach ($rows as $row) {
            $rating = (int) $row['rating'];
            $comment = trim(preg_replace('/\s+/u', ' ', (string) ($row['comment'] ?? '')) ?? '');
            if ($rating < self::MIN_RATING || mb_strlen($comment) < self::MIN_COMMENT_LENGTH) {
                continue;
            }
            $key = mb_strtolower($comment);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = [
                'rating' => $rating,
                'comment' => $comment,
                'name' => $row['name'],
                'type' => $row['reviewee_type'] === 'nurse' ? 'nurse' : 'lab',
                'date' => substr((string) $row['created_at'], 0, 10),
            ];
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    /**
     * @return array{stats: array{average: float, total: int}, items: list<array<string, mixed>>}
     */
    public static function load(PDO $db, Crypto $crypto, int $limit = 12): array
    {
        $stats = $db->query('SELECT COUNT(*) AS total, AVG(rating) AS average FROM reviews WHERE is_visible = TRUE')
            ->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'average' => 0];

        $stmt = $db->prepare(
            'SELECT r.rating, r.comment, r.reviewee_type, r.created_at,
                    p.first_name_encrypted, p.first_name_dek, p.last_name_encrypted, p.last_name_dek
             FROM reviews r
             JOIN profiles p ON p.id = r.patient_id
             WHERE r.is_visible = TRUE AND r.rating >= ? AND r.comment IS NOT NULL AND r.comment <> \'\'
             ORDER BY r.created_at DESC
             LIMIT 200'
        );
        $stmt->execute([self::MIN_RATING]);

        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[] = [
                'rating' => $r['rating'],
                'comment' => $r['comment'],
                'reviewee_type' => (string) $r['reviewee_type'],
                'created_at' => (string) $r['created_at'],
                'name' => self::displayName(
                    self::decrypt($crypto, $r['first_name_encrypted'], $r['first_name_dek']),
                    self::decrypt($crypto, $r['last_name_encrypted'], $r['last_name_dek'])
                ),
            ];
        }

        return [
            'stats' => [
                'average' => round((float) $stats['average'], 1),
                'total' => (int) $stats['total'],
            ],
            'items' => self::selectFeatured($rows, $limit),
        ];
    }

    private static function decrypt(Crypto $crypto, ?string $value, ?string $dek): string
    {
        if (!$value || !$dek) {
            return '';
        }
        try {
            return (string) $crypto->decryptField($value, $dek);
        } catch (Throwable) {
            return '';
        }
    }
}
