<?php

namespace Tests\Feature\Notifications;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_shows_reminder_preferences_and_subscribed_devices(): void
    {
        config([
            'reminders.webpush.public_key' => 'test-public-key',
            'reminders.webpush.private_key' => 'test-private-key',
        ]);

        $user = User::factory()->create();
        PushSubscription::create([
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', 'https://push.example.test/phone'),
            'endpoint' => 'https://push.example.test/phone',
            'public_key' => 'p256dh-key',
            'auth_token' => 'auth-secret',
            'device_name' => 'Chrome on Android',
        ]);

        $this->actingAs($user)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('id="notifications"', false)
            ->assertSee('Reminders &amp; notifications', false)
            ->assertSee('Chrome on Android')
            ->assertSee('Enable on this device')
            ->assertSee('Task due dates')
            ->assertSee('Subscription renewals')
            ->assertSee('Project deadlines')
            ->assertSee('Budget alerts')
            ->assertSee('name="enabled"', false)
            ->assertSee('name="tasks"', false)
            ->assertSee('name="subscriptions"', false)
            ->assertSee('name="projects"', false)
            ->assertSee('name="budgets"', false)
            ->assertDontSee('auth-secret')
            ->assertDontSee('p256dh-key');
    }

    public function test_preferences_can_be_updated_by_category(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('notifications.preferences.update'), [
                'enabled' => '1',
                'tasks' => '0',
                'subscriptions' => '1',
                'projects' => '0',
                'budgets' => '1',
            ])
            ->assertRedirect(route('settings.edit').'#notifications')
            ->assertSessionHas('status', 'Notification preferences saved.');

        $user->refresh();

        $this->assertSame([
            'enabled' => true,
            'tasks' => false,
            'subscriptions' => true,
            'projects' => false,
            'budgets' => true,
        ], $user->notificationPreferences());
        $this->assertTrue($user->wantsReminder('subscriptions'));
        $this->assertFalse($user->wantsReminder('tasks'));
    }

    public function test_disabling_reminders_cascades_to_every_category(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('notifications.preferences.update'), ['enabled' => '0'])
            ->assertRedirect(route('settings.edit').'#notifications');

        $user->refresh();

        $this->assertFalse($user->notificationPreferences()['enabled']);
        $this->assertSame(
            ['tasks', 'subscriptions', 'projects', 'budgets'],
            array_values(array_filter(User::REMINDER_TYPES, fn (string $type) => ! $user->wantsReminder($type)))
        );
    }

    public function test_invalid_preference_values_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson(route('notifications.preferences.update'), [
                'enabled' => 'maybe',
                'tasks' => ['not-a-scalar'],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['enabled', 'tasks']);
    }

    public function test_guests_cannot_update_preferences(): void
    {
        $this->patch(route('notifications.preferences.update'), ['enabled' => '0'])
            ->assertRedirect(route('login'));
    }
}
