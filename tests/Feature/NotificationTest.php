<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * In-app notification system: admin broadcast, audience targeting,
 * read tracking, and expiry/inactive exclusion.
 */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private NotificationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        // Seeded: demo@swiftsub.ng = tier 1 member, admin@swiftsub.ng = tier 3 admin.
        $this->admin   = User::where('email', 'admin@swiftsub.ng')->firstOrFail();
        $this->member  = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
        $this->service = app(NotificationService::class);
    }

    /* ── Admin broadcasts ──────────────────────────────────────── */

    public function test_admin_can_create_notification_and_it_reaches_audience(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/notifications', [
                'title'    => 'Scheduled maintenance',
                'body'     => 'We will be down for 10 minutes at midnight.',
                'type'     => 'warning',
                'audience' => 'all',
            ])
            ->assertRedirect()
            ->assertSessionHas('admin.success');

        $this->assertDatabaseHas('notifications', [
            'title'    => 'Scheduled maintenance',
            'audience' => 'all',
            'is_active' => true,
        ]);

        // Member sees it on the notifications page and it counts as unread.
        $this->actingAs($this->member)->get('/notifications')
            ->assertOk()
            ->assertSee('Scheduled maintenance');

        $this->assertSame(1, $this->service->unreadCountFor($this->member));
    }

    public function test_audience_and_tier_targeting(): void
    {
        // Tier-2 only: member (tier 1) and admin (tier 3) are both excluded.
        $this->service->create([
            'title' => 'Tier2 perk', 'body' => 'x', 'type' => 'info', 'audience' => 'tier_2',
        ]);

        // One-to-one: member only.
        $this->service->create([
            'title' => 'Just for you', 'body' => 'x', 'type' => 'info',
            'audience' => 'specific_user', 'target_user_id' => $this->member->id,
        ]);

        $this->assertSame(1, $this->service->unreadCountFor($this->member));
        $this->assertSame(0, $this->service->unreadCountFor($this->admin));

        $this->actingAs($this->member)->get('/notifications')
            ->assertSee('Just for you')
            ->assertDontSee('Tier2 perk');
    }

    /* ── Read tracking ─────────────────────────────────────────── */

    public function test_user_can_mark_read_and_mark_all_read(): void
    {
        $a = $this->service->create(['title' => 'One', 'body' => 'b', 'type' => 'info', 'audience' => 'all']);
        $this->service->create(['title' => 'Two', 'body' => 'b', 'type' => 'info', 'audience' => 'all']);

        $this->assertSame(2, $this->service->unreadCountFor($this->member));

        $this->actingAs($this->member)
            ->post("/notifications/{$a->id}/read")
            ->assertRedirect();

        $this->assertDatabaseHas('notification_reads', [
            'notification_id' => $a->id,
            'user_id'         => $this->member->id,
        ]);
        $this->assertSame(1, $this->service->unreadCountFor($this->member));

        $this->actingAs($this->member)
            ->post('/notifications/read-all')
            ->assertRedirect();

        $this->assertSame(0, $this->service->unreadCountFor($this->member));
    }

    /* ── Window & status gates ─────────────────────────────────── */

    public function test_expired_inactive_and_future_notifications_are_excluded(): void
    {
        $this->service->create([
            'title' => 'Expired', 'body' => 'x', 'type' => 'info', 'audience' => 'all',
            'starts_at' => now()->subDays(3), 'expires_at' => now()->subDay(),
        ]);
        Notification::create([
            'title' => 'Paused', 'body' => 'x', 'type' => 'info', 'audience' => 'all',
            'is_active' => false, 'starts_at' => now(),
        ]);
        $this->service->create([
            'title' => 'Tomorrow', 'body' => 'x', 'type' => 'info', 'audience' => 'all',
            'starts_at' => now()->addDay(),
        ]);

        $this->assertSame(0, $this->service->unreadCountFor($this->member));

        $this->actingAs($this->member)->get('/notifications')
            ->assertDontSee('Expired')
            ->assertDontSee('Paused')
            ->assertDontSee('Tomorrow');
    }

    /* ── Access control ────────────────────────────────────────── */

    public function test_admin_can_view_notifications_console(): void
    {
        $this->service->create(['title' => 'Hello admins', 'body' => 'x', 'type' => 'info', 'audience' => 'all']);

        $this->actingAs($this->admin)->get('/admin/notifications')
            ->assertOk()
            ->assertSee('Hello admins')
            ->assertSee('In-App Notifications');
    }

    public function test_regular_user_cannot_access_admin_notification_routes(): void
    {
        $this->actingAs($this->member)
            ->get('/admin/notifications')
            ->assertNotFound();

        $this->actingAs($this->member)
            ->post('/admin/notifications', [
                'title' => 'x', 'body' => 'x', 'type' => 'info', 'audience' => 'all',
            ])
            ->assertNotFound();
    }
}
