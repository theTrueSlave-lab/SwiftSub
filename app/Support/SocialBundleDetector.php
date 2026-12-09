<?php

namespace App\Support;

/**
 * SocialBundleDetector — truly social bundles only, high confidence.
 * 
 * Refined 2026-09-18 after auditing 827 plans:
 * - Only flags plans that are VERIFIABLY social-only, not false positives
 * - False positive example: 1GB N250 30d is NORMAL SME, not social
 * - Truly social examples: 25MB N46 1d, 75MB N73 1d, 200MB N120 SOCIAL ONLY, 750MB YT/IG/TT, 1GB N291 INSTA/TIKTOK/YOUTUBE, 2GB N390 TIKTOK ONLY, 3.5GB N1000 My-G
 * 
 * Official reference:
 * - MTN: 20MB N25 daily, 150MB TikTok N50, 200MB All Social N100, 470MB weekly N200, 1.2GB monthly N450
 * - Airtel: 20MB WhatsApp N25, 40MB FB/WA/X N50, 100MB FB+WA N25 1d, 200MB N50 7d, 600MB N300 25d
 * - GLO: Classic 100MB N25/d, My-G 300MB N100 1d, 1.5GB N500 7d, 3.5GB N1000 30d, WTF 1.8GB N500 15d
 */
final class SocialBundleDetector
{
    // Explicit keywords that mean social-only — HIGH confidence
    private const EXPLICIT_SOCIAL_KEYWORDS = [
        'tiktok only', 'for tiktok', 'for insta', 'insta/tiktok/youtube', 'yt/ig', 'ig/tik', 'yt\ig',
        'social promo', 'social only', 'social bundle', 'whatsapp only', 'facebook only',
        'my-g', 'my g', 'wtf', 'thryve data', 'spacial promo'
    ];

    private const SOCIAL_APP_KEYWORDS = [
        'tiktok', 'instagram', 'insta', 'youtube', 'whatsapp', 'facebook', 'snapchat', 'boomplay'
    ];

