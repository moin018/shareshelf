<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Http\Requests\StoreBorrowingRequest;
use App\Models\BorrowingRequest;
use App\Models\Item;
use App\Services\BorrowingService;
use Carbon\Carbon;
use Closure;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BorrowingRequestController extends Controller
{
    public function __construct(private BorrowingService $service)
    {
    }

    /** "My borrowings": requests I have sent. */
    public function mine(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status');

        $requests = $user->borrowings()
            ->withStatus($status)
            ->with(['item.owner', 'item.category'])
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $counts = $user->borrowings()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('borrowings.index', compact('requests', 'counts', 'status'));
    }

    /** "Requests received": people asking to borrow my items. */
    public function received(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status');

        $requests = BorrowingRequest::forOwner($user->id)
            ->withStatus($status)
            ->with(['item.category', 'borrower'])
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $counts = BorrowingRequest::forOwner($user->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('requests.received', compact('requests', 'counts', 'status'));
    }

    public function store(StoreBorrowingRequest $request, Item $item): RedirectResponse
    {
        try {
            $this->service->create(
                $item,
                $request->user(),
                Carbon::parse($request->validated('pickup_date'))->startOfDay(),
                Carbon::parse($request->validated('return_date'))->startOfDay(),
                $request->validated('message'),
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('borrowings.index')
            ->with('success', 'Request sent. You will see the owner’s answer here.');
    }

    public function approve(Request $request, BorrowingRequest $borrowingRequest): RedirectResponse
    {
        Gate::authorize('respond', $borrowingRequest);
        $note = $this->note($request);

        return $this->run(
            fn () => $this->service->approve($borrowingRequest, $note),
            'Request approved. The borrower can now see your contact details.'
        );
    }

    public function reject(Request $request, BorrowingRequest $borrowingRequest): RedirectResponse
    {
        Gate::authorize('respond', $borrowingRequest);
        $note = $this->note($request);

        return $this->run(
            fn () => $this->service->reject($borrowingRequest, $note),
            'Request rejected.'
        );
    }

    public function pickedUp(BorrowingRequest $borrowingRequest): RedirectResponse
    {
        Gate::authorize('respond', $borrowingRequest);

        return $this->run(
            fn () => $this->service->markPickedUp($borrowingRequest),
            'Marked as picked up. The loan is now active.'
        );
    }

    public function returned(BorrowingRequest $borrowingRequest): RedirectResponse
    {
        Gate::authorize('respond', $borrowingRequest);

        return $this->run(
            fn () => $this->service->markReturned($borrowingRequest),
            'Marked as returned. Thanks for sharing!'
        );
    }

    public function cancel(BorrowingRequest $borrowingRequest): RedirectResponse
    {
        Gate::authorize('cancel', $borrowingRequest);

        return $this->run(
            fn () => $this->service->cancel($borrowingRequest),
            'Request cancelled.'
        );
    }

    private function note(Request $request): ?string
    {
        return $request->validate([
            'owner_response' => ['nullable', 'string', 'max:300'],
        ])['owner_response'] ?? null;
    }

    private function run(Closure $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $success);
    }
}
