<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_exists_and_is_valid(): void
    {
        $path = public_path('manifest.webmanifest');
        $this->assertFileExists($path);

        $manifest = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($manifest);
        $this->assertSame('SwiftSub', $manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertNotEmpty($manifest['icons']);

        // every icon referenced in the manifest must exist on disk
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_service_worker_exists_and_has_the_money_app_contract(): void
    {
        $path = public_path('sw.js');
        $this->assertFileExists($path);

        $sw = (string) file_get_contents($path);

        $this->assertMatchesRegularExpression("/swiftsub-v\d+/", $sw);

        // GET-only: the worker must never intercept POSTs (purchases, funding, webhooks)
        $this->assertStringContainsString("request.method !== 'GET'", $sw);

        // Privacy: only PUBLIC pages may be stored; authenticated pages are
        // network-only (a shared device must never serve a logged-out user's
        // dashboard/wallet offline).
        $this->assertStringContainsString('PUBLIC_PAGES', $sw);
        $this->assertStringContainsString('isPublicPage', $sw);
        $this->assertStringNotContainsString("'/dashboard'", $sw);
        $this->assertStringNotContainsString("'/wallet", $sw);
        $this->assertStringNotContainsString("'/transactions", $sw);

        // Vite hashed assets are runtime-cached.
        $this->assertStringContainsString("'/build/'", $sw);

        // Logout clears the caches.
        $this->assertStringContainsString('clear-caches', $sw);
    }

    public function test_logout_form_purges_cached_pages(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $user = \App\Models\User::where('email', 'demo@swiftsub.ng')->firstOrFail();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('data-clear-caches', escape: false);
    }

    public function test_offline_fallback_page_renders_for_guests(): void
    {
        $response = $this->get('/offline');

        $response->assertOk();
        $response->assertSee("You're offline", escape: false);
        $response->assertSee('Try again');
    }

    public function test_entry_pages_link_the_manifest_and_register_the_worker(): void
    {
        foreach (['/login', '/register', '/forgot-password'] as $entry) {
            $page = $this->get($entry);
            $page->assertOk();
            $page->assertSee('manifest.webmanifest');
            $page->assertSee('apple-touch-icon');
            $page->assertSee('theme-color');
            $page->assertSee("serviceWorker.register('/sw.js'", escape: false);
        }

        // authenticated app + admin + public legal layouts carry it too
        $this->get('/terms')->assertSee('manifest.webmanifest');
    }

    public function test_pre_cached_shell_urls_resolve(): void
    {
        // everything the worker pre-caches must exist (or be a routed page)
        $staticShell = [
            'manifest.webmanifest', 'sw.js', 'build/manifest.json',
            'images/logo.jpeg', 'images/favicon-64.png',
            'icons/icon-192.png', 'icons/icon-512.png', 'icons/maskable-512.png',
            'icons/apple-touch-icon.png',
        ];
        foreach ($staticShell as $file) {
            $this->assertFileExists(public_path($file), "missing pre-cached asset: $file");
        }

        // '/' is the public landing page (guests are not redirected;
        // authenticated users are sent to /dashboard).
        $this->get('/')->assertStatus(200);

        foreach (['/login', '/register', '/forgot-password', '/offline', '/terms', '/privacy'] as $route) {
            $this->get($route)->assertStatus(200);
        }
    }
}
