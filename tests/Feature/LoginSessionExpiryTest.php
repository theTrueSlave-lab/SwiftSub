<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards the logout → login-as-another-user flow: a stale CSRF token
 * (browser back-button after logout) must NEVER render the raw 419
 * Laravel error page — it bounces to a fresh login form with a message.
 */
class LoginSessionExpiryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * CSRF middleware skips itself while runningUnitTests(), so the 419 path
     * can't be driven through the test client — exercise the registered
     * exception handler directly instead (prepareException wraps the
     * TokenMismatchException in HttpException(419) before render callbacks).
     */
    public function test_stale_csrf_token_renders_friendly_redirect_not_419_page(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $request = \Illuminate\Http\Request::create('/login', 'POST', [
            'email' => 'admin@swiftsub.ng',
        ]);
        $request->setLaravelSession($this->app['session']->driver('array'));
        $request->setRouteResolver(fn () => $this->app['router']->getRoutes()->getByName('login.attempt'));

        $response = $this->app[\Illuminate\Contracts\Debug\ExceptionHandler::class]
            ->render($request, new \Illuminate\Session\TokenMismatchException('CSRF token mismatch.'));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(url('/login'), $response->getTargetUrl());
    }

    public function test_normal_switch_between_accounts_works(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $demo  = \App\Models\User::where('email', 'demo@swiftsub.ng')->firstOrFail();
        $admin = \App\Models\User::where('email', 'admin@swiftsub.ng')->firstOrFail();

        // Demo credentials → user dashboard.
        $this->post('/login', ['email' => $demo->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($demo);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        // Admin credentials → admin console.
        $this->post('/login', ['email' => $admin->email, 'password' => 'admin123'])
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }
}
