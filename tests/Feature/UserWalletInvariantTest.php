<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * INVARIANT: every user always has a wallet — the dashboard and every
 * service page rely on it. Guards the admin-account crash seen on a
 * local deployment ("main_balance on null" at dashboard.blade.php:32).
 */
class UserWalletInvariantTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_model_creation_gets_a_wallet_automatically(): void
    {
        $user = User::create([
            'name' => 'Direct Create', 'email' => 'direct@test.ng', 'phone' => '08000000001',
            'password' => Hash::make('x'), 'transaction_pin' => Hash::make('1234'),
        ]);

        $this->assertInstanceOf(Wallet::class, $user->fresh()->wallet);
    }

    public function test_seeded_admin_account_has_a_wallet(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $admin = User::where('email', 'admin@swiftsub.ng')->firstOrFail();
        $this->assertNotNull($admin->wallet, 'seeded admin must have a wallet');
        $this->assertDatabaseHas('wallets', ['user_id' => $admin->id]);
    }

    public function test_registration_flow_produces_a_wallet(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->withoutExceptionHandling();
        $resp = $this->post('/register', [
            'name' => 'Reg User', 'email' => 'reg@test.ng', 'phone' => '08000000002',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'transaction_pin' => '4321', 'transaction_pin_confirmation' => '4321',
            'terms' => '1',
        ]);

        $user = User::where('email', 'reg@test.ng')->first();
        $this->assertNotNull($user, 'registration should create the user');
        $this->assertNotNull($user->wallet);
    }

    public function test_admin_can_view_the_user_dashboard(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'admin@swiftsub.ng')->firstOrFail();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Main Wallet Balance');
    }
}
