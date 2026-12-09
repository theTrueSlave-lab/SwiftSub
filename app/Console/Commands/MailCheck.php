<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * ═══════════════════════════════════════════════════════════════
 * MAIL DOCTOR — diagnose / test / rescue email sending
 *
 *   php artisan swiftsub:mail-check
 *       → full diagnosis of the mail configuration (the #1 cause of
 *         "I never got the verification email" is MAIL_MAILER=log —
 *         every "sent" email silently lands in storage/logs/laravel.log).
 *         Understands BOTH transports:
 *           resend → API key / from-domain verification checks
 *           smtp   → cPanel webmail checks (host/port/encryption/credentials)
 *
 *   php artisan swiftsub:mail-check --to=you@gmail.com
 *       → sends a REAL test email and reports the exact upstream error
 *         (Resend 403 domain-not-verified, SMTP auth failure, wrong port…).
 *
 *   php artisan swiftsub:mail-check --resend-verification=user@mail.com
 *       → re-sends the actual verification email to that user AND prints
 *         their signed verification link in the terminal, so you can hand
 *         it over instantly even while mail is still broken.
 * ═══════════════════════════════════════════════════════════════
 */
class MailCheck extends Command
{
    protected $signature = 'swiftsub:mail-check
                            {--to= : Send a real test email to this address}
                            {--resend-verification= : Re-send the verification email to this user (by email address)}';

    protected $description = 'Diagnose the mailer config, send a test email, and/or re-send a user\'s verification email';

    public function handle(): int
    {
        $this->diagnose();

        $to = trim((string) $this->option('to'));
        if ($to !== '') {
            $this->sendTest($to);
        }

        $resend = trim((string) $this->option('resend-verification'));
        if ($resend !== '') {
            $this->resendVerification($resend);
        }

        return self::SUCCESS;
    }

