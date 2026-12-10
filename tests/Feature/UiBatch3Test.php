<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Batch 3 (landing/auth/admin) UI gates:
 *  - landing is Vite-powered with no Google Fonts or inline <style>
 *  - auth forms have explicit <label for> ↔ id associations and 16px inputs
 *  - profile explains the password + PIN requirement
 *  - admin finance charts are self-hosted (no jsDelivr)
 *  - repo-wide: no CDN, no alert(), no <style> in customer/auth/landing views
 */
class UiBatch3Test extends TestCase
{
    use RefreshDatabase;

    public function test_landing_renders_via_vite_without_google_fonts_or_inline_style(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('/build/assets/', escape: false)
            ->assertDontSee('fonts.googleapis.com')
            ->assertDontSee('<style', escape: false)
            ->assertSee('What you can do with SwiftSub')
            ->assertSee('Cheap Data Bundle, Affordable Airtime');

        $response->assertSee('href="/login"', escape: false);
        $response->assertSee('href="/register"', escape: false);
    }

    public function test_login_inputs_have_associated_labels_and_16px_text(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertLabelsMatchInputs($html);
        $this->assertStringContainsString('text-base', $html);
        $this->assertStringContainsString('name="email"', $html);
        $this->assertStringContainsString('name="password"', $html);
    }

    public function test_register_is_sectioned_and_inputs_have_associated_labels(): void
    {
        $response = $this->get('/register');
        $response->assertOk()
            ->assertSee('1 · Account Details')
            ->assertSee('2 · Security')
            ->assertSee('3 · Referral Code');

        $html = $response->getContent();
        $this->assertLabelsMatchInputs($html);
        $this->assertStringContainsString('text-base', $html);

        foreach (['name', 'email', 'phone', 'password', 'password_confirmation', 'transaction_pin', 'transaction_pin_confirmation', 'referral_code', 'terms'] as $field) {
            $this->assertStringContainsString('name="'.$field.'"', $html, "missing field {$field}");
        }
    }

    public function test_profile_explains_password_plus_pin_and_lockout(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertSee('Why we ask for your password AND your current PIN')
            ->assertSee('unlocked phone')
            ->assertSee('3 wrong PIN attempts lock PIN changes for 15 minutes');
    }

    public function test_admin_finance_pages_use_self_hosted_charts(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'admin@swiftsub.ng')->firstOrFail();

        foreach (['/admin/finance', '/admin/finance/dashboard'] as $url) {
            $response = $this->actingAs($admin)->get($url);

            $response->assertOk()->assertDontSee('cdn.jsdelivr.net');

            // The self-hosted Vite chart bundle is referenced (hashed name).
            $this->assertMatchesRegularExpression(
                '#/build/assets/charts-[A-Za-z0-9_-]+\.js#',
                $response->getContent(),
                "charts Vite entry missing on {$url}",
            );
        }
    }

    public function test_repo_has_no_external_cdns_or_alert_calls_in_views(): void
    {
        foreach ($this->viewFiles() as $file) {
            $contents = file_get_contents($file);

            foreach (['fonts.googleapis.com', 'fonts.gstatic.com', 'cdn.jsdelivr.net', 'unpkg.com', 'cdnjs.cloudflare.com'] as $cdn) {
                $this->assertStringNotContainsString($cdn, $contents, "external CDN {$cdn} in {$file}");
            }

            $this->assertStringNotContainsString('alert(', $contents, "alert() in {$file}");
        }
    }

    public function test_customer_auth_and_landing_views_have_no_inline_style_blocks(): void
    {
        $pdfTemplates = [
            'transactions/receipt.blade.php',
            'transactions/statement.blade.php',
            'pricelist.blade.php',
        ];

        foreach ($this->viewFiles() as $file) {
            $relative = str_replace(resource_path('views').'/', '', $file);

            if (in_array($relative, $pdfTemplates, true)) {
                continue; // dompdf templates cannot use Tailwind
            }

            $this->assertStringNotContainsString('<style', file_get_contents($file), "inline <style> in {$relative}");
        }
    }

    /** @return string[] */
    private function viewFiles(): array
    {
        $files = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($it as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $files[] = $file->getPathname();
            }
        }
        sort($files);

        return $files;
    }

    private function assertLabelsMatchInputs(string $html): void
    {
        preg_match_all('/<label[^>]*\bfor="([^"]+)"/', $html, $m);

        $this->assertNotEmpty($m[1], 'no <label for> found');

        foreach (array_unique($m[1]) as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $html, "label for=\"{$id}\" has no matching input id");
        }
    }
}
