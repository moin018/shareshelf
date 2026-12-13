<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\User;

class ItemPolicy
{
    /** Owners edit their own listings. */
    public function update(User $user, Item $item): bool
    {
        return $user->id === $item->user_id;
    }

    /** Owners delete their own listings; admins can remove any listing. */
    public function delete(User $user, Item $item): bool
    {
        return $user->id === $item->user_id || $user->isAdmin();
    }

    /** Anyone except the owner may ask to borrow a listed, available item. */
    public function borrow(User $user, Item $item): bool
    {
        return $user->id !== $item->user_id && $item->isBorrowable();
    }

    public function report(User $user, Item $item): bool
    {
        return $user->id !== $item->user_id;
    }
}
