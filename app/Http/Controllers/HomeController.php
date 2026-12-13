<?php

namespace App\Http\Controllers;

use App\Models\BorrowingRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount(['items' => fn ($q) => $q->where('is_hidden', false)])
            ->orderBy('name')
            ->get();

        $latest = Item::visible()
            ->with(['category', 'owner', 'activeLoan'])
            ->latest()
            ->latest('id')
            ->take(8)
            ->get();

        $stats = [
            'items' => Item::visible()->count(),
            'members' => User::count(),
            'loans' => BorrowingRequest::where('status', 'returned')->count(),
        ];

        return view('home', compact('categories', 'latest', 'stats'));
    }
}
