<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Http\Requests\ItemRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ItemController extends Controller
{
    /** Public browse page with search and filters. */
    public function index(Request $request): View
    {
        $sort = $request->query('sort', 'newest');

        $items = Item::visible()
            ->with(['category', 'owner', 'activeLoan'])
            ->search($request->query('q'))
            ->when($request->filled('category'), function ($q) use ($request) {
                $q->whereHas('category', fn ($c) => $c->where('slug', $request->query('category')));
            })
            ->when($request->filled('condition'), fn ($q) => $q->where('item_condition', $request->query('condition')))
            ->when($request->boolean('available'), fn ($q) => $q->where('is_available', true))
            ->when($sort === 'oldest', fn ($q) => $q->oldest()->oldest('id'))
            ->when($sort === 'az', fn ($q) => $q->orderBy('title'))
            ->when(! in_array($sort, ['oldest', 'az'], true), fn ($q) => $q->latest()->latest('id'))
            ->paginate(9)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('items.index', compact('items', 'categories'));
    }

    public function show(Request $request, Item $item): View
    {
        $user = $request->user();
        $isOwner = $user && $user->id === $item->user_id;

        // Items hidden by an admin are only visible to their owner and to admins.
        if ($item->is_hidden && ! $isOwner && ! ($user && $user->isAdmin())) {
            abort(404);
        }

        $item->load(['owner', 'category', 'activeLoan']);

        $booked = $item->requests()
            ->whereIn('status', RequestStatus::blockingValues())
            ->whereDate('return_date', '>=', today()->toDateString())
            ->orderBy('pickup_date')
            ->get(['pickup_date', 'return_date']);

        $existing = $user && ! $isOwner
            ? $item->requests()->where('borrower_id', $user->id)->whereIn('status', RequestStatus::openValues())->latest()->first()
            : null;

        $pendingCount = $isOwner ? $item->requests()->where('status', 'pending')->count() : 0;

        $alreadyReported = $user
            ? Report::where('item_id', $item->id)->where('reporter_id', $user->id)->where('status', Report::STATUS_OPEN)->exists()
            : false;

        $related = Item::visible()
            ->where('category_id', $item->category_id)
            ->where('id', '!=', $item->id)
            ->with(['category', 'owner', 'activeLoan'])
            ->latest()
            ->take(4)
            ->get();

        $ownerItemCount = $item->owner->items()->where('is_hidden', false)->count();

        return view('items.show', compact(
            'item', 'isOwner', 'booked', 'existing', 'pendingCount', 'alreadyReported', 'related', 'ownerItemCount'
        ));
    }

    /** "My items" dashboard. */
    public function mine(Request $request): View
    {
        $items = $request->user()->items()
            ->with(['category', 'activeLoan'])
            ->withCount(['requests as pending_count' => fn ($q) => $q->where('status', 'pending')])
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('items.mine', compact('items'));
    }

    public function create(): View
    {
        return view('items.create', [
            'item' => new Item(['is_available' => true, 'item_condition' => 'good']),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(ItemRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['title', 'description', 'category_id', 'item_condition']);
        $data['is_available'] = $request->boolean('is_available');

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('items', 'public');
        }

        $item = $request->user()->items()->create($data);

        return redirect()->route('items.show', $item)->with('success', 'Your item is now listed.');
    }

    public function edit(Item $item): View
    {
        Gate::authorize('update', $item);

        return view('items.edit', [
            'item' => $item,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(ItemRequest $request, Item $item): RedirectResponse
    {
        Gate::authorize('update', $item);

        $data = $request->safe()->only(['title', 'description', 'category_id', 'item_condition']);
        $data['is_available'] = $request->boolean('is_available');

        if ($request->hasFile('photo')) {
            $this->deletePhoto($item);
            $data['photo_path'] = $request->file('photo')->store('items', 'public');
        } elseif ($request->boolean('remove_photo')) {
            $this->deletePhoto($item);
            $data['photo_path'] = null;
        }

        $item->update($data);

        return redirect()->route('items.show', $item)->with('success', 'Item updated.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        $inUse = $item->requests()->whereIn('status', RequestStatus::blockingValues())->exists();
        if ($inUse) {
            return back()->with('error', 'This item has an approved booking or is currently on loan. Finish or cancel it before deleting the listing.');
        }

        $item->delete(); // the model's deleting hook removes the photo file

        return redirect()->route('items.mine')->with('success', 'Item deleted.');
    }

    /** Quick on/off switch from the "My items" list. */
    public function toggleAvailability(Item $item): RedirectResponse
    {
        Gate::authorize('update', $item);

        $item->update(['is_available' => ! $item->is_available]);

        return back()->with('success', $item->is_available
            ? "“{$item->title}” is available to borrow again."
            : "“{$item->title}” is hidden from borrowers until you turn it back on.");
    }

    private function deletePhoto(Item $item): void
    {
        if ($item->photo_path) {
            Storage::disk('public')->delete($item->photo_path);
        }
    }
}
