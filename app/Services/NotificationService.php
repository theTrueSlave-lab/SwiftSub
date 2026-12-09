<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\NotificationRead;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Single entry point for the in-app notification system.
 *
 * Read-side helpers are used by the user-facing controller and the shared
 * header (bell + unread badge); create() is used by the admin controller.
 * Pure DB work — never touches wallets, vendors or purchase flows.
 */
class NotificationService
{
    /** Live notifications visible to this user (audience + window). */
    public function visibleFor(User $user)
    {
        return Notification::active()->forUser($user);
    }

    public function unreadCountFor(User $user): int
    {
        return $this->visibleFor($user)
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $user->id))
            ->count();
    }

    /** Latest unread notifications for the header dropdown. */
    public function unreadFor(User $user, $limit = 20): Collection
    {
        return $this->visibleFor($user)
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /** Paginated history (read + unread) for the full notifications page. */
    public function pageFor(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return $this->visibleFor($user)
            ->with(['reads' => fn ($q) => $q->where('user_id', $user->id)])
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function isReadBy(Notification $notification, User $user): bool
    {
        return NotificationRead::where('notification_id', $notification->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    public function markRead(User $user, Notification $notification): void
    {
        NotificationRead::firstOrCreate(
            ['notification_id' => $notification->id, 'user_id' => $user->id],
            ['read_at' => now()],
        );
    }

    /** Marks everything currently visible & unread as read. Returns count. */
    public function markAllRead(User $user): int
    {
        $ids = $this->visibleFor($user)
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $user->id))
            ->pluck('id');

        $stamp = now();
        $rows = $ids->map(fn ($id) => [
            'notification_id' => $id,
            'user_id'         => $user->id,
            'read_at'         => $stamp,
            'created_at'      => $stamp,
            'updated_at'      => $stamp,
        ])->all();

        foreach (array_chunk($rows, 500) as $chunk) {
            NotificationRead::insert($chunk);
        }

        return count($rows);
    }

    /** Admin entry point — defaults applied so a bare form post just works. */
    public function create(array $data): Notification
    {
        $data['starts_at'] = $data['starts_at'] ?? now();
        $data['is_active'] = $data['is_active'] ?? true;

        if (($data['audience'] ?? Notification::AUDIENCE_ALL) !== Notification::AUDIENCE_SPECIFIC_USER) {
            $data['target_user_id'] = null;
        }

        return Notification::create($data);
    }
}
