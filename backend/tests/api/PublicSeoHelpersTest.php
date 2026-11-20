<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/CitySlug.php';
require_once __DIR__ . '/../../lib/PublicProfilePhoto.php';

/** Annuaire public et fiches : ville sans adresse postale, photos servies par URL. */
final class PublicSeoHelpersTest extends TestCase
{
    public function testCityNameNeverKeepsTheStreet(): void
    {
        self::assertSame('Marseille', CitySlug::cityName('48 Avenue fournacle 13013 Marseille'));
        self::assertSame('Aubagne', CitySlug::cityName('3 Avenue des Goums, 13400 Aubagne, France'));
        self::assertSame('Aix-en-Provence', CitySlug::cityName('13 Avenue  Alfred Capus 13090 Aix-en-Provence'));
        self::assertSame('Marseille', CitySlug::cityName('Marseille'));
        self::assertSame('', CitySlug::cityName('1 Rue martiny'));
        self::assertSame('', CitySlug::cityName('France'));
    }

    public function testPublicAreaKeepsPostcodeAndCityOnly(): void
    {
        self::assertSame('13013 Marseille', CitySlug::publicArea('48 Avenue fournacle 13013 Marseille'));
        self::assertSame('13400 Aubagne', CitySlug::publicArea('3 Avenue des Goums, 13400 Aubagne, France'));
        self::assertSame('Aubagne', CitySlug::publicArea('Aubagne'));
        self::assertSame('', CitySlug::publicArea('1 Rue martiny'));
        self::assertSame('', CitySlug::publicArea('France'));
    }

    public function testCityFilterMatchesAddressesOfTheCity(): void
    {
        self::assertTrue(CitySlug::matches('1 Rue martiny 13008 Marseille', 'marseille'));
        self::assertTrue(CitySlug::matches('Aix-en-Provence', 'aix-en-provence'));
        self::assertFalse(CitySlug::matches('3 Avenue des Goums, 13400 Aubagne', 'marseille'));
    }

    public function testDataUriPhotoIsServedByUrl(): void
    {
        $_ENV['FRONTEND_URL'] = 'https://cary.bio';
        $dataUri = 'data:image/jpeg;base64,' . base64_encode('fake-jpeg-bytes');
        $url = PublicProfilePhoto::url('abc-123', $dataUri);
        self::assertStringStartsWith('https://cary.bio/api/public/profile-photo/abc-123?v=', (string) $url);
        self::assertSame('https://example.org/p.jpg', PublicProfilePhoto::url('abc-123', 'https://example.org/p.jpg'));
        self::assertNull(PublicProfilePhoto::url('abc-123', ''));

        self::assertStringEndsWith('&w=320', (string) $url);
        self::assertSame(640, PublicProfilePhoto::normalizeWidth('640'));
        self::assertSame(320, PublicProfilePhoto::normalizeWidth('9999'));

        $decoded = PublicProfilePhoto::decode($dataUri);
        self::assertSame('image/jpeg', $decoded['mime'] ?? null);
        self::assertSame('fake-jpeg-bytes', $decoded['bytes'] ?? null);
        self::assertNull(PublicProfilePhoto::decode('data:text/html;base64,PGgxPg=='));
    }

    public function testRenderShrinksLargePhotos(): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            self::markTestSkipped('GD indisponible');
        }
        $img = imagecreatetruecolor(1200, 900);
        imagefill($img, 0, 0, imagecolorallocate($img, 20, 180, 160));
        ob_start();
        imagejpeg($img, null, 90);
        $dataUri = 'data:image/jpeg;base64,' . base64_encode((string) ob_get_clean());

        $out = PublicProfilePhoto::render($dataUri, 320, false);
        self::assertNotNull($out);
        self::assertSame('image/jpeg', $out['mime']);
        $size = getimagesizefromstring($out['bytes']);
        self::assertSame(320, $size[0] ?? null);
        self::assertSame(240, $size[1] ?? null);
    }
}
