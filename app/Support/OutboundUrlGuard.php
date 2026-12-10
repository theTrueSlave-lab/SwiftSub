<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * SSRF guard for outbound URLs we fetch on behalf of users (reseller
 * webhooks).
 *
 * Rejects:
 *  - anything that is not https://
 *  - URLs carrying userinfo/credentials (https://user:pass@host)
 *  - IP-literal hosts in loopback / RFC1918 / link-local / CGNAT / reserved
 *    ranges (including the cloud metadata address 169.254.169.254)
 *  - hostnames that RESOLVE to any of those addresses (checked again right
 *    before dispatch to defeat DNS rebinding)
 */
final class OutboundUrlGuard
{
    /**
     * @param bool $failClosedOnDnsError true = treat an unresolvable host as
     *        unsafe (use immediately before dispatch); false = allow it at
     *        registration time and re-check later.
     */
    public static function isSafe(string $url, bool $failClosedOnDnsError = true): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        if (strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $host = trim((string) ($parts['host'] ?? ''), '[]');
        if ($host === '') {
            return false;
        }

        // IP literal: check directly, no DNS involved.
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return self::isPublicIp($host);
        }

        $ips = self::resolve($host);
        if ($ips === []) {
            return $failClosedOnDnsError ? false : true;
        }

        foreach ($ips as $ip) {
            if (! self::isPublicIp($ip)) {
                return false;
            }
        }

        return true;
    }

    public static function assertSafe(string $url, bool $failClosedOnDnsError = true): void
    {
        if (! self::isSafe($url, $failClosedOnDnsError)) {
            throw new InvalidArgumentException('Unsafe outbound URL: must be HTTPS and resolve to a public address.');
        }
    }

    /** @return string[] All A/AAAA addresses for the host. */
    public static function resolve(string $host): array
    {
        $ips = [];

        try {
            $records = dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $record) {
                    if (! empty($record['ip'])) {
                        $ips[] = (string) $record['ip'];
                    }
                    if (! empty($record['ipv6'])) {
                        $ips[] = (string) $record['ipv6'];
                    }
                }
            }
        } catch (\Throwable) {
            // fall through to gethostbynamel
        }

        try {
            foreach (gethostbynamel($host) ?: [] as $ip) {
                $ips[] = (string) $ip;
            }
        } catch (\Throwable) {
            // no DNS result
        }

        return array_values(array_unique($ips));
    }

    /** True only for globally routable unicast addresses. */
    public static function isPublicIp(string $ip): bool
    {
        // Normalize IPv4-mapped IPv6 (::ffff:127.0.0.1 → 127.0.0.1).
        if (stripos($ip, '::ffff:') === 0 && str_contains($ip, '.')) {
            $ip = substr($ip, 7);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        // Rejects loopback (127/8, ::1), link-local (169.254/16, fe80::/10),
        // RFC1918 private and most reserved ranges.
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            // CGNAT 100.64.0.0/10 (RFC 6598) is not covered by every PHP build.
            $long = ip2long($ip);
            $cgnat = ip2long('100.64.0.0');
            if ($long !== false && $cgnat !== false && ($long & 0xFFC00000) === ($cgnat & 0xFFC00000)) {
                return false;
            }

            return true;
        }

        // IPv6 unique-local fc00::/7 and link-local fe80::/10, belt and braces.
        $packed = inet_pton($ip);
        if ($packed !== false && strlen($packed) === 16) {
            $first = ord($packed[0]);
            if (($first & 0xFE) === 0xFC) {
                return false;
            }
            if ($first === 0xFE && (ord($packed[1]) & 0xC0) === 0x80) {
                return false;
            }
        }

        return true;
    }
}