    private function diagnose(): void
    {
        $this->line('═══ SwiftSub mail doctor ═══');
        $this->newLine();

        $mailer  = (string) config('mail.default');
        $from    = (string) config('mail.from.address');
        $resendK = (string) config('services.resend.key');
        $appUrl  = (string) config('app.url');

        $rows = [
            ['MAIL_MAILER', $mailer],
            ['MAIL_FROM_ADDRESS', $from],
            ['APP_URL', $appUrl],
        ];

        // Transport-specific settings (cPanel webmail = smtp).
        // NOTE: this Laravel uses MAIL_SCHEME (smtps = implicit TLS on port
        // 465) — the legacy MAIL_ENCRYPTION variable is silently IGNORED.
        if ($mailer === 'smtp') {
            $host   = (string) config('mail.mailers.smtp.host');
            $port   = (string) config('mail.mailers.smtp.port');
            $scheme = (string) (config('mail.mailers.smtp.scheme') ?: 'smtp (STARTTLS auto)');
            $user   = (string) config('mail.mailers.smtp.username');
            $pass   = (string) config('mail.mailers.smtp.password');

            $rows[] = ['MAIL_HOST', $host];
            $rows[] = ['MAIL_PORT', $port];
            $rows[] = ['MAIL_SCHEME', $scheme];
            $rows[] = ['MAIL_USERNAME', $user === '' ? '— NOT SET —' : $user];
            $rows[] = ['MAIL_PASSWORD', $pass === '' ? '— NOT SET —' : 'set ('.strlen($pass).' chars)'];
        } elseif ($mailer === 'resend') {
            $rows[] = ['RESEND_API_KEY', $resendK === '' ? '— NOT SET —' : $this->mask($resendK)];
        }

        $this->table(['Setting', 'Value'], $rows);
        $this->newLine();

        // ── Critical failure modes, most likely first ──────────────────
        if ($mailer === 'log') {
            $this->error('  ✗ MAIL_MAILER=log — emails are ONLY written to storage/logs/laravel.log. No user will EVER receive anything.');
            $this->line('    Fix: in <info>.env</info> set the mail block to Resend (MAIL_MAILER=resend + RESEND_API_KEY)');
            $this->line('    or to cPanel webmail (MAIL_MAILER=smtp — see CPANEL.md §8), then run <info>php artisan config:clear</info>.');
        } elseif ($mailer === 'array') {
            $this->error('  ✗ MAIL_MAILER=array — emails are discarded entirely (testing mode).');
        } elseif ($mailer === 'resend' && $resendK === '') {
            $this->error('  ✗ Mailer is resend but RESEND_API_KEY is empty — every send fails. Copy the key from the Resend dashboard → API keys.');
        } elseif ($mailer === 'smtp') {
            $host   = (string) config('mail.mailers.smtp.host');
            $port   = (string) config('mail.mailers.smtp.port');
            $scheme = strtolower((string) (config('mail.mailers.smtp.scheme') ?: ''));
            $user   = (string) config('mail.mailers.smtp.username');
            $pass   = (string) config('mail.mailers.smtp.password');

            $this->info('  ✓ Mailer transport: smtp (cPanel webmail)');

            if ($user === '' || $pass === '') {
                $this->error('  ✗ SMTP username/password missing — these are the EMAIL ACCOUNT credentials from cPanel → Email Accounts (username = the full email address).');
            }
            if ($host === '' || $host === '127.0.0.1' || $host === 'localhost') {
                $this->warn('  ⚠ MAIL_HOST is empty/localhost — most cPanel mail servers reject relaying without a proper hostname. Use mail.yourdomain.com (check cPanel → Email Accounts → Connect Devices for the exact host).');
            }
            // Port/scheme pairing — a mismatch shows up as an endless hang.
            if ($port === '465' && $scheme !== 'smtps') {
                $this->error('  ✗ Port 465 requires MAIL_SCHEME=smtps (implicit TLS) — without it the connection hangs until timeout. Note: this Laravel ignores the legacy MAIL_ENCRYPTION variable.');
            }
            if ($port === '587' && $scheme === 'smtps') {
                $this->error('  ✗ Port 587 is STARTTLS — leave MAIL_SCHEME unset for it (only port 465 uses smtps).');
            }
            if ($scheme === '') {
                $this->line('  • No MAIL_SCHEME — STARTTLS is negotiated automatically when the server offers it (correct for port 587).');
            }
            // Most cPanel Exim configs only allow sending as the authenticated mailbox.
            if ($user !== '' && strcasecmp($user, $from) !== 0) {
                $this->warn("  ⚠ MAIL_FROM_ADDRESS ({$from}) ≠ MAIL_USERNAME ({$user}) — many cPanel servers reject mail whose From address doesn't match the authenticated mailbox. Keep them identical.");
            }
        } else {
            $this->info('  ✓ Mailer transport: '.$mailer);
        }

        if (str_contains($from, 'example.com') || $from === '' || str_starts_with($from, 'hello@')) {
            $this->warn('  ⚠ MAIL_FROM_ADDRESS is still the placeholder "'.$from.'" — set it to your real mailbox (e.g. no-reply@yourdomain.com).');
        }

        if (str_contains($appUrl, 'yourdomain')) {
            $this->warn('  ⚠ APP_URL is still the placeholder "'.$appUrl.'" — verification links inside emails will point at the wrong domain.');
        }

        // From-domain ≠ app-domain → relevant for Resend (403) and worth knowing for SPF.
        $fromHost = parse_url('https://'.$from, PHP_URL_HOST) ?: '';
        $appHost  = parse_url($appUrl, PHP_URL_HOST) ?: '';
        if ($fromHost !== '' && $appHost !== '' && $fromHost !== $appHost && $mailer === 'resend') {
            $this->warn("  ⚠ From-domain ({$fromHost}) ≠ site domain ({$appHost}) — fine ONLY if that from-domain is verified in your Resend dashboard, otherwise sends 403.");
        }

        // ── Recent mail failures straight from the log ─────────────────
        $logFile = storage_path('logs/laravel.log');
        if (is_readable($logFile)) {
            $hits = [];
            $handle = fopen($logFile, 'r');
            if ($handle) {
                while (($line = fgets($handle)) !== false) {
                    if (str_contains($line, 'Verification email') || str_contains($line, 'resend')) {
                        $hits[] = trim($line);
                    }
                }
                fclose($handle);
            }
            if ($hits !== []) {
                $this->newLine();
                $this->line('  Recent verification-mail events in storage/logs/laravel.log (last 5):');
                foreach (array_slice($hits, -5) as $hit) {
                    $this->line('    · '.mb_substr($hit, 0, 160));
                }
            }
        }
        $this->newLine();
    }

