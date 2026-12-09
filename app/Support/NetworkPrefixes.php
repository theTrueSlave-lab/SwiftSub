<?php

namespace App\Support;

/**
 * Nigerian GSM number-prefix → network detector.
 *
 * Used to prevent the classic wrong-network purchase (MTN plan + GLO number):
 *   • front-end: live badge + Continue blocker on the data/airtime wizards
 *   • back-end:  purchase validation (AbstractServiceController::networkAgreementRules)
 *                runs BEFORE any wallet debit — a mismatched purchase is
 *                rejected with a clear message, never charged.
 *
 * Table verified against the NCC numbering plan as of 2026-09 (Wikipedia +
 * current prefix listings). 9mobile rebranded to "T2" (Aug 2025) — the
 * vendor network key remains 9MOBILE throughout the app.
 *
 * ⚠ Portability (MNP): prefixes identify the ORIGINAL network. Numbers ported
 * between networks keep their prefix — that is what the explicit
 * `ported_ack` escape hatch is for (user ticks "My number is ported").
 *
 * Mirrored in JS: public/js/app.js → SwiftSub.detectNetwork() — keep the
 * tables in sync.
 */
class NetworkPrefixes
{
    /**
     * @var array<string, array<int, string>>
     */
    public const PREFIXES = [
        'MTN' => [
            '07025', '07026',                                  // ex-Visafone (5-digit)
            '0703', '0704', '0706', '0803', '0806', '0810',
            '0813', '0814', '0816', '0903', '0906', '0913', '0916',
        ],
        'GLO' => [
            '0705', '0805', '0807', '0811', '0815', '0905', '0915',
        ],
        'AIRTEL' => [
            '0701', '0708', '0802', '0808', '0812',
            '0901', '0902', '0904', '0907', '0911', '0912',
        ],
        '9MOBILE' => [
            '0809', '0817', '0818', '0908', '0909',
        ],
    ];

    /**
     * Detect the network for an 11-digit Nigerian mobile number.
     * 5-digit prefixes (07025/07026) are matched before 4-digit ones.
     *
     * @return string|null 'MTN'|'GLO'|'AIRTEL'|'9MOBILE', or null when the
     *                     number is not 11 digits / not a known GSM prefix
     *                     (CDMA, Ntel, Smile, typo …).
     */
    public static function detect(string $phone): ?string
    {
        $phone = preg_replace('/\D/', '', $phone) ?? '';

        if (strlen($phone) !== 11 || ! str_starts_with($phone, '0')) {
            return null;
        }

        $five = substr($phone, 0, 5);
        $four = substr($phone, 0, 4);

        foreach (self::PREFIXES as $network => $prefixes) {
            if (in_array($five, $prefixes, true)) {
                return $network;
            }
        }

        foreach (self::PREFIXES as $network => $prefixes) {
            if (in_array($four, $prefixes, true)) {
                return $network;
            }
        }

        return null;
    }
}
