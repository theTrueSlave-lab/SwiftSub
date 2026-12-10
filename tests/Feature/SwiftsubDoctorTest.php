<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * swiftsub:doctor — the self-repair command behind the watchdog cron.
 * Covers the outage modes this deployment has actually hit:
 * boot-cache poisoning (missing provider classes) + stale route cache.
 */
class SwiftsubDoctorTest extends TestCase
{
    use RefreshDatabase;

    private const CACHE_DIR = 'bootstrap/cache';

    protected function tearDown(): void
    {
        foreach (['packages.php', 'services.php', 'routes-v7.php', 'config.php'] as $f) {
            @unlink(base_path(self::CACHE_DIR.'/'.$f));
        }
        parent::tearDown();
    }

    public function test_doctor_passes_when_healthy(): void
    {
        foreach (['packages.php', 'services.php', 'routes-v7.php', 'config.php'] as $f) {
            @unlink(base_path(self::CACHE_DIR.'/'.$f));
        }

        $this->artisan('swiftsub:doctor')->assertSuccessful();
    }

    public function test_doctor_detects_and_removes_poisoned_boot_cache(): void
    {
        // Exactly the Sep-2026 outage shape: a manifest from a build machine
        // with dev packages this vendor/ doesn't have. (Pail itself can't be
        // used as the poison — it IS present in dev installs, so the check
        // would rightly pass. Use a provider nothing installs.)
        file_put_contents(base_path(self::CACHE_DIR.'/packages.php'),
            '<?php return ["providers" => ["Acme\\Missing\\NeverInstalledServiceProvider", "App\\Providers\\AppServiceProvider"], "eager" => [], "deferred" => []];');

        $this->artisan('swiftsub:doctor')
            ->expectsOutputToContain('missing classes')
            ->assertFailed();

        $this->assertFileExists(base_path(self::CACHE_DIR.'/packages.php'), 'diagnose-only must not delete');

        $this->artisan('swiftsub:doctor --fix')->assertFailed(); // still reports the failure…
        $this->assertFileDoesNotExist(base_path(self::CACHE_DIR.'/packages.php'), '…but --fix removed the poison');
    }

    public function test_doctor_valid_boot_cache_is_left_alone(): void
    {
        if (! is_dir(base_path(self::CACHE_DIR))) {
            File::makeDirectory(base_path(self::CACHE_DIR), 0755, true, true);
        }
        file_put_contents(base_path(self::CACHE_DIR.'/packages.php'),
            '<?php return ["providers" => ["App\\Providers\\AppServiceProvider"], "eager" => [], "deferred" => []];');

        $this->artisan('swiftsub:doctor --fix')->assertSuccessful();
        $this->assertFileExists(base_path(self::CACHE_DIR.'/packages.php'), 'a VALID manifest is kept');
    }

    public function test_doctor_flags_default_admin_credentials(): void
    {
        $admin = \App\Models\User::create([
            'name'            => 'SwiftSub Admin',
            'email'           => 'admin@swiftsub.ng',
            'phone'           => '07048773865',
            'password'        => 'admin123',
            'transaction_pin' => '1234',
            'is_active'       => true,
        ]);
        // Privileged attributes are not mass-assignable.
        $admin->forceFill(['tier_level' => 3, 'is_admin' => true])->save();

        $this->artisan('swiftsub:doctor')
            ->expectsOutputToContain('Default admin credential')
            ->assertFailed();
    }

    public function test_doctor_removes_stale_route_cache(): void
    {
        if (! is_dir(base_path(self::CACHE_DIR))) {
            File::makeDirectory(base_path(self::CACHE_DIR), 0755, true, true);
        }
        file_put_contents(base_path(self::CACHE_DIR.'/routes-v7.php'), '<?php return [];');

        $this->artisan('swiftsub:doctor --fix')->assertSuccessful();
        $this->assertFileDoesNotExist(base_path(self::CACHE_DIR.'/routes-v7.php'));
    }
}
