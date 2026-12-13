<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManageUsersController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $users = User::query()
            ->withCount(['items', 'borrowings'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->when($request->query('role') === 'admin', fn ($query) => $query->where('role', User::ROLE_ADMIN))
            ->when($request->query('status') === 'suspended', fn ($query) => $query->where('is_suspended', true))
            ->latest()
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.users', compact('users'));
    }

    public function toggleSuspend(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot suspend your own account.');
        }
        if ($user->isAdmin()) {
            return back()->with('error', 'Remove administrator access before suspending this account.');
        }

        $user->is_suspended = ! $user->is_suspended;
        $user->save();

        return back()->with('success', $user->is_suspended
            ? "{$user->name} has been suspended."
            : "{$user->name} can sign in again.");
    }

    public function toggleRole(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot change your own role.');
        }

        $user->role = $user->isAdmin() ? User::ROLE_USER : User::ROLE_ADMIN;
        $user->is_suspended = false;
        $user->save();

        return back()->with('success', $user->isAdmin()
            ? "{$user->name} is now an administrator."
            : "{$user->name} is now a regular member.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }
        if ($user->isAdmin()) {
            return back()->with('error', 'Remove administrator access before deleting this account.');
        }

        // Delete items one by one so their photo files are removed too.
        $user->items()->get()->each->delete();
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User and their listings were deleted.');
    }
}
