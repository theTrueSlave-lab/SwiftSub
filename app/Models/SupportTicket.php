<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $transaction_id
 * @property string $subject
 * @property string $message
 * @property string $status open|answered|closed
 * @property string|null $admin_reply
 * @property string|null $replied_at
 */
class SupportTicket extends Model
{
    public const STATUS_OPEN     = 'open';
    public const STATUS_ANSWERED = 'answered';
    public const STATUS_CLOSED   = 'closed';

    protected $fillable = [
        'user_id', 'transaction_id', 'subject', 'message',
        'status', 'admin_reply', 'replied_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'replied_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