    /**
     * @return array{is_social: bool, label: string, badge: string, reason: string, confidence: string, display_name: string, type: string}
     */
    public static function detect(string $name, float $sizeMb, float $cost, ?int $days = null, string $type = ''): array
    {
        $lowerName = strtolower($name . ' ' . $type);
        $sizeMbRounded = (int)round($sizeMb);

        // 1. Explicit keywords from uploaded PDF — ALWAYS truly social
        foreach (self::EXPLICIT_SOCIAL_KEYWORDS as $keyword) {
            if (str_contains($lowerName, $keyword)) {
                $label = self::extractSocialLabel($lowerName);
                return [
                    'is_social' => true,
                    'label' => $label,
                    'badge' => self::extractBadge($lowerName, $label),
                    'reason' => "Explicit keyword '{$keyword}'",
                    'confidence' => 'high',
                    'display_name' => self::buildDisplayName($sizeMb, $cost, $label),
                    'type' => self::extractType($lowerName),
                ];
            }
        }

        // 2. Social app keywords + size/cost that matches social pattern — HIGH if cheap + short validity
        foreach (self::SOCIAL_APP_KEYWORDS as $app) {
            if (str_contains($lowerName, $app)) {
                // If name contains tiktok/instagram/youtube/whatsapp/facebook and cost is low + days <=7, it's social
                if ($sizeMb <= 2000 && $cost <= 500 && $days !== null && $days <= 7) {
                    $label = self::extractSocialLabel($lowerName);
                    return [
                        'is_social' => true,
                        'label' => $label,
                        'badge' => self::extractBadge($lowerName, $label),
                        'reason' => "Social app '{$app}' + {$sizeMb}MB N{$cost} {$days}d",
                        'confidence' => 'high',
                        'display_name' => self::buildDisplayName($sizeMb, $cost, $label),
                        'type' => self::extractType($lowerName),
                    ];
                }
                // Even without days, if it's 750MB N441 YT/IG/TT pattern, it's social
                if ($sizeMbRounded === 750 && $cost >= 400 && $cost <= 450) {
                    $label = self::extractSocialLabel($lowerName);
                    return [
                        'is_social' => true,
                        'label' => $label ?: 'YouTube/IG/TikTok',
                        'badge' => 'YT/IG/TT',
                        'reason' => "750MB YT/IG/TT pattern",
                        'confidence' => 'high',
                        'display_name' => self::buildDisplayName($sizeMb, $cost, $label),
                        'type' => 'YT_IG_TT',
                    ];
                }
            }
        }

        // 3. Tiny daily — NO legitimate general data is this small/cheap — HIGH confidence truly social
        // 25MB, 45MB, 75MB, 100MB, 110MB, 125MB, 150MB for 1-3 days <=N100
        if ($sizeMb <= 150 && $days !== null && $days <= 3 && $cost <= 100) {
            return [
                'is_social' => true,
                'label' => 'Social Bundle',
                'badge' => 'SOCIAL',
                'reason' => "Tiny {$sizeMb}MB + {$days}d + N{$cost} — no general data this small exists",
                'confidence' => 'high',
                'display_name' => self::buildDisplayName($sizeMb, $cost, 'Social Bundle'),
                'type' => 'TINY_DAILY',
            ];
        }

        // Ultra tiny: <=100MB + <=60 Naira + 1d — definitely social (9MOBILE 25MB N46, etc)
        if ($sizeMb <= 100 && $cost <= 60 && $days === 1) {
            return [
                'is_social' => true,
                'label' => 'Social Bundle',
                'badge' => 'SOCIAL',
                'reason' => "Ultra tiny {$sizeMb}MB N{$cost} 1d",
                'confidence' => 'high',
                'display_name' => self::buildDisplayName($sizeMb, $cost, 'Social Bundle'),
                'type' => 'ULTRA_TINY',
            ];
        }

        // 4. Official GLO My-G — 300MB N100 1d, 3.5GB N1000 7d/30d
        if ($sizeMbRounded === 300 && $cost >= 90 && $cost <= 130 && $days !== null && $days <= 2) {
            return [
                'is_social' => true,
                'label' => 'My-G Social',
                'badge' => 'MY-G',
                'reason' => "GLO My-G 300MB N100 official pattern — N{$cost} {$days}d",
                'confidence' => 'high',
                'display_name' => self::buildDisplayName($sizeMb, $cost, 'My-G Social'),
                'type' => 'MY_G',
            ];
        }
        if ($sizeMbRounded === 3500 && $cost >= 900 && $cost <= 1100) {
            return [
                'is_social' => true,
                'label' => 'My-G Social',
                'badge' => 'MY-G',
                'reason' => "GLO My-G 3.5GB N1000 official",
                'confidence' => 'high',
                'display_name' => self::buildDisplayName($sizeMb, $cost, 'My-G Social'),
                'type' => 'MY_G',
            ];
        }

        // 5. Airtel 600MB social — official 600MB N300 25d, provider sells N210 2d
        if ($sizeMbRounded === 600 && $cost >= 200 && $cost <= 250 && $days !== null && $days <= 3) {
            return [
                'is_social' => true,
                'label' => 'All Social',
                'badge' => 'SOCIAL',
                'reason' => "Airtel 600MB social 2d N{$cost}",
                'confidence' => 'high',
                'display_name' => self::buildDisplayName($sizeMb, $cost, 'All Social'),
                'type' => 'AIRTEL_SOCIAL',
            ];
        }

        // 6. Known explicit from uploaded PDF by size+cost — HIGH
        $knownExplicit = [
            [750, 437, 'YT/IG/TT'],
            [750, 441, 'YT/IG/TT'],
            [750, 440, 'YT/IG/TT'],
            [1000, 294, 'All Social'],
            [1000, 291, 'TikTok + IG + YouTube'],
            [2000, 388, 'All Social'],
            [2000, 390, 'TikTok Only'],
            [200, 120, 'All Social'],
        ];
        foreach ($knownExplicit as [$s, $c, $lbl]) {
            if (abs($sizeMb - $s) <= 1 && abs($cost - $c) <= 5) {
                return [
                    'is_social' => true,
                    'label' => $lbl,
                    'badge' => $lbl === 'TikTok Only' ? 'TIKTOK ONLY' : ($lbl === 'YT/IG/TT' ? 'YT/IG/TT' : 'SOCIAL'),
                    'reason' => "Known explicit from uploaded PDF {$s}MB N{$c} {$lbl}",
                    'confidence' => 'high',
                    'display_name' => self::buildDisplayName($sizeMb, $cost, $lbl),
                    'type' => 'EXPLICIT_PDF',
                ];
            }
        }

        // 7. 1.5GB My-G pattern — 1.5GB N410-520 1d/7d — medium-high, but only if cost <=520 and days <=7
        // Exclude normal 1.5GB N1000 30d which is general data
        if ($sizeMbRounded === 1500 && $cost >= 400 && $cost <= 520 && $days !== null && $days <= 7) {
            return [
                'is_social' => true,
                'label' => 'My-G Social',
                'badge' => 'MY-G',
                'reason' => "1.5GB My-G pattern N{$cost} {$days}d",
                'confidence' => 'medium',
                'display_name' => self::buildDisplayName($sizeMb, $cost, 'My-G Social'),
                'type' => 'MY_G',
            ];
        }

        // Not social — this is legitimate general data
        return [
            'is_social' => false,
            'label' => '',
            'badge' => '',
            'reason' => '',
            'confidence' => 'none',
            'display_name' => $name,
            'type' => '',
        ];
    }

