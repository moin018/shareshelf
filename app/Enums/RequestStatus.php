<?php

namespace App\Enums;

/**
 * Lifecycle of a borrowing request.
 *
 * pending -> approved -> active -> returned
 *         \-> rejected
 * pending/approved -> cancelled (by the borrower)
 */
enum RequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Active = 'active';
    case Returned = 'returned';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Approved => 'Approved',
            self::Active => 'Active',
            self::Returned => 'Returned',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'bi-hourglass-split',
            self::Approved => 'bi-check2-circle',
            self::Active => 'bi-arrow-left-right',
            self::Returned => 'bi-box-arrow-in-down',
            self::Rejected => 'bi-x-circle',
            self::Cancelled => 'bi-slash-circle',
        };
    }

    /** Statuses that reserve the item for a date range. */
    public static function blockingValues(): array
    {
        return [self::Approved->value, self::Active->value];
    }

    /** Statuses that count as "still open" for a borrower. */
    public static function openValues(): array
    {
        return [self::Pending->value, self::Approved->value, self::Active->value];
    }

    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
