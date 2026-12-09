<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * SwiftSub site doctor — health check + SELF-REPAIR for the live deployment.
 *
 *   php artisan swiftsub:doctor          # diagnose only
 *   php artisan swiftsub:doctor --fix    # diagnose + apply safe automatic fixes
 *
 * Covers every outage mode this deployment has actually hit (Sep 2026):
 *   ① Boot-cache poisoning — bootstrap/cache/*.php referencing classes that
 *      don't exist in THIS server's vendor/ (e.g. dev-only packages shipped in
 *      a zip) → fatal on every request. FIX: delete, Laravel regenerates.
 *   ② Stale route/config caches — routes-v7.php / config.php silently freeze
 *      the app at the moment they were cached. FIX: delete.
 *   ③ PHP-handler breakage — the cPanel .htaccess handler pointing at a PHP
 *      build LiteSpeed cannot execute (all-PHP 403, static 200). FIX (when the
 *      site answers 403 and the handler names a broken build): rewrite the
 *      known-bad handler line in ~/public_html/.htaccess.
 *   ④ Database / cache / storage health, plus an HTTP self-test.
 *
 * The watchdog cron (swiftsub-watchdog.sh) runs this with --fix every 5 min,
 * so these failure modes self-heal before customers notice.
 */
class SwiftsubDoctor extends Command
{
    protected $signature = 'swiftsub:doctor {--fix : Apply safe automatic fixes}';

    protected $description = 'SwiftSub health check + self-repair (boot caches, route cache, PHP handler, DB/cache/storage, HTTP)';

    private bool $healthy = true;

    public function handle(): int
    {
        $fix = (bool) $this->option('fix');

        $this->checkDatabase();
        $this->checkDefaultAdminCredential();
        $this->checkCacheStore();
        $this->checkStorage();
        $this->checkBootCaches($fix);
        $this->checkRouteAndConfigCaches($fix);
        // HTTP first: the handler fix below only fires when the site 403s.
        $this->checkHttp();
        $this->checkHtaccessHandler($fix);

        $this->newLine(2);
        if ($this->healthy) {
            $this->components->info('✓ All checks passed — SwiftSub is healthy.');
        } else {
            $this->components->warn('Issues found'.($fix ? ' — safe fixes were applied.' : ' (run again with --fix to auto-repair).'));
        }

        return $this->healthy ? self::SUCCESS : self::FAILURE;
    }

    private function markFail(string $line): void
    {
        $this->healthy = false;
        $this->components->twoColumnDetail('✗ '.$line, 'FAIL');
    }

    private function markPass(string $line, ?string $note = null): void
    {
        $this->components->twoColumnDetail('✓ '.$line, $note ?? 'OK');
    }

    private function checkDatabase(): void
    {
        try {
            DB::select('select 1');
            $this->markPass('Database connection');
        } catch (\Throwable $e) {
            $this->markFail('Database connection — '.mb_substr($e->getMessage(), 0, 120));
        }
    }

    /**
     * ⑤ The local/test seeder ships a known admin credential. If that account
     * ever reaches production with its default password, the admin console is
     * compromised. Flag it loudly (doctor exits non-zero).
     */
    private function checkDefaultAdminCredential(): void
    {
        try {
            $admin = \App\Models\User::where('email', 'admin@swiftsub.ng')->first();

            if (! $admin) {
                $this->markPass('Default admin credential');

                return;
            }

            if (\Illuminate\Support\Facades\Hash::check('admin123', (string) $admin->password)) {
                $this->markFail('Default admin credential: admin@swiftsub.ng still uses "admin123" — change the password or delete the account');

                return;
            }

            $this->markPass('Default admin credential', 'account exists, password changed');
        } catch (\Throwable $e) {
            $this->markFail('Default admin credential check — '.mb_substr($e->getMessage(), 0, 120));
        }
    }

    private function checkCacheStore(): void
    {
        try {
            Cache::put('swiftsub.doctor.ping', 'ok', now()->addMinute());
            $this->markPass('Cache store ('.config('cache.default').')', Cache::get('swiftsub.doctor.ping') === 'ok' ? 'OK' : 'MISMATCH');
        } catch (\Throwable $e) {
            $this->markFail('Cache store ('.config('cache.default').') — '.mb_substr($e->getMessage(), 0, 120));
        }
    }

    private function checkStorage(): void
    {
        foreach ( ['storage/framework/views', 'storage/logs'] as $dir) {
            is_writable(base_path($dir))
                ? $this->markPass("Writable {$dir}")
                : $this->markFail("Writable {$dir}");
        }
    }

