<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999),
            'icon' => fake()->randomElement(array_keys(Category::ICONS)),
            'color' => fake()->randomElement(['#0F5B4D', '#1D4ED8', '#B45309', '#9D174D', '#6D28D9']),
        ];
    }
}
