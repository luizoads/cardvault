<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_links_to_registration_and_password_recovery(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('register'))
            ->assertSee(route('password.request'));
    }

    public function test_valid_credentials_start_a_session_and_redirect_to_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'collector@example.com',
            'password' => Hash::make('correct-horse-battery'),
        ]);

        $this->post(route('login.store'), [
            'email' => 'collector@example.com',
            'password' => 'correct-horse-battery',
        ])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_return_the_same_generic_error(): void
    {
        User::factory()->create([
            'email' => 'collector@example.com',
            'password' => Hash::make('correct-horse-battery'),
        ]);

        foreach ([
            ['email' => 'collector@example.com', 'password' => 'wrong-password'],
            ['email' => 'missing@example.com', 'password' => 'wrong-password'],
        ] as $credentials) {
            $this->post(route('login.store'), $credentials)
                ->assertSessionHasErrors([
                    'email' => 'E-mail ou senha inválidos.',
                ]);
        }

        $this->assertGuest();
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'suspended@example.com',
            'password' => Hash::make('correct-horse-battery'),
        ]);
        $user->forceFill(['suspended_at' => now()])->save();

        $this->post(route('login.store'), [
            'email' => 'suspended@example.com',
            'password' => 'correct-horse-battery',
        ])
            ->assertSessionHasErrors([
                'email' => 'E-mail ou senha inválidos.',
            ]);

        $this->assertGuest();
    }

    public function test_repeated_failed_logins_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => 'collector@example.com',
                'password' => 'wrong-password',
            ])->assertRedirect();
        }

        $this->post(route('login.store'), [
            'email' => 'collector@example.com',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
