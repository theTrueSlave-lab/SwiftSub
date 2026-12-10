<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_recent_transactions_with_status_and_view_all(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();

        foreach (['processing', 'successful'] as $i => $status) {
            Transaction::create([
                'user_id' => $user->id,
                'reference' => 'DASH-RECENT-'.$i,
                'service_type' => 'data',
                'amount' => '500.00',
                'total_debited' => '500.00',
                'status' => $status,
                'recipient_details' => ['bundle' => '1GB', 'phone' => '08031234567'],
            ]);
        }

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Recent Activity')
            ->assertSee('View all')
            ->assertSee('DASH-RECENT-0')
            ->assertSee('Processing')
            ->assertSee('Successful')
            ->assertSee(route('transactions.index'));
    }

    public function test_dashboard_has_no_inline_script_blocks(): void
    {
        $source = file_get_contents(resource_path('views/dashboard.blade.php'));

        $this->assertStringNotContainsString('<script', $source, 'PWA install JS must live in resources/js/app.js');
        $this->assertStringContainsString('x-data="pwaInstall"', $source);
    }

    public function test_dashboard_dva_card_precedes_secondary_banners(): void
    {
        $source = file_get_contents(resource_path('views/dashboard.blade.php'));

        $dva = strpos($source, 'PaymentPoint Dedicated Virtual Account');
        $whatsapp = strpos($source, 'WhatsApp quick-purchase banner');

        $this->assertNotFalse($dva);
        $this->assertNotFalse($whatsapp);
        $this->assertLessThan($whatsapp, $dva, 'the DVA funding card must dominate the visual hierarchy');
    }
}
