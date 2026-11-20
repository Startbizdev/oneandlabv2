<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/PublicReviews.php';

/** Avis publics du site vitrine : format du nom et sélection mise en avant. */
final class PublicReviewsTest extends TestCase
{
    public function testDisplayNameUsesFirstNameAndInitial(): void
    {
        self::assertSame('Marie D.', PublicReviews::displayName('Marie', 'dupont'));
        self::assertSame('Marie', PublicReviews::displayName('Marie', ''));
        self::assertSame('Patient', PublicReviews::displayName('', 'Dupont'));
    }

    public function testSelectFeaturedKeepsGoodWrittenReviewsWithoutDuplicates(): void
    {
        $row = static fn (int $rating, ?string $comment, string $type = 'nurse') => [
            'rating' => $rating, 'comment' => $comment, 'reviewee_type' => $type, 'created_at' => '2026-10-21 10:00:00', 'name' => 'Yannis G.',
        ];
        $out = PublicReviews::selectFeatured([
            $row(5, 'Infirmière souriante et très professionnelle'),
            $row(5, '  Infirmière souriante  et très professionnelle '), // doublon (espaces)
            $row(1, 'Personne n’est venu à mon domicile ce jour'),     // note trop basse
            $row(5, 'Top'),                                              // trop court
            $row(5, null),                                               // sans commentaire
            $row(4, 'Prélèvement rapide, je recommande', 'subaccount'),
        ]);
        self::assertCount(2, $out);
        self::assertSame('Infirmière souriante et très professionnelle', $out[0]['comment']);
        self::assertSame('lab', $out[1]['type']);
        self::assertSame('2026-10-21', $out[1]['date']);
    }
}
