<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent on EVERY successful login (owner decision 2026-09-13) so users can
 * spot unauthorized access immediately. Failures must never block login —
 * the AuthController wraps the send in try/catch.
 */
final class LoginAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public readonly string $device;

    public function __construct(
        public readonly User $user,
        public readonly string $ip,
        public readonly string $userAgent,
    ) {
        $this->device = self::deviceLabel($userAgent);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New sign-in to your SwiftSub account',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.login-alert',
        );
    }

    /** Rough device label from the User-Agent — "Chrome on Android" style. */
    public static function deviceLabel(string $ua): string
    {
        $browser = match (true) {
            str_contains($ua, 'Edg/')    => 'Edge',
            str_contains($ua, 'OPR/')    => 'Opera',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox') => 'Firefox',
            str_contains($ua, 'Safari')  => 'Safari',
            default                      => 'Unknown browser',
        };

        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone')  => 'iPhone',
            str_contains($ua, 'iPad')    => 'iPad',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS')  => 'Mac',
            str_contains($ua, 'Linux')   => 'Linux',
            default                      => 'Unknown device',
        };

        return $browser.' on '.$os;
    }
}
