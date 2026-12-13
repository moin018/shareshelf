<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Report> */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'reporter_id' => User::factory(),
            'reason' => 'misleading',
            'details' => fake()->sentence(),
            'status' => Report::STATUS_OPEN,
        ];
    }
}
