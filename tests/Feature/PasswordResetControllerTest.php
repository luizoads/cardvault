<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_form_renders_for_a_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'collector@example.com',
        ]);
        $token = Password::createToken($user);

        $this->get(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee($token);
    }

    public function test_password_reset_request_does_not_reveal_if_an_email_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'collector@example.com',
        ]);
        $message = 'Se existir uma conta para este e-mail, enviaremos um link para redefinir sua senha.';

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'collector@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $message);

        Notification::assertSentTo($user, ResetPassword::class);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'missing@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $message);
    }

    public function test_reset_link_changes_password_once_and_ends_existing_sessions(): void
    {
        $user = User::factory()->create([
            'email' => 'collector@example.com',
            'password' => 'old-password',
        ]);
        $token = Password::createToken($user);

        DB::table('sessions')->insert([
            'id' => 'active-session',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test',
            'payload' => '',
            'last_activity' => time(),
        ]);

        $this->post(route('password.update'), [
            'email' => 'collector@example.com',
            'token' => $token,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Sua senha foi redefinida. Entre com a nova senha.');

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'active-session']);

        $this->from(route('password.reset', ['token' => $token, 'email' => 'collector@example.com']))
            ->post(route('password.update'), [
                'email' => 'collector@example.com',
                'token' => $token,
                'password' => 'another-password',
                'password_confirmation' => 'another-password',
            ])
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }
}
