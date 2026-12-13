<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\BorrowingRequest;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BorrowingRequest> */
class BorrowingRequestFactory extends Factory
{
    protected $model = BorrowingRequest::class;

    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'borrower_id' => User::factory(),
            'pickup_date' => today()->addDays(2)->toDateString(),
            'return_date' => today()->addDays(4)->toDateString(),
            'message' => fake()->sentence(),
            'status' => RequestStatus::Pending->value,
        ];
    }

    public function status(RequestStatus $status): static
    {
        return $this->state(fn () => ['status' => $status->value]);
    }

    public function between(string $from, string $to): static
    {
        return $this->state(fn () => ['pickup_date' => $from, 'return_date' => $to]);
    }
}
