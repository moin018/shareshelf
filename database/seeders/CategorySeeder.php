<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Books & Study', 'books', 'bi-book', '#1D4ED8'],
            ['Cameras & Photography', 'cameras', 'bi-camera', '#7C3AED'],
            ['Tools & DIY', 'tools', 'bi-tools', '#C2410C'],
            ['Sports & Outdoors', 'sports', 'bi-bicycle', '#0F7A5C'],
            ['Electronics & Projectors', 'electronics', 'bi-projector', '#0E7490'],
            ['Kitchen & Appliances', 'kitchen', 'bi-cup-hot', '#B45309'],
            ['Games & Hobbies', 'games', 'bi-controller', '#9D174D'],
            ['Music & Instruments', 'music', 'bi-music-note-beamed', '#6D28D9'],
            ['Party & Events', 'party', 'bi-balloon', '#BE185D'],
            ['Garden', 'garden', 'bi-flower1', '#4D7C0F'],
        ];

        foreach ($categories as [$name, $slug, $icon, $color]) {
            Category::updateOrCreate(['slug' => $slug], compact('name', 'icon', 'color'));
        }
    }
}
