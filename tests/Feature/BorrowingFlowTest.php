<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Models\BorrowingRequest;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BorrowingFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $borrower;
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['name' => 'Olivia Owner']);
        $this->borrower = User::factory()->create(['name' => 'Bilal Borrower']);
        $this->item = Item::factory()->create(['user_id' => $this->owner->id, 'title' => 'Projector']);
    }

    private function dates(int $from = 2, int $to = 4): array
    {
        return [
            'pickup_date' => today()->addDays($from)->toDateString(),
            'return_date' => today()->addDays($to)->toDateString(),
            'message' => 'Please and thank you',
        ];
    }

    private function makeRequest(RequestStatus $status = RequestStatus::Pending, int $from = 2, int $to = 4, ?User $borrower = null): BorrowingRequest
    {
        return BorrowingRequest::factory()->status($status)->between(
            today()->addDays($from)->toDateString(),
            today()->addDays($to)->toDateString(),
        )->create([
            'item_id' => $this->item->id,
            'borrower_id' => ($borrower ?? $this->borrower)->id,
        ]);
    }

    /* ----------------------------------------------------------- sending requests */

    public function test_guest_is_sent_to_login_when_requesting(): void
    {
        $this->post(route('requests.store', $this->item), $this->dates())->assertRedirect(route('login'));
    }

    public function test_borrower_can_send_a_request(): void
    {
        $this->actingAs($this->borrower)
            ->post(route('requests.store', $this->item), $this->dates())
            ->assertRedirect(route('borrowings.index'))
            ->assertSessionHas('success');

        $request = BorrowingRequest::firstOrFail();
        $this->assertSame(RequestStatus::Pending, $request->status);
        $this->assertSame($this->borrower->id, $request->borrower_id);
        $this->assertSame($this->item->id, $request->item_id);
        $this->assertSame(3, $request->days);
    }

    public function test_item_page_shows_request_form_to_borrowers(): void
    {
        $this->actingAs($this->borrower)->get(route('items.show', $this->item))
            ->assertOk()->assertSee('Request to borrow')->assertSee('Send request');
    }

    public function test_owner_cannot_borrow_their_own_item(): void
    {
        $this->actingAs($this->owner)
            ->post(route('requests.store', $this->item), $this->dates())
            ->assertSessionHas('error');

        $this->assertDatabaseCount('borrowing_requests', 0);
    }

    public function test_pickup_date_cannot_be_in_the_past(): void
    {
        $this->actingAs($this->borrower)
            ->post(route('requests.store', $this->item), [
                'pickup_date' => today()->subDay()->toDateString(),
                'return_date' => today()->addDay()->toDateString(),
            ])->assertSessionHasErrors('pickup_date');
    }

    public function test_return_date_cannot_be_before_pickup(): void
    {
        $this->actingAs($this->borrower)
            ->post(route('requests.store', $this->item), $this->dates(5, 3))
            ->assertSessionHasErrors('return_date');
    }

    public function test_loan_length_is_limited(): void
    {
        $this->actingAs($this->borrower)
            ->post(route('requests.store', $this->item), $this->dates(1, 45))
            ->assertSessionHasErrors('return_date');
    }

    public function test_dates_are_required(): void
    {
        $this->actingAs($this->borrower)
            ->post(route('requests.store', $this->item), [])
            ->assertSessionHasErrors(['pickup_date', 'return_date']);
    }

    public function test_paused_or_hidden_items_cannot_be_requested(): void
    {
        $this->item->update(['is_available' => false]);
        $this->actingAs($this->borrower)->post(route('requests.store', $this->item), $this->dates())->assertSessionHas('error');

        $this->item->update(['is_available' => true, 'is_hidden' => true]);
        $this->actingAs($this->borrower)->post(route('requests.store', $this->item), $this->dates())->assertSessionHas('error');

        $this->assertDatabaseCount('borrowing_requests', 0);
    }

    public function test_cannot_send_a_second_open_request_for_the_same_item(): void
    {
        $this->makeRequest(RequestStatus::Pending, 10, 12);

        $this->actingAs($this->borrower)
            ->post(route('requests.store', $this->item), $this->dates(20, 22))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('borrowing_requests', 1);
    }

    public function test_dates_overlapping_an_approved_booking_are_rejected(): void
    {
        $other = User::factory()->create();
        $this->makeRequest(RequestStatus::Approved, 3, 6, $other);

        $this->actingAs($this->borrower)
            ->post(route('requests.store', $this->item), $this->dates(5, 8))
            ->assertSessionHas('error');
        $this->assertDatabaseCount('borrowing_requests', 1);

        // The day after the booking ends is fine.
        $this->actingAs($this->borrower)
            ->post(route('requests.store', $this->item), $this->dates(7, 8))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('borrowing_requests', 2);
    }

    public function test_pending_requests_do_not_block_other_borrowers(): void
    {
        $other = User::factory()->create();
        $this->makeRequest(RequestStatus::Pending, 3, 6, $other);

        $this->actingAs($this->borrower)
            ->post(route('requests.store', $this->item), $this->dates(3, 6))
            ->assertSessionHas('success');
    }

    /* ------------------------------------------------------------ owner decisions */

    public function test_owner_can_approve_a_request(): void
    {
        $request = $this->makeRequest();

        $this->actingAs($this->owner)
            ->patch(route('requests.approve', $request), ['owner_response' => 'Pick it up at my gate'])
            ->assertSessionHas('success');

        $request->refresh();
        $this->assertSame(RequestStatus::Approved, $request->status);
        $this->assertSame('Pick it up at my gate', $request->owner_response);
        $this->assertNotNull($request->approved_at);
    }

    public function test_approving_declines_overlapping_pending_requests(): void
    {
        $winner = $this->makeRequest(RequestStatus::Pending, 3, 6);
        $clash = $this->makeRequest(RequestStatus::Pending, 5, 8, User::factory()->create());
        $later = $this->makeRequest(RequestStatus::Pending, 10, 12, User::factory()->create());

        $this->actingAs($this->owner)->patch(route('requests.approve', $winner));

        $this->assertSame(RequestStatus::Approved, $winner->fresh()->status);
        $this->assertSame(RequestStatus::Rejected, $clash->fresh()->status);
        $this->assertSame(RequestStatus::Pending, $later->fresh()->status);
    }

    public function test_approval_is_blocked_when_dates_clash_with_an_existing_booking(): void
    {
        $this->makeRequest(RequestStatus::Approved, 3, 6, User::factory()->create());
        $clash = $this->makeRequest(RequestStatus::Pending, 5, 8);

        $this->actingAs($this->owner)->patch(route('requests.approve', $clash))->assertSessionHas('error');

        $this->assertSame(RequestStatus::Pending, $clash->fresh()->status);
    }

    public function test_owner_can_reject_a_request_with_a_reason(): void
    {
        $request = $this->makeRequest();

        $this->actingAs($this->owner)
            ->patch(route('requests.reject', $request), ['owner_response' => 'Need it that week'])
            ->assertSessionHas('success');

        $this->assertSame(RequestStatus::Rejected, $request->fresh()->status);
        $this->assertSame('Need it that week', $request->fresh()->owner_response);
    }

    public function test_only_the_owner_can_respond_to_a_request(): void
    {
        $request = $this->makeRequest();
        $stranger = User::factory()->create();

        foreach (['approve', 'reject', 'picked-up', 'returned'] as $action) {
            $this->actingAs($stranger)->patch(route("requests.$action", $request))->assertForbidden();
            $this->actingAs($this->borrower)->patch(route("requests.$action", $request))->assertForbidden();
        }

        $this->assertSame(RequestStatus::Pending, $request->fresh()->status);
    }

    /* ------------------------------------------------------------- full lifecycle */

    public function test_full_lifecycle_pending_to_returned(): void
    {
        $this->actingAs($this->borrower)->post(route('requests.store', $this->item), $this->dates());
        $request = BorrowingRequest::firstOrFail();

        $this->actingAs($this->owner)->patch(route('requests.approve', $request));
        $this->assertSame(RequestStatus::Approved, $request->fresh()->status);

        $this->actingAs($this->owner)->patch(route('requests.picked-up', $request))->assertSessionHas('success');
        $request->refresh();
        $this->assertSame(RequestStatus::Active, $request->status);
        $this->assertNotNull($request->picked_up_at);

        $this->actingAs($this->owner)->patch(route('requests.returned', $request))->assertSessionHas('success');
        $request->refresh();
        $this->assertSame(RequestStatus::Returned, $request->status);
        $this->assertNotNull($request->returned_at);
    }

    public function test_invalid_transitions_are_refused(): void
    {
        $pending = $this->makeRequest(RequestStatus::Pending);

        $this->actingAs($this->owner)->patch(route('requests.returned', $pending))->assertSessionHas('error');
        $this->actingAs($this->owner)->patch(route('requests.picked-up', $pending))->assertSessionHas('error');
        $this->assertSame(RequestStatus::Pending, $pending->fresh()->status);

        $returned = $this->makeRequest(RequestStatus::Returned, -6, -3);
        $this->actingAs($this->owner)->patch(route('requests.approve', $returned))->assertSessionHas('error');
        $this->assertSame(RequestStatus::Returned, $returned->fresh()->status);
    }

    public function test_active_loan_past_its_return_date_is_overdue(): void
    {
        $overdue = $this->makeRequest(RequestStatus::Active, -5, -1);
        $current = $this->makeRequest(RequestStatus::Active, -1, 3, User::factory()->create());

        $this->assertTrue($overdue->is_overdue);
        $this->assertFalse($current->is_overdue);
    }

    /* ------------------------------------------------------------------ cancelling */

    public function test_borrower_can_cancel_pending_and_approved_requests(): void
    {
        $pending = $this->makeRequest(RequestStatus::Pending, 2, 3);
        $approved = $this->makeRequest(RequestStatus::Approved, 8, 9);

        $this->actingAs($this->borrower)->patch(route('requests.cancel', $pending))->assertSessionHas('success');
        $this->actingAs($this->borrower)->patch(route('requests.cancel', $approved))->assertSessionHas('success');

        $this->assertSame(RequestStatus::Cancelled, $pending->fresh()->status);
        $this->assertSame(RequestStatus::Cancelled, $approved->fresh()->status);
    }

    public function test_active_loans_cannot_be_cancelled(): void
    {
        $active = $this->makeRequest(RequestStatus::Active, -1, 2);

        $this->actingAs($this->borrower)->patch(route('requests.cancel', $active))->assertSessionHas('error');
        $this->assertSame(RequestStatus::Active, $active->fresh()->status);
    }

    public function test_only_the_borrower_can_cancel(): void
    {
        $request = $this->makeRequest();

        $this->actingAs($this->owner)->patch(route('requests.cancel', $request))->assertForbidden();
        $this->actingAs(User::factory()->create())->patch(route('requests.cancel', $request))->assertForbidden();
    }

    /* ---------------------------------------------------------------------- pages */

    public function test_dashboards_show_the_right_requests(): void
    {
        $this->makeRequest(RequestStatus::Pending);

        $this->actingAs($this->owner)->get(route('requests.received'))
            ->assertOk()->assertSee('Bilal Borrower')->assertSee('Projector');

        $this->actingAs($this->borrower)->get(route('borrowings.index'))
            ->assertOk()->assertSee('Projector')->assertSee('Olivia Owner');

        // A third party sees neither.
        $this->actingAs(User::factory()->create())->get(route('requests.received'))
            ->assertOk()->assertDontSee('Bilal Borrower');
    }

    public function test_contact_details_are_only_shown_after_approval(): void
    {
        $this->owner->update(['phone' => '+92 311 9998887']);
        $request = $this->makeRequest(RequestStatus::Pending);

        $this->actingAs($this->borrower)->get(route('borrowings.index'))->assertDontSee('+92 311 9998887');

        $request->update(['status' => RequestStatus::Approved->value]);
        $this->actingAs($this->borrower)->get(route('borrowings.index'))->assertSee('+92 311 9998887');
    }

    public function test_status_filter_on_my_borrowings(): void
    {
        $this->makeRequest(RequestStatus::Rejected, 2, 3);
        $this->makeRequest(RequestStatus::Pending, 8, 9);

        $this->actingAs($this->borrower)->get(route('borrowings.index', ['status' => 'rejected']))
            ->assertOk()->assertSee('Rejected')->assertViewHas('requests', fn ($p) => $p->count() === 1);
    }

    public function test_dashboard_loads_with_activity(): void
    {
        $this->makeRequest(RequestStatus::Pending);
        $this->makeRequest(RequestStatus::Active, -3, -1, User::factory()->create());

        $this->actingAs($this->owner)->get(route('dashboard'))->assertOk()->assertSee('Hello, Olivia');
        $this->actingAs($this->borrower)->get(route('dashboard'))->assertOk();
    }
}
