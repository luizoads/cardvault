<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_their_dashboard_and_wallet_balance(): void
    {
        $user = User::factory()->create([
            'name' => 'Card Collector',
            'username' => 'card_collector',
        ]);
        $user->profile()->create([]);
        $user->wallet()->create(['balance' => '300.00']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Bem-vindo, Card Collector')
            ->assertSeeText('card_collector')
            ->assertSeeText('$300,00');
    }

    public function test_suspended_user_session_is_ended_when_opening_dashboard(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['suspended_at' => now()])->save();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
