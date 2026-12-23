<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_newly_registered_users_see_the_tour_after_their_first_login(): void
    {
        $this->post('/register', [
            'name' => 'New User',
            'email' => 'new-user@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('login', absolute: false));

        $this->post('/login', [
            'email' => 'new-user@example.com',
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Quick tour')
            ->assertSee('Your home base')
            ->assertSee('Add anything from here')
            ->assertSee('data-tour="nav-dashboard"', false)
            ->assertSee('data-tour="nav-finance"', false)
            ->assertSee('data-tour="nav-projects"', false)
            ->assertSee('data-tour="nav-notes"', false)
            ->assertSee('data-tour="nav-subscriptions"', false)
            ->assertSee('data-tour="quick-create"', false)
            ->assertSee(route('onboarding.complete'), false);
    }

    public function test_existing_users_do_not_see_the_tour(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Quick tour');
    }

    public function test_users_can_complete_the_tour(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => null]);

        $this->actingAs($user)
            ->post(route('onboarding.complete'))
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertNotNull($user->fresh()->onboarding_completed_at);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Quick tour');
    }

    public function test_completing_the_tour_only_updates_the_authenticated_user(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => null]);
        $otherUser = User::factory()->create(['onboarding_completed_at' => null]);

        $this->actingAs($user)->post(route('onboarding.complete'));

        $this->assertNotNull($user->fresh()->onboarding_completed_at);
        $this->assertNull($otherUser->fresh()->onboarding_completed_at);
    }

    public function test_guests_cannot_complete_the_tour(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => null]);

        $this->post(route('onboarding.complete'))
            ->assertRedirect(route('login', absolute: false));

        $this->assertNull($user->fresh()->onboarding_completed_at);
    }
}
