<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Models\BorrowingRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ItemTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Cordless drill',
            'description' => 'A reliable 18V cordless drill with two batteries.',
            'category_id' => $category->id,
            'item_condition' => 'good',
            'is_available' => 1,
        ], $overrides);
    }

    public function test_browse_page_is_public_and_lists_visible_items(): void
    {
        $category = Category::factory()->create();
        Item::factory()->create(['category_id' => $category->id, 'title' => 'Visible ladder']);
        Item::factory()->hidden()->create(['category_id' => $category->id, 'title' => 'Secret ladder']);

        $this->get(route('items.index'))
            ->assertOk()
            ->assertSee('Visible ladder')
            ->assertDontSee('Secret ladder');
    }

    public function test_search_matches_title_and_category_name(): void
    {
        $cameras = Category::factory()->create(['name' => 'Cameras', 'slug' => 'cameras']);
        $tools = Category::factory()->create(['name' => 'Tools', 'slug' => 'tools']);
        Item::factory()->create(['category_id' => $cameras->id, 'title' => 'Tripod stand']);
        Item::factory()->create(['category_id' => $tools->id, 'title' => 'Claw hammer']);

        $this->get(route('items.index', ['q' => 'hammer']))->assertSee('Claw hammer')->assertDontSee('Tripod stand');
        $this->get(route('items.index', ['q' => 'Cameras']))->assertSee('Tripod stand')->assertDontSee('Claw hammer');
    }

    public function test_filters_by_category_and_availability(): void
    {
        $a = Category::factory()->create(['slug' => 'a-cat']);
        $b = Category::factory()->create(['slug' => 'b-cat']);
        Item::factory()->create(['category_id' => $a->id, 'title' => 'Alpha item']);
        Item::factory()->unavailable()->create(['category_id' => $a->id, 'title' => 'Paused item']);
        Item::factory()->create(['category_id' => $b->id, 'title' => 'Beta item']);

        $this->get(route('items.index', ['category' => 'a-cat']))
            ->assertSee('Alpha item')->assertSee('Paused item')->assertDontSee('Beta item');

        $this->get(route('items.index', ['category' => 'a-cat', 'available' => 1]))
            ->assertSee('Alpha item')->assertDontSee('Paused item');
    }

    public function test_member_can_list_an_item_with_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($user)->post(route('items.store'), $this->payload($category, [
            'photo' => UploadedFile::fake()->image('drill.jpg', 600, 400),
        ]));

        $item = Item::where('title', 'Cordless drill')->firstOrFail();
        $response->assertRedirect(route('items.show', $item));
        $this->assertSame($user->id, $item->user_id);
        $this->assertNotNull($item->photo_path);
        Storage::disk('public')->assertExists($item->photo_path);
    }

    public function test_item_validation_rejects_bad_input(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $category = Category::factory()->create();

        $this->actingAs($user)->post(route('items.store'), $this->payload($category, ['title' => '']))
            ->assertSessionHasErrors('title');

        $this->actingAs($user)->post(route('items.store'), $this->payload($category, ['category_id' => 999]))
            ->assertSessionHasErrors('category_id');

        $this->actingAs($user)->post(route('items.store'), $this->payload($category, ['item_condition' => 'broken']))
            ->assertSessionHasErrors('item_condition');

        $this->actingAs($user)->post(route('items.store'), $this->payload($category, [
            'photo' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors('photo');

        $this->assertDatabaseCount('items', 0);
    }

    public function test_owner_can_update_item_and_replace_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $this->actingAs($user)->post(route('items.store'), $this->payload($category, [
            'photo' => UploadedFile::fake()->image('one.jpg'),
        ]));
        $item = Item::firstOrFail();
        $oldPath = $item->photo_path;

        $this->actingAs($user)->put(route('items.update', $item), $this->payload($category, [
            'title' => 'Updated drill',
            'is_available' => 0,
            'photo' => UploadedFile::fake()->image('two.jpg'),
        ]))->assertRedirect(route('items.show', $item));

        $item->refresh();
        $this->assertSame('Updated drill', $item->title);
        $this->assertFalse($item->is_available);
        $this->assertNotSame($oldPath, $item->photo_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($item->photo_path);
    }

    public function test_other_members_cannot_edit_or_delete_an_item(): void
    {
        $category = Category::factory()->create();
        $item = Item::factory()->create(['category_id' => $category->id]);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get(route('items.edit', $item))->assertForbidden();
        $this->actingAs($stranger)->put(route('items.update', $item), $this->payload($category))->assertForbidden();
        $this->actingAs($stranger)->delete(route('items.destroy', $item))->assertForbidden();
        $this->actingAs($stranger)->patch(route('items.availability', $item))->assertForbidden();

        $this->assertDatabaseHas('items', ['id' => $item->id]);
    }

    public function test_owner_can_delete_item_and_photo_is_removed(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $this->actingAs($user)->post(route('items.store'), $this->payload($category, ['photo' => UploadedFile::fake()->image('x.jpg')]));
        $item = Item::firstOrFail();
        $path = $item->photo_path;

        $this->actingAs($user)->delete(route('items.destroy', $item))->assertRedirect(route('items.mine'));

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_item_with_an_approved_booking_cannot_be_deleted(): void
    {
        $item = Item::factory()->create();
        BorrowingRequest::factory()->status(RequestStatus::Approved)->create(['item_id' => $item->id]);

        $this->actingAs($item->owner)->delete(route('items.destroy', $item))->assertSessionHas('error');

        $this->assertDatabaseHas('items', ['id' => $item->id]);
    }

    public function test_owner_can_toggle_availability(): void
    {
        $item = Item::factory()->create(['is_available' => true]);

        $this->actingAs($item->owner)->patch(route('items.availability', $item))->assertSessionHas('success');
        $this->assertFalse($item->fresh()->is_available);
    }

    public function test_hidden_item_is_only_visible_to_owner_and_admin(): void
    {
        $item = Item::factory()->hidden()->create();

        $this->get(route('items.show', $item))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('items.show', $item))->assertNotFound();
        $this->actingAs($item->owner)->get(route('items.show', $item))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('items.show', $item))->assertOk();
    }

    public function test_my_items_page_shows_only_own_items(): void
    {
        $mine = Item::factory()->create(['title' => 'My own lamp']);
        Item::factory()->create(['title' => 'Someone elses kayak']);

        $this->actingAs($mine->owner)->get(route('items.mine'))
            ->assertOk()->assertSee('My own lamp')->assertDontSee('Someone elses kayak');
    }

    public function test_member_can_report_a_listing_once(): void
    {
        $item = Item::factory()->create();
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post(route('items.report', $item), ['reason' => 'spam'])->assertSessionHas('success');
        $this->actingAs($reporter)->post(route('items.report', $item), ['reason' => 'spam'])->assertSessionHas('error');
        $this->assertDatabaseCount('reports', 1);

        $this->actingAs($item->owner)->post(route('items.report', $item), ['reason' => 'spam'])->assertForbidden();
        $this->actingAs($reporter)->post(route('items.report', $item), ['reason' => 'nonsense'])->assertSessionHasErrors('reason');
    }

    public function test_core_pages_render_for_each_kind_of_visitor(): void
    {
        $item = Item::factory()->create();
        $member = User::factory()->create();

        $this->get(route('items.show', $item))->assertOk()->assertSee('Sign in to request');
        $this->actingAs($member)->get(route('items.show', $item))->assertOk()->assertSee('Request to borrow');
        $this->actingAs($item->owner)->get(route('items.show', $item))->assertOk()->assertSee('This is your item');
        $this->actingAs($member)->get(route('items.create'))->assertOk();
        $this->actingAs($item->owner)->get(route('items.edit', $item))->assertOk();
        $this->get(route('items.index'))->assertOk();
    }

    public function test_create_route_is_not_mistaken_for_an_item_id(): void
    {
        $this->actingAs(User::factory()->create())->get('/items/create')->assertOk()->assertSee('List an item');
        $this->get('/items/abc')->assertNotFound();
    }
}
