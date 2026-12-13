<?php

namespace App\Policies;

use App\Models\BorrowingRequest;
use App\Models\User;

class BorrowingRequestPolicy
{
    /** Approve, reject, mark as picked up or returned: the item's owner only. */
    public function respond(User $user, BorrowingRequest $request): bool
    {
        return $user->id === $request->item->user_id;
    }

    /** Only the borrower can withdraw their own request. */
    public function cancel(User $user, BorrowingRequest $request): bool
    {
        return $user->id === $request->borrower_id;
    }
}
