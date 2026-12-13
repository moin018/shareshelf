<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function validRegistration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Maryam Javed',
            'email' => 'maryam@example.com',
            'neighbourhood' => 'Gulshan',
            'phone' => '+92 300 1234567',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ], $overrides);
    }

    public function test_registration_page_loads(): void
    {
        $this->get(route('register'))->assertOk();
    }

    public function test_user_can_register_and_is_signed_in(): void
    {
        $this->post(route('register'), $this->validRegistration())
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $user = User::where('email', 'maryam@example.com')->firstOrFail();
        $this->assertNotSame('Secret123', $user->password, 'Password must be stored hashed.');
        $this->assertSame('user', $user->fresh()->role);
    }

    public function test_registration_validates_input(): void
    {
        $this->post(route('register'), $this->validRegistration(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');

        $this->post(route('register'), $this->validRegistration(['email' => 'not-an-email']))
            ->assertSessionHasErrors('email');

        $this->post(route('register'), $this->validRegistration(['password_confirmation' => 'Different123']))
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post(route('register'), $this->validRegistration(['email' => 'taken@example.com']))
            ->assertSessionHasErrors('email');
    }

    public function test_users_cannot_self_assign_admin_role(): void
    {
        $this->post(route('register'), $this->validRegistration(['role' => 'admin', 'is_suspended' => 0]));

        $this->assertSame('user', User::where('email', 'maryam@example.com')->firstOrFail()->fresh()->role);
    }

    public function test_user_can_log_in_with_correct_credentials(): void
    {
        $user = User::factory()->create(['email' => 'a@example.com']);

        $this->post(route('login'), ['email' => 'a@example.com', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'a@example.com']);

        $this->from(route('login'))
            ->post(route('login'), ['email' => 'a@example.com', 'password' => 'wrong'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        User::factory()->suspended()->create(['email' => 'banned@example.com']);

        $this->post(route('login'), ['email' => 'banned@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_suspended_user_is_signed_out_on_next_request(): void
    {
        $user = User::factory()->suspended()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_guests_are_redirected_from_member_pages(): void
    {
        foreach (['dashboard', 'items.create', 'items.mine', 'borrowings.index', 'requests.received', 'profile.edit'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
    }

    public function test_signed_in_users_are_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect();
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }
}
