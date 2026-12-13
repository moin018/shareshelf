<?php

namespace App\Http\Controllers;

use App\Models\BorrowingRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $received = fn () => BorrowingRequest::forOwner($user->id);

        $stats = [
            'items' => $user->items()->count(),
            'pending' => $received()->where('status', 'pending')->count(),
            'lent' => $received()->where('status', 'active')->count(),
            'borrowing' => $user->borrowings()->where('status', 'active')->count(),
            'upcoming' => $user->borrowings()->where('status', 'approved')->count(),
            'overdue' => $received()->where('status', 'active')->whereDate('return_date', '<', today()->toDateString())->count(),
        ];

        $incoming = $received()
            ->where('status', 'pending')
            ->with(['item.category', 'borrower'])
            ->oldest()
            ->take(5)
            ->get();

        $mine = $user->borrowings()
            ->whereIn('status', ['pending', 'approved', 'active'])
            ->with(['item.owner', 'item.category'])
            ->orderBy('pickup_date')
            ->take(5)
            ->get();

        return view('dashboard', compact('stats', 'incoming', 'mine'));
    }
}
