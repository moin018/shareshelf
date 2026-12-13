<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_loads(): void
    {
        $this->get('/')->assertOk()->assertSee('Borrow what you need');
    }

    public function test_home_page_lists_latest_items(): void
    {
        $category = Category::factory()->create();
        $item = Item::factory()->create(['category_id' => $category->id, 'title' => 'Sample tripod stand']);

        $this->get('/')->assertOk()->assertSee('Sample tripod stand');
    }

    public function test_unknown_page_shows_custom_404(): void
    {
        $this->get('/definitely-not-here')->assertNotFound()->assertSee('We can’t find that page');
    }

    public function test_health_endpoint_is_up(): void
    {
        $this->get('/up')->assertOk();
    }
}
