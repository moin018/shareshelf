<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\BorrowingRequest;
use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'users' => User::count(),
            'suspended' => User::where('is_suspended', true)->count(),
            'items' => Item::count(),
            'hidden' => Item::where('is_hidden', true)->count(),
            'open_reports' => Report::where('status', Report::STATUS_OPEN)->count(),
            'requests' => BorrowingRequest::count(),
        ];

        $byStatus = BorrowingRequest::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusRows = collect(RequestStatus::cases())->map(fn (RequestStatus $s) => [
            'status' => $s,
            'total' => (int) ($byStatus[$s->value] ?? 0),
        ]);

        $recentUsers = User::latest()->latest('id')->take(5)->get();
        $openReports = Report::where('status', Report::STATUS_OPEN)
            ->with(['item', 'reporter'])
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'statusRows', 'recentUsers', 'openReports'));
    }
}
