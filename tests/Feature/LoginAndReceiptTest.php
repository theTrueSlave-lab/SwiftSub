<?php

namespace Tests\Feature;

use App\Mail\LoginAlertMail;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Owner decisions 2026-09-13:
 *  - a login-alert email goes out on EVERY successful login
 *  - receipt PDF download works (live regression: it 505'd) and shows
 *    the tier discount line
 *  - the fund-wallet page shows the PaymentPoint transfer account only
 */
class LoginAndReceiptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['vendor.sandbox' => true, 'paymentpoint.sandbox' => true]);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    private function demo(): User
    {
        return User::where('email', 'demo@swiftsub.ng')->firstOrFail();
    }

    /* ── Login alert email ───────────────────────────────────── */

    public function test_every_login_sends_alert_email_with_ip_and_device(): void
    {
        Mail::fake();

        $this->post('/login', [
            'email'    => 'demo@swiftsub.ng',
            'password' => 'password',
        ])->assertRedirect();

        Mail::assertSent(LoginAlertMail::class, 1);
        Mail::assertSent(LoginAlertMail::class, function (LoginAlertMail $mail) {
            $this->assertSame('demo@swiftsub.ng', $mail->user->email);
            $this->assertNotSame('', $mail->ip);
            $this->assertNotSame('', $mail->device);

            return true;
        });
    }

    public function test_failed_login_sends_no_email(): void
    {
        Mail::fake();

        $this->post('/login', [
            'email'    => 'demo@swiftsub.ng',
            'password' => 'wrong-password',
        ]);

        Mail::assertNothingSent();
    }

    /* ── Receipt PDF download ─────────────────────────────────── */

    private function successfulTransaction(User $user, float $discount = 1.00): Transaction
    {
        return Transaction::create([
            'user_id'           => $user->id,
            'reference'         => 'TXN-'.strtoupper(uniqid()),
            'service_type'      => 'data',
            'amount'            => 295.00,
            'fee'               => 0.00,
            'discount'          => $discount,
            'total_debited'     => 295.00 - $discount,
            'status'            => Transaction::STATUS_SUCCESSFUL,
            'recipient_details' => ['bundle' => '1GB - 30 days', 'phone' => '08167827025'],
            'ip_address'        => '127.0.0.1',
        ]);
    }

    public function test_receipt_downloads_a_valid_pdf(): void
    {
        $user = $this->demo();
        $tx = $this->successfulTransaction($user);

        $response = $this->actingAs($user)
            ->get("/transactions/{$tx->id}/receipt");

        $response->assertOk();
        $this->assertSame(
            'attachment; filename=SwiftSub-Receipt-'.$tx->reference.'.pdf',
            $response->headers->get('content-disposition'),
        );
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertGreaterThan(3000, strlen($response->getContent()), 'real PDF body');
    }

    public function test_receipt_only_for_own_and_successful_transactions(): void
    {
        $user = $this->demo();
        $tx = $this->successfulTransaction($user);
        $tx->forceFill(['status' => Transaction::STATUS_PENDING])->save();

        // Not successful → 404
        $this->actingAs($user)->get("/transactions/{$tx->id}/receipt")->assertNotFound();

        // Belongs to someone else → 404
        $other = User::factory()->create([
            'phone' => '08039998877',
            'transaction_pin' => \Illuminate\Support\Facades\Hash::make('1111'),
        ]);
        $tx->forceFill(['status' => Transaction::STATUS_SUCCESSFUL, 'user_id' => $other->id])->save();
        $this->actingAs($user)->get("/transactions/{$tx->id}/receipt")->assertNotFound();
    }

    public function test_receipt_view_shows_discount_line(): void
    {
        $user = $this->demo();
        $tx = $this->successfulTransaction($user, 5.00); // tier-3 sized discount

        $html = view('transactions.receipt', ['tx' => $tx, 'user' => $user])->render();
        $this->assertStringContainsString('Tier discount', $html);
        $this->assertStringContainsString('₦5.00', $html); // <x-ui.money> renders UTF-8 Naira
    }

    /* ── Fund wallet page: transfer only ─────────────────────── */

    public function test_fund_page_shows_transfer_account_without_card_option(): void
    {
        $user = $this->demo();
        $va = $user->primaryVirtualAccount()->first();
        $this->assertNotNull($va, 'seeded demo user must have a PaymentPoint VA');

        $response = $this->actingAs($user)->get('/wallet/fund');

        $response->assertOk()
            ->assertSee('Bank Transfer')
            ->assertSee($va->account_number)
            ->assertSee($va->bank_name)
            ->assertSee($va->account_name);

        $this->assertStringNotContainsString(
            'Continue to',
            $response->getContent(),
            'card checkout form must be gone from the fund page',
        );
        // (💳 is still used by the Manual Funding section, so only the
        // card-checkout form itself is asserted gone above.)
    }
}
