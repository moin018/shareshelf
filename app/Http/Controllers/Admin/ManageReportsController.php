<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManageReportsController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', Report::STATUS_OPEN);
        if (! in_array($status, [Report::STATUS_OPEN, Report::STATUS_RESOLVED, Report::STATUS_DISMISSED, 'all'], true)) {
            $status = Report::STATUS_OPEN;
        }

        $reports = Report::query()
            ->with(['item.owner', 'reporter', 'resolver'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $counts = Report::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.reports', compact('reports', 'status', 'counts'));
    }

    /** Mark as resolved, optionally hiding the reported listing. */
    public function resolve(Request $request, Report $report): RedirectResponse
    {
        if ($request->boolean('hide_item')) {
            $report->item->update(['is_hidden' => true]);
        }

        $report->update([
            'status' => Report::STATUS_RESOLVED,
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        return back()->with('success', $request->boolean('hide_item')
            ? 'Report resolved and the listing is now hidden.'
            : 'Report resolved.');
    }

    public function dismiss(Request $request, Report $report): RedirectResponse
    {
        $report->update([
            'status' => Report::STATUS_DISMISSED,
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        return back()->with('success', 'Report dismissed.');
    }
}
