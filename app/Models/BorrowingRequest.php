<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BorrowingRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_id',
        'borrower_id',
        'pickup_date',
        'return_date',
        'message',
        'status',
        'owner_response',
        'approved_at',
        'picked_up_at',
        'returned_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'pickup_date' => 'date',
            'return_date' => 'date',
            'approved_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    /** Requests received for items owned by the given user. */
    public function scopeForOwner(Builder $query, int $ownerId): Builder
    {
        return $query->whereHas('item', fn (Builder $q) => $q->where('user_id', $ownerId));
    }

    /** Filter by a status string; ignores unknown values. */
    public function scopeWithStatus(Builder $query, ?string $status): Builder
    {
        if ($status && RequestStatus::tryFrom($status)) {
            return $query->where('status', $status);
        }

        return $query;
    }

    /** Number of days in the loan period (inclusive). */
    public function getDaysAttribute(): int
    {
        return (int) round($this->pickup_date->diffInDays($this->return_date, true)) + 1;
    }

    /** An active loan that should already have been returned. */
    public function getIsOverdueAttribute(): bool
    {
        return $this->status === RequestStatus::Active
            && $this->return_date->lt(today());
    }
}
