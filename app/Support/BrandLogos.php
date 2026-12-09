<?php

namespace App\Support;

/**
 * Central registry mapping internal brand keys (network_or_provider values)
 * to uploaded logo assets in public/images/brands/.
 *
 * Used by the <x-logo> Blade component for server-rendered surfaces
 * (dashboard cards, pricing tables) and by the service controllers, which
 * pass a {BRAND: url} map into the Alpine step-wizards.
 */
final class BrandLogos
{
    /** @var array<string, string> brand key (UPPERCASE) → file name */
    public const MAP = [
        'MTN'       => 'mtn.png',
        'GLO'       => 'glo.png',
        'AIRTEL'    => 'airtel.jpeg',
        '9MOBILE'   => '9mobile.png',
        'DSTV'      => 'dstv.jpg',
        'GOTV'      => 'gotv.jpg',
        'STARTIMES' => 'Startimes-Logo.png',
        'WAEC'      => 'waec.jpeg',
        'NECO'      => 'neco.jpeg',
        'NABTEB'    => 'nabteb.jpeg',
    ];

    /** File name for a brand, or null when no asset exists on disk. */
    public static function fileFor(string $brand): ?string
    {
        $file = self::MAP[strtoupper(trim($brand))] ?? null;

        return ($file && is_file(public_path('images/brands/'.$file))) ? $file : null;
    }

    /**
     * Public URL for a brand logo, or null.
     *
     * @return array{0: string, 1: string}|null [url, file]
     */
    public static function urlFor(string $brand): ?string
    {
        return ($file = self::fileFor($brand)) !== null
            ? asset('images/brands/'.$file)
            : null;
    }

    /**
     * {BRAND: url} map for the given brands (missing assets omitted) —
     * consumed by the Alpine wizards via @js().
     *
     * @param  array<int, string>  $brands
     * @return array<string, string>
     */
    public static function urlMap(array $brands): array
    {
        $map = [];
        foreach ($brands as $brand) {
            if ($url = self::urlFor($brand)) {
                $map[strtoupper(trim($brand))] = $url;
            }
        }

        return $map;
    }
}
