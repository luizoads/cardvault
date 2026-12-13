<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_renders_account_fields(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="username"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_registration_creates_account_profile_wallet_and_signup_transaction(): void
    {
        Setting::query()->create([
            'name' => 'wallet.initial_balance',
            'value' => '175.50',
            'value_type' => 'decimal',
        ]);

        $this->post(route('register.store'), [
            'name' => 'Card Collector',
            'username' => 'card_collector',
            'email' => 'collector@example.com',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ])
            ->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'collector@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('strong-password', $user->password));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'username' => 'card_collector',
            'role' => 'user',
        ]);
        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $user->id,
            'collection_visibility' => 'friends',
        ]);
        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => '175.50',
        ]);
        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $user->wallet->id,
            'type' => 'signup_bonus',
            'amount' => '175.50',
            'balance_before' => '0.00',
            'balance_after' => '175.50',
            'reference_type' => 'user',
            'reference_id' => $user->id,
        ]);
    }

    public function test_duplicate_email_and_username_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
            'username' => 'existing_collector',
        ]);

        $this->post(route('register.store'), [
            'name' => 'Another Collector',
            'username' => 'existing_collector',
            'email' => 'existing@example.com',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ])
            ->assertSessionHasErrors(['email', 'username']);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_registration_requires_matching_password_confirmation(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Card Collector',
            'username' => 'card_collector',
            'email' => 'collector@example.com',
            'password' => 'strong-password',
            'password_confirmation' => 'different-password',
        ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }
}
