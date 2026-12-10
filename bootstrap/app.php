<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\ApiKeyAuth;
use App\Http\Middleware\NoCacheHeaders;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\LoginThrottle;
use App\Http\Middleware\ProtectPinAttempts;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only trust proxies you actually operate. Trusting '*' lets any
        // client spoof X-Forwarded-For (bypassing IP throttles and poisoning
        // audit logs). Set the real proxy IPs/CIDRs in TRUSTED_PROXIES
        // (comma-separated); empty means trust none.
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', ''))
        )));

        $middleware->trustProxies(at: $trustedProxies);

        $middleware->validateCsrfTokens(except: [
            // Only the HMAC-verified PaymentPoint webhook is CSRF-exempt.
            'webhook/paymentpoint',
        ]);

        $middleware->alias([
            'protect.pin'    => ProtectPinAttempts::class,
            'login.throttle' => LoginThrottle::class,
            'active'         => EnsureUserIsActive::class,
            'admin'          => EnsureAdmin::class,
            'nocache'        => NoCacheHeaders::class,
            'api.key'        => ApiKeyAuth::class,
            'api.v2.key'     => \App\Http\Middleware\ApiV2Auth::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson() || $request->is('webhook/*')
        );

        // Central error tracking — throttled admin alerts (email + WhatsApp)
        $exceptions->report(function (\Throwable $e) {
            try {
                if ($e instanceof \Illuminate\Validation\ValidationException) return;
                if ($e instanceof \Illuminate\Auth\AuthenticationException) return;
                if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException) {
                    $code = $e->getStatusCode();
                    if (in_array($code, [400,401,403,404,419,422,429], true)) return;
                }
                app(\App\Services\ErrorTrackingService::class)->reportException($e);
            } catch (\Throwable $inner) {
                \Illuminate\Support\Facades\Log::error('ErrorTracking report failed: '.$inner->getMessage());
            }
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->routeIs('login.attempt')) {
                return redirect()
                    ->route('login')
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Your session expired (this happens after logging out). Please log in again.']);
            }

            return redirect()
                ->route('login')
                ->with('purchase.error', 'Page expired — your session token was stale. Please log in again.');
        });
    })
    ->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule): void {
        // Finance: daily reconciliation at 02:00 Africa/Lagos
        $schedule->command('finance:reconcile --days=1')->dailyAt('02:00')->onOneServer()->appendOutputTo(storage_path('logs/finance-reconcile.log'));
        // Finance: daily summary email at 07:00
        $schedule->command('finance:daily-summary')->dailyAt('07:00')->onOneServer()->appendOutputTo(storage_path('logs/finance-daily.log'));
        // Existing: check vendor balances (live wallet mode, no auto-fund)
        $schedule->command('vendors:check-balances')->everyFifteenMinutes()->onOneServer();
        // Auto-cancel/refund purchase transactions stuck pending for 15 minutes.
        // cPanel should run `php artisan schedule:run` every minute.
        $schedule->command('transactions:cancel-stale --minutes=15')->everyMinute()->onOneServer()->withoutOverlapping();
        // Database backup: daily dump at 02:30 Africa/Lagos (after finance:reconcile).
        $schedule->command('backup:database')->dailyAt('02:30')->onOneServer()->appendOutputTo(storage_path('logs/backup-database.log'));
        // System health heartbeat — queue stall, vendor down, payment webhooks, reseller webhooks
        $schedule->command('system:health-check')->everyFiveMinutes()->onOneServer()->appendOutputTo(storage_path('logs/system-health.log'));
    })->create();