    private function sendTest(string $to): void
    {
        $this->line("── Test send to {$to} ──");
        try {
            Mail::raw('SwiftSub mail test — if you can read this, transactional email is working. Sent '.now()->toDateTimeString().'.',
                function ($message) use ($to): void {
                    $message->to($to)->subject('SwiftSub mail test');
                });

            $this->info('  ✓ Sent with no transport error — check the inbox (and spam folder). If it still does not arrive:');
            $this->line('    · Resend → the FROM-domain verification (dashboard → Domains) is the usual suspect.');
            $this->line('    · cPanel webmail → check cPanel → Email Deliverability (SPF/DKIM) — shared-server mail often starts in spam.');
        } catch (Throwable $e) {
            $this->error('  ✗ Send FAILED: '.$e->getMessage());
            $msg = strtolower($e->getMessage());

            if (str_contains($msg, '403') || str_contains($msg, 'verify') || str_contains($msg, 'domain')) {
                $this->line('    → Resend rejected the sender: complete domain verification (Resend dashboard → Domains → add yourdomain.com → add the SPF/DKIM records in cPanel → Zone Editor → wait for "Verified"). See CPANEL.md §8.');
            } elseif (str_contains($msg, '401') || str_contains($msg, 'api key')) {
                $this->line('    → The RESEND_API_KEY is wrong/revoked — copy a fresh one from the Resend dashboard → API keys, update .env, then php artisan config:clear.');
            } elseif (str_contains($msg, 'connection refused') || str_contains($msg, 'timed out') || str_contains($msg, 'could not be established') || str_contains($msg, 'connection timed out')) {
                $this->line('    → SMTP could not connect: wrong MAIL_HOST, or port/scheme mismatch. cPanel pairing: port 465 + MAIL_SCHEME=smtps, or port 587 with no scheme (STARTTLS is automatic). Confirm the exact host in cPanel → Email Accounts → Connect Devices.');
            } elseif (str_contains($msg, 'auth') || str_contains($msg, 'password') || str_contains($msg, '535') || str_contains($msg, 'login')) {
                $this->line('    → SMTP login rejected: MAIL_USERNAME must be the FULL email address and MAIL_PASSWORD the exact cPanel Email Account password (quote it in .env if it has special characters).');
            } elseif (str_contains($msg, 'sender') || str_contains($msg, 'not owned') || str_contains($msg, 'relay')) {
                $this->line('    → The server rejected the sender: make MAIL_FROM_ADDRESS identical to MAIL_USERNAME (the authenticated mailbox).');
            }
        }
        $this->newLine();
    }

    private function resendVerification(string $email): void
    {
        $this->line("── Re-send verification email: {$email} ──");

        $user = User::where('email', $email)->first();
        if (! $user) {
            $this->error('  ✗ No user with that email address.');

            return;
        }

        if ($user->hasVerifiedEmail()) {
            $this->info('  ✓ That user is already verified — nothing to send.');

            return;
        }

        // The signed link the email will contain — printed here so support
        // can hand it to the user immediately, even while mail is broken.
        $link = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire', 60)),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
        );

        try {
            $user->sendEmailVerificationNotification();
            $this->info('  ✓ Verification email sent to '.$user->email.'.');
        } catch (Throwable $e) {
            Log::warning('Verification email (mail-check) failed: '.$e->getMessage());
            $this->warn('  ⚠ Sending failed ('.$e->getMessage().') — but here is the link anyway:');
        }

        $this->newLine();
        $this->line('  Verification link (valid '.(int) config('auth.verification.expire', 60).' min — hand it to the user):');
        $this->line('  <info>'.$link.'</info>');
        $this->newLine();
    }

    private function mask(string $key): string
    {
        return strlen($key) <= 10
            ? str_repeat('•', strlen($key))
            : substr($key, 0, 6).str_repeat('•', 6).substr($key, -4).' ('.strlen($key).' chars)';
    }
}
