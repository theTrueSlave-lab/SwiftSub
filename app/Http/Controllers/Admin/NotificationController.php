<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin console for broadcasting in-app notifications.
 * Shape mirrors Admin\ExpenseController: index / store / update / toggle / destroy.
 */
class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(): View
    {
        return view('admin.notifications.index', [
            'notifications' => Notification::with('creator')->withCount('reads')
                ->orderByDesc('created_at')
                ->paginate(20)
                ->withQueryString(),
            'types'     => Notification::TYPES,
            'audiences' => Notification::AUDIENCES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(array_merge($this->rules(), [
            'send_email' => ['nullable', 'boolean'],
        ]));

        $notification = $this->notifications->create([
            'title'          => $validated['title'],
            'body'           => $validated['body'],
            'type'           => $validated['type'],
            'audience'       => $validated['audience'],
            'target_user_id' => $validated['target_user_id'] ?? null,
            'starts_at'      => $validated['starts_at'] ?? now(),
            'expires_at'     => $validated['expires_at'] ?? null,
            'is_active'      => true,
            'created_by'     => $request->user()->id,
        ]);

        // NEW: Send email broadcast if requested
        if (!empty($validated['send_email'])) {
            $count = $this->sendEmailBroadcast($notification);
            return back()->with('admin.success',
                "Notification \"{$notification->title}\" published to {$this->audienceLabel($notification->audience)} and emailed to {$count} user(s).");
        }

        return back()->with('admin.success',
            "Notification \"{$notification->title}\" published to {$this->audienceLabel($notification->audience)}.");
    }

    public function update(Request $request, Notification $notification): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $notification->update([
            'title'          => $validated['title'],
            'body'           => $validated['body'],
            'type'           => $validated['type'],
            'audience'       => $validated['audience'],
            'target_user_id' => ($validated['audience'] === Notification::AUDIENCE_SPECIFIC_USER)
                ? ($validated['target_user_id'] ?? null)
                : null,
            'starts_at'      => $validated['starts_at'] ?? $notification->starts_at,
            'expires_at'     => $validated['expires_at'] ?? null,
        ]);

        return back()->with('admin.success', "Notification \"{$notification->title}\" updated.");
    }

    public function toggle(Notification $notification): RedirectResponse
    {
        $notification->update(['is_active' => ! $notification->is_active]);

        return back()->with('admin.success',
            "Notification \"{$notification->title}\" ".($notification->is_active ? 'activated.' : 'deactivated.'));
    }

    public function destroy(Notification $notification): RedirectResponse
    {
        $title = $notification->title;
        $notification->delete(); // reads cascade at DB level

        return back()->with('admin.success', "Notification \"{$title}\" deleted.");
    }

    public function email(Notification $notification): RedirectResponse
    {
        $count = $this->sendEmailBroadcast($notification);

        return back()->with('admin.success',
            "Notification \"{$notification->title}\" emailed to {$count} user(s) ({$this->audienceLabel($notification->audience)}).");
    }

    /* ── Internals ─────────────────────────────────────────────── */

    private function rules(): array
    {
        return [
            'title'          => ['required', 'string', 'max:120'],
            'body'           => ['required', 'string', 'max:1000'],
            'type'           => ['required', 'in:' . implode(',', Notification::TYPES)],
            'audience'       => ['required', 'in:' . implode(',', Notification::AUDIENCES)],
            'target_user_id' => ['nullable', 'required_if:audience,' . Notification::AUDIENCE_SPECIFIC_USER, 'integer', 'exists:users,id'],
            'starts_at'      => ['nullable', 'date'],
            'expires_at'     => ['nullable', 'date'],
            'send_email'     => ['nullable', 'boolean'],
        ];
    }

    private function sendEmailBroadcast(Notification $notification): int
    {
        $query = \App\Models\User::query();

        // Filter by audience
        $query->when($notification->audience === Notification::AUDIENCE_SPECIFIC_USER, function ($q) use ($notification) {
            $q->where('id', $notification->target_user_id);
        })->when($notification->audience === Notification::AUDIENCE_TIER_1, function ($q) {
            $q->where('tier_level', 1);
        })->when($notification->audience === Notification::AUDIENCE_TIER_2, function ($q) {
            $q->where('tier_level', 2);
        })->when($notification->audience === Notification::AUDIENCE_TIER_3, function ($q) {
            $q->where('tier_level', 3);
        });

        $count = 0;
        // Chunk to avoid memory issues for large user bases
        $query->chunkById(200, function ($users) use ($notification, &$count) {
            foreach ($users as $user) {
                try {
                    \Illuminate\Support\Facades\Mail::to($user->email)->queue(new \App\Mail\BroadcastNotificationMail($notification, $user));
                    $count++;
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error("Broadcast email failed for user {$user->id}: ".$e->getMessage());
                }
            }
        });

        \Illuminate\Support\Facades\Log::info("Broadcast notification #{$notification->id} emailed to {$count} users", [
            'title' => $notification->title,
            'audience' => $notification->audience,
        ]);

        return $count;
    }

    private function audienceLabel(string $audience): string
    {
        return match ($audience) {
            Notification::AUDIENCE_ALL => 'all users',
            Notification::AUDIENCE_SPECIFIC_USER => 'one user',
            default => strtoupper(str_replace('_', ' ', $audience)),
        };
    }
}