    /**
     * ① A cached manifest referencing classes missing from THIS vendor/ is
     * fatal at boot. Load the manifest (a pure `return array(...)` file —
     * safe to require repeatedly) and class_exists() every provider inside.
     * NOTE: Laravel 13 writes these manifests var_export-style with escaped
     * backslashes in the FILE TEXT — never regex the raw text for class
     * names; require it and use the real values.
     */
    private function checkBootCaches(bool $fix): void
    {
        foreach (['packages.php', 'services.php'] as $file) {
            $path = base_path('bootstrap/cache/'.$file);
            if (! is_file($path)) {
                continue;
            }

            try {
                $manifest = (static function () use ($path): mixed { return require $path; })();
            } catch (\Throwable $e) {
                $manifest = null;
            }

            if (! is_array($manifest)) {
                $this->markFail('Boot cache '.$file.' is corrupted (not a valid manifest)');
                if ($fix) {
                    @unlink($path);
                    $this->components->twoColumnDetail('  → removed corrupted '.$file, 'FIXED');
                }
                continue;
            }

            $classes = [];
            array_walk_recursive($manifest, function ($value) use (&$classes): void {
                if (is_string($value) && str_contains($value, 'ServiceProvider')) {
                    $classes[] = str_replace('\\\\', '\\', $value);
                }
            });

            if ($classes === []) {
                $this->markPass('Boot cache '.$file, 'no providers listed');
                continue;
            }

            $missing = array_values(array_unique(array_filter($classes, fn ($c) => ! class_exists($c))));

            if ($missing === []) {
                $this->markPass('Boot cache '.$file, count($classes).' providers OK');
                continue;
            }

            $this->markFail('Boot cache '.$file.' references missing classes: '.implode(', ', array_slice($missing, 0, 3)));
            if ($fix) {
                @unlink($path);
                $this->components->twoColumnDetail('  → removed stale '.$file, 'FIXED');
            }
        }
    }

    /**
     * ② Route/config caches freeze the app at cache time — new routes or
     * config changes silently never take effect.
     */
    private function checkRouteAndConfigCaches(bool $fix): void
    {
        foreach (['routes-v7.php' => 'route', 'config.php' => 'config'] as $file => $label) {
            $path = base_path('bootstrap/cache/'.$file);
            if (! is_file($path)) {
                continue;
            }
            $age = time() - (int) filemtime($path);
            $this->components->twoColumnDetail(
                '! Stale '.$label.' cache present ('.$file.', '.round($age / 86400).'d old)',
                $fix ? 'REMOVED' : 'risk'
            );
            if ($fix) {
                @unlink($path);
            }
        }
    }

    /**
     * ③ If the site answers 403 to PHP while static files serve, and the
     * docroot .htaccess names a PHP build known to be broken on this box,
     * rewrite it to the proven-good build (ea-php84 → matches CLI PHP 8.4).
     */
    private function checkHtaccessHandler(bool $fix): void
    {
        $home = (string) (getenv('HOME') ?: '/home/klygguzr');
        $htaccess = $home.'/public_html/.htaccess';
        if (! is_file($htaccess)) {
            return; // not the cPanel docroot layout — nothing to do
        }

        $contents = (string) file_get_contents($htaccess);
        if (! preg_match('/AddHandler\s+(application\/x-httpd-([a-z0-9\-]+))___lsphp/', $contents, $m)) {
            $this->markPass('Docroot .htaccess PHP handler', 'none/standard');

            return;
        }
        $this->markPass('Docroot .htaccess PHP handler', $m[2]);

        if ($m[2] === 'ea-php85' && $fix && $this->httpStatus === 403) {
            $fixed = str_replace($m[1], 'application/x-httpd-ea-php84', $contents);
            if (@file_put_contents($htaccess, $fixed) !== false) {
                $this->components->twoColumnDetail('  → handler rewritten to ea-php84 (8.5 build fails on this server)', 'FIXED');
            }
        }
    }

    private ?int $httpStatus = null;

    private function checkHttp(): void
    {
        if (app()->environment('testing', 'local')) {
            return; // no real HTTP self-test in test/CI environments
        }

        $url = rtrim((string) config('app.url'), '/').'/login';
        try {
            $response = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) SwiftSubDoctor/1.0'])
                ->get($url);
            $this->httpStatus = $response->status();
        } catch (ConnectionException $e) {
            $this->httpStatus = null;
            $this->markFail('HTTP self-test ('.$url.') — connection failed');

            return;
        }

        if (in_array($this->httpStatus, [200, 301, 302], true)) {
            $this->markPass('HTTP self-test ('.$url.')', 'HTTP '.$this->httpStatus);
        } else {
            $this->markFail('HTTP self-test ('.$url.') — HTTP '.$this->httpStatus
                .(in_array($this->httpStatus, [403, 500, 502, 503], true) ? ' (check the PHP handler / laravel.log)' : ''));
        }
    }
}
