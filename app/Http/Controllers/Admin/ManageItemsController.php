<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManageItemsController extends Controller
{
    public function index(Request $request): View
    {
        $items = Item::query()
            ->with(['owner', 'category'])
            ->withCount(['reports as open_reports_count' => fn ($q) => $q->where('status', 'open')])
            ->search($request->query('q'))
            ->when($request->query('filter') === 'hidden', fn ($q) => $q->where('is_hidden', true))
            ->when($request->query('filter') === 'reported', fn ($q) => $q->whereHas('reports', fn ($r) => $r->where('status', 'open')))
            ->latest()
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.items', compact('items'));
    }

    public function toggleHidden(Item $item): RedirectResponse
    {
        $item->is_hidden = ! $item->is_hidden;
        $item->save();

        return back()->with('success', $item->is_hidden
            ? "“{$item->title}” is now hidden from the public."
            : "“{$item->title}” is visible again.");
    }

    public function destroy(Item $item): RedirectResponse
    {
        $title = $item->title;
        $item->delete();

        return back()->with('success', "“{$title}” was deleted.");
    }
}
