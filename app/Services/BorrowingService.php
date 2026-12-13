<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Models\BorrowingRequest;
use App\Models\Item;
use App\Models\User;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Service layer: every rule of the borrowing workflow lives here so that
 * controllers stay thin and the rules are easy to test.
 *
 * Rule violations are reported with a DomainException whose message is safe
 * to show to the user.
 */
class BorrowingService
{
    public const MAX_LOAN_DAYS = 30;

    /** Does an approved/active booking overlap the given date range? */
    public function hasConflict(Item $item, CarbonInterface $from, CarbonInterface $to, ?int $ignoreRequestId = null): bool
    {
        return $item->requests()
            ->whereIn('status', RequestStatus::blockingValues())
            ->when($ignoreRequestId, fn ($q) => $q->where('id', '!=', $ignoreRequestId))
            ->whereDate('pickup_date', '<=', $to->toDateString())
            ->whereDate('return_date', '>=', $from->toDateString())
            ->exists();
    }

    public function create(Item $item, User $borrower, CarbonInterface $pickup, CarbonInterface $return, ?string $message = null): BorrowingRequest
    {
        if ($item->user_id === $borrower->id) {
            throw new DomainException('You cannot borrow your own item.');
        }
        if (! $item->isBorrowable()) {
            throw new DomainException('This item is not available to borrow right now.');
        }
        if ($pickup->lt(today())) {
            throw new DomainException('The pickup date cannot be in the past.');
        }
        if ($return->lt($pickup)) {
            throw new DomainException('The return date must be on or after the pickup date.');
        }
        if ($pickup->diffInDays($return, true) + 1 > self::MAX_LOAN_DAYS) {
            throw new DomainException('Items can be borrowed for at most '.self::MAX_LOAN_DAYS.' days at a time.');
        }

        $alreadyOpen = $item->requests()
            ->where('borrower_id', $borrower->id)
            ->whereIn('status', RequestStatus::openValues())
            ->exists();
        if ($alreadyOpen) {
            throw new DomainException('You already have an open request for this item.');
        }

        if ($this->hasConflict($item, $pickup, $return)) {
            throw new DomainException('This item is already booked for part of that period. Please choose different dates.');
        }

        return $item->requests()->create([
            'borrower_id' => $borrower->id,
            'pickup_date' => $pickup->toDateString(),
            'return_date' => $return->toDateString(),
            'message' => $message ?: null,
            'status' => RequestStatus::Pending->value,
        ]);
    }

    public function approve(BorrowingRequest $request, ?string $note = null): BorrowingRequest
    {
        return DB::transaction(function () use ($request, $note) {
            $request = BorrowingRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->assertStatus($request, [RequestStatus::Pending], 'Only pending requests can be approved.');

            $item = $request->item;
            if (! $item->isBorrowable()) {
                throw new DomainException('Mark the item as available before approving requests.');
            }
            if ($request->return_date->lt(today())) {
                throw new DomainException('The requested dates have already passed. Ask the borrower to send a new request.');
            }
            if ($this->hasConflict($item, $request->pickup_date, $request->return_date, $request->id)) {
                throw new DomainException('Another booking already covers part of these dates.');
            }

            $request->update([
                'status' => RequestStatus::Approved->value,
                'owner_response' => $note ?: null,
                'approved_at' => now(),
            ]);

            // Any other pending request for overlapping dates can no longer be honoured.
            $item->requests()
                ->where('status', RequestStatus::Pending->value)
                ->where('id', '!=', $request->id)
                ->whereDate('pickup_date', '<=', $request->return_date->toDateString())
                ->whereDate('return_date', '>=', $request->pickup_date->toDateString())
                ->update([
                    'status' => RequestStatus::Rejected->value,
                    'owner_response' => 'Declined automatically: the item was booked for these dates.',
                    'updated_at' => now(),
                ]);

            return $request;
        });
    }

    public function reject(BorrowingRequest $request, ?string $reason = null): BorrowingRequest
    {
        $this->assertStatus($request, [RequestStatus::Pending], 'Only pending requests can be rejected.');

        $request->update([
            'status' => RequestStatus::Rejected->value,
            'owner_response' => $reason ?: null,
        ]);

        return $request;
    }

    /** Owner confirms the item has been handed over. */
    public function markPickedUp(BorrowingRequest $request): BorrowingRequest
    {
        $this->assertStatus($request, [RequestStatus::Approved], 'Only approved requests can be marked as picked up.');

        $request->update([
            'status' => RequestStatus::Active->value,
            'picked_up_at' => now(),
        ]);

        return $request;
    }

    /** Owner confirms the item is back. */
    public function markReturned(BorrowingRequest $request): BorrowingRequest
    {
        $this->assertStatus($request, [RequestStatus::Active], 'Only active loans can be marked as returned.');

        $request->update([
            'status' => RequestStatus::Returned->value,
            'returned_at' => now(),
        ]);

        return $request;
    }

    /** Borrower withdraws a request before pickup. */
    public function cancel(BorrowingRequest $request): BorrowingRequest
    {
        $this->assertStatus(
            $request,
            [RequestStatus::Pending, RequestStatus::Approved],
            'Only pending or approved requests can be cancelled.'
        );

        $request->update(['status' => RequestStatus::Cancelled->value]);

        return $request;
    }

    /** @param  RequestStatus[]  $allowed */
    private function assertStatus(BorrowingRequest $request, array $allowed, string $message): void
    {
        if (! in_array($request->status, $allowed, true)) {
            throw new DomainException($message);
        }
    }
}
