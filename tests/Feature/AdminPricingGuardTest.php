<?php

namespace Tests\Feature;

use App\Models\ApiProvider;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin pricing overrides must never create loss-making configurations:
 * selling below cost is rejected on create/update, and negative provider
 * markup is rejected.
 */
class AdminPricingGuardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@swiftsub.ng')->firstOrFail();
    }

    public function test_store_rejects_selling_below_cost(): void
    {
        $this->actingAs($this->admin)->post('/admin/services', [
            'category' => 'data',
            'network_or_provider' => 'MTN',
            'name' => 'LOSS-MAKER-TEST',
            'cost_price' => 1000,
            'selling_price' => 500,
        ])->assertSessionHasErrors('selling_price');

        $this->assertSame(0, Service::where('name', 'LOSS-MAKER-TEST')->count());
    }

    public function test_update_rejects_selling_below_cost(): void
    {
        $service = Service::where('category', 'data')->firstOrFail();
        $original = (float) $service->selling_price;

        $this->actingAs($this->admin)->post("/admin/services/{$service->id}/update", [
            'selling_price' => 1,
            'cost_price' => 1000,
            'status' => 'active',
        ])->assertSessionHasErrors('selling_price');

        $this->assertSame($original, (float) $service->fresh()->selling_price);
    }

    public function test_negative_markup_is_rejected(): void
    {
        $provider = ApiProvider::firstOrFail();

        $this->actingAs($this->admin)->post("/admin/providers/{$provider->id}/pricing", [
            'markup_percent' => -5,
        ])->assertSessionHasErrors('markup_percent');
    }
}
