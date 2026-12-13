<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_guests_and_members_cannot_open_the_admin_area(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $member = User::factory()->create();
        foreach (['admin.dashboard', 'admin.users.index', 'admin.items.index', 'admin.reports.index', 'admin.categories.index'] as $name) {
            $this->actingAs($member)->get(route($name))->assertForbidden();
        }
    }

    public function test_admin_pages_load(): void
    {
        Item::factory()->create();
        Report::factory()->create();

        foreach (['admin.dashboard', 'admin.users.index', 'admin.items.index', 'admin.reports.index', 'admin.categories.index'] as $name) {
            $this->actingAs($this->admin)->get(route($name))->assertOk();
        }
    }

    public function test_admin_can_suspend_and_reactivate_a_user(): void
    {
        $member = User::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.users.suspend', $member))->assertSessionHas('success');
        $this->assertTrue($member->fresh()->is_suspended);

        $this->actingAs($this->admin)->patch(route('admin.users.suspend', $member))->assertSessionHas('success');
        $this->assertFalse($member->fresh()->is_suspended);
    }

    public function test_admin_cannot_suspend_or_delete_themselves(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.users.suspend', $this->admin))->assertSessionHas('error');
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertSessionHas('error');
        $this->actingAs($this->admin)->patch(route('admin.users.role', $this->admin))->assertSessionHas('error');

        $this->assertFalse($this->admin->fresh()->is_suspended);
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_admin_can_promote_and_demote(): void
    {
        $member = User::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.users.role', $member));
        $this->assertTrue($member->fresh()->isAdmin());

        $this->actingAs($this->admin)->patch(route('admin.users.role', $member));
        $this->assertFalse($member->fresh()->isAdmin());
    }

    public function test_admin_can_delete_a_user_and_their_listings(): void
    {
        $item = Item::factory()->create();
        $owner = $item->owner;

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $owner))->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $owner->id]);
        $this->assertDatabaseMissing('items', ['id' => $item->id]);
    }

    public function test_hiding_a_listing_removes_it_from_browse(): void
    {
        $item = Item::factory()->create(['title' => 'Questionable ladder']);

        $this->get(route('items.index'))->assertSee('Questionable ladder');

        $this->actingAs($this->admin)->patch(route('admin.items.hide', $item))->assertSessionHas('success');
        $this->assertTrue($item->fresh()->is_hidden);

        $this->get(route('items.index'))->assertDontSee('Questionable ladder');
    }

    public function test_admin_can_delete_any_listing(): void
    {
        $item = Item::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.items.destroy', $item))->assertSessionHas('success');

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
    }

    public function test_resolving_a_report_can_hide_the_listing(): void
    {
        $report = Report::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.reports.resolve', $report), ['hide_item' => 1])->assertSessionHas('success');

        $report->refresh();
        $this->assertSame(Report::STATUS_RESOLVED, $report->status);
        $this->assertSame($this->admin->id, $report->resolved_by);
        $this->assertNotNull($report->resolved_at);
        $this->assertTrue($report->item->fresh()->is_hidden);
    }

    public function test_dismissing_a_report_keeps_the_listing_public(): void
    {
        $report = Report::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.reports.dismiss', $report));

        $this->assertSame(Report::STATUS_DISMISSED, $report->fresh()->status);
        $this->assertFalse($report->item->fresh()->is_hidden);
    }

    public function test_admin_can_manage_categories(): void
    {
        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Costumes & Props', 'icon' => 'bi-balloon', 'color' => '#AA3355',
        ])->assertSessionHas('success');

        $category = Category::where('name', 'Costumes & Props')->firstOrFail();
        $this->assertSame('costumes-props', $category->slug);

        $this->actingAs($this->admin)->put(route('admin.categories.update', $category), [
            'name' => 'Costumes', 'icon' => 'bi-brush', 'color' => '#112233',
        ])->assertRedirect(route('admin.categories.index'));
        $this->assertSame('Costumes', $category->fresh()->name);

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category))->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_validation_and_protection(): void
    {
        $category = Category::factory()->create();
        Item::factory()->create(['category_id' => $category->id]);

        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Bad colour', 'icon' => 'bi-balloon', 'color' => 'red',
        ])->assertSessionHasErrors('color');

        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Bad icon', 'icon' => 'bi-does-not-exist', 'color' => '#112233',
        ])->assertSessionHasErrors('icon');

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category))->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_members_cannot_use_admin_actions(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($member)->patch(route('admin.users.suspend', $other))->assertForbidden();
        $this->actingAs($member)->patch(route('admin.items.hide', $item))->assertForbidden();
        $this->actingAs($member)->delete(route('admin.items.destroy', $item))->assertForbidden();

        $this->assertFalse($other->fresh()->is_suspended);
        $this->assertFalse($item->fresh()->is_hidden);
    }
}
