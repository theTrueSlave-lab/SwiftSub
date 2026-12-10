<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * H5: changing the transaction PIN requires BOTH the account password and
 * the current PIN, and the current PIN is locked after 3 wrong attempts
 * (same lockout cache keys as purchase PINs, so admin unlock covers it).
 */
class ProfilePinSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
    }

    private function changePin(array $overrides = [])
    {
        return $this->actingAs($this->user)->post('/profile/pin', array_merge([
            'current_password' => 'password',
            'current_pin' => '1234',
            'transaction_pin' => '5678',
            'transaction_pin_confirmation' => '5678',
        ], $overrides));
    }

    public function test_account_password_is_required_in_addition_to_the_current_pin(): void
    {
        $this->changePin(['current_password' => 'wrong-password'])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('1234', (string) $this->user->fresh()->transaction_pin));
    }

    public function test_three_wrong_current_pins_lock_the_pin_change(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->changePin(['current_pin' => '0000'])
                ->assertSessionHasErrors('current_pin');
        }

        // Even the CORRECT PIN + password is refused while locked.
        $this->changePin()
            ->assertSessionHasErrors('current_pin');

        $this->assertTrue(Hash::check('1234', (string) $this->user->fresh()->transaction_pin));
    }

    public function test_correct_password_and_pin_update_the_pin(): void
    {
        $this->changePin()->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('5678', (string) $this->user->fresh()->transaction_pin));
    }
}
