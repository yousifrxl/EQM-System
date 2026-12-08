<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Sign in');
    }

    public function test_every_role_can_sign_in_and_out(): void
    {
        foreach (Role::cases() as $role) {
            $user = $this->user($role);

            $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('home'));
            $this->assertAuthenticatedAs($user);
            $this->followingRedirects()->get('/')->assertOk()->assertSee($role->label());

            $this->post(route('logout'));
            $this->assertGuest();
        }
    }

    public function test_wrong_password_and_inactive_account_are_refused_with_the_same_message(): void
    {
        $active = $this->user(Role::Technician);
        $inactive = $this->user(Role::Technician, ['is_active' => false]);
        $message = ['email' => 'The email or password is incorrect, or the account is inactive.'];

        $this->post(route('login'), ['email' => $active->email, 'password' => 'wrong'])->assertSessionHasErrors($message);
        $this->post(route('login'), ['email' => $inactive->email, 'password' => 'password'])->assertSessionHasErrors($message);
        $this->assertGuest();
    }

    public function test_repeated_failures_are_blocked_for_a_while(): void
    {
        $user = $this->user(Role::Technician);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_user_deactivated_while_signed_in_is_signed_out(): void
    {
        $user = $this->user(Role::Technician);
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_passwords_are_stored_hashed(): void
    {
        $user = User::factory()->create(['password_hash' => 'plain-text-value']);

        $this->assertNotSame('plain-text-value', $user->password_hash);
        $this->assertTrue(Hash::check('plain-text-value', $user->password_hash));
    }
}
