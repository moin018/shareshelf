<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function store(Request $request, Item $item): RedirectResponse
    {
        Gate::authorize('report', $item);

        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(Report::REASONS))],
            'details' => ['nullable', 'string', 'max:500'],
        ]);

        $alreadyReported = Report::where('item_id', $item->id)
            ->where('reporter_id', $request->user()->id)
            ->where('status', Report::STATUS_OPEN)
            ->exists();

        if ($alreadyReported) {
            return back()->with('error', 'You have already reported this listing. An administrator will review it.');
        }

        Report::create([
            'item_id' => $item->id,
            'reporter_id' => $request->user()->id,
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
            'status' => Report::STATUS_OPEN,
        ]);

        return back()->with('success', 'Thanks for the report. An administrator will review this listing.');
    }
}