    private static function extractSocialLabel(string $lowerName): string
    {
        if (str_contains($lowerName, 'tiktok only')) return 'TikTok Only';
        if (str_contains($lowerName, 'tiktok') && str_contains($lowerName, 'instagram') && str_contains($lowerName, 'youtube')) return 'TikTok + IG + YouTube';
        if (str_contains($lowerName, 'tiktok') && str_contains($lowerName, 'instagram')) return 'TikTok + Instagram';
        if (str_contains($lowerName, 'yt') && str_contains($lowerName, 'ig')) return 'YouTube/IG/TikTok';
        if (str_contains($lowerName, 'tiktok')) return 'TikTok';
        if (str_contains($lowerName, 'instagram') || str_contains($lowerName, 'insta')) return 'Instagram';
        if (str_contains($lowerName, 'youtube') || str_contains($lowerName, 'yt/')) return 'YouTube';
        if (str_contains($lowerName, 'whatsapp')) return 'WhatsApp Only';
        if (str_contains($lowerName, 'facebook')) return 'Facebook';
        if (str_contains($lowerName, 'my-g') || str_contains($lowerName, 'my g')) return 'My-G Social';
        if (str_contains($lowerName, 'social promo') || str_contains($lowerName, 'social bundle') || str_contains($lowerName, 'social only')) return 'All Social';
        if (str_contains($lowerName, 'spacial promo')) return 'Special Social Promo';
        if (str_contains($lowerName, 'wtf')) return 'WTF Social';
        return 'Social Bundle';
    }

    private static function extractBadge(string $lowerName, string $label = ''): string
    {
        if (str_contains($lowerName, 'tiktok only')) return 'TIKTOK ONLY';
        if (str_contains($lowerName, 'tiktok')) return 'TIKTOK';
        if (str_contains($lowerName, 'instagram') || str_contains($lowerName, 'insta')) return 'INSTAGRAM';
        if (str_contains($lowerName, 'youtube') || str_contains($lowerName, 'yt/')) return 'YOUTUBE';
        if (str_contains($lowerName, 'whatsapp')) return 'WHATSAPP';
        if (str_contains($lowerName, 'social only')) return 'SOCIAL ONLY';
        if (str_contains($lowerName, 'my-g') || str_contains($lowerName, 'my g')) return 'MY-G';
        if (str_contains($lowerName, 'wtf')) return 'WTF';
        return match($label) {
            'TikTok Only' => 'TIKTOK ONLY',
            'TikTok' => 'TIKTOK',
            'Instagram' => 'INSTAGRAM',
            'YouTube' => 'YOUTUBE',
            'YouTube/IG/TikTok' => 'YT/IG/TT',
            'TikTok + IG + YouTube' => 'SOCIAL',
            'WhatsApp Only' => 'WHATSAPP',
            'My-G Social' => 'MY-G',
            'All Social' => 'SOCIAL ONLY',
            default => 'SOCIAL',
        };
    }

    private static function extractType(string $lowerName): string
    {
        if (str_contains($lowerName, 'tiktok only')) return 'TIKTOK_ONLY';
        if (str_contains($lowerName, 'tiktok')) return 'TIKTOK';
        if (str_contains($lowerName, 'instagram') || str_contains($lowerName, 'insta')) return 'INSTAGRAM';
        if (str_contains($lowerName, 'youtube')) return 'YOUTUBE';
        if (str_contains($lowerName, 'whatsapp')) return 'WHATSAPP';
        if (str_contains($lowerName, 'my-g') || str_contains($lowerName, 'my g')) return 'MY_G';
        if (str_contains($lowerName, 'social')) return 'ALL_SOCIAL';
        return 'SOCIAL';
    }

    private static function buildDisplayName(float $sizeMb, float $cost, string $socialLabel): string
    {
        if ($sizeMb >= 1000) {
            $sizeStr = rtrim(rtrim(number_format($sizeMb/1000, 1), '0'), '.') . 'GB';
        } else {
            $sizeStr = (int)$sizeMb . 'MB';
        }
        $costStr = 'N' . number_format($cost, 0);
        if ($socialLabel && $socialLabel !== 'Social Bundle') {
            return "{$sizeStr} {$costStr} {$socialLabel}";
        }
        return "{$sizeStr} {$costStr} Social Bundle";
    }

    public static function isSocial(string $name, float $sizeMb, float $cost, ?int $days = null): bool
    {
        return self::detect($name, $sizeMb, $cost, $days)['is_social'];
    }
}
