<?php

namespace Tests\Feature\Notifications;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PushSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private function payload(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123'): array
    {
        return [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => str_repeat('p', 87),
                'auth' => str_repeat('q', 22),
            ],
            'content_encoding' => 'aes128gcm',
        ];
    }

    public function test_guests_cannot_manage_push_subscriptions(): void
    {
        $subscription = PushSubscription::create([
            'user_id' => User::factory()->create()->id,
            'endpoint_hash' => hash('sha256', 'https://push.example.test/a'),
            'endpoint' => 'https://push.example.test/a',
            'public_key' => 'key',
            'auth_token' => 'auth',
        ]);

        $this->post(route('push.subscriptions.store'), $this->payload())->assertRedirect(route('login'));
        $this->delete(route('push.subscriptions.destroy', $subscription))->assertRedirect(route('login'));
    }

    public function test_a_device_can_subscribe_and_the_response_hides_push_keys(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 15; Pixel 9) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36')
            ->postJson(route('push.subscriptions.store'), $this->payload());

        $response->assertCreated()
            ->assertJsonPath('device.device_name', 'Chrome on Android')
            ->assertJsonStructure(['device' => ['id', 'device_name', 'endpoint', 'created_at']])
            ->assertJsonMissingPath('device.public_key')
            ->assertJsonMissingPath('device.auth')
            ->assertJsonMissingPath('device.endpoint_hash');

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/abc123',
            'content_encoding' => 'aes128gcm',
            'device_name' => 'Chrome on Android',
        ]);
    }

    public function test_resubscribing_the_same_endpoint_updates_instead_of_duplicating(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('push.subscriptions.store'), $this->payload())
            ->assertCreated();

        $updated = $this->payload();
        $updated['keys']['p256dh'] = str_repeat('z', 87);

        $this->actingAs($user)
            ->withHeader('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Safari/605.1.15')
            ->postJson(route('push.subscriptions.store'), $updated)
            ->assertOk();

        $this->assertSame(1, PushSubscription::query()->where('user_id', $user->id)->count());
        $this->assertSame(str_repeat('z', 87), PushSubscription::query()->firstOrFail()->public_key);
    }

    public function test_resubscribing_an_existing_endpoint_reassigns_it_to_the_current_user(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->actingAs($first)
            ->postJson(route('push.subscriptions.store'), $this->payload())
            ->assertCreated();

        $this->actingAs($second)
            ->postJson(route('push.subscriptions.store'), $this->payload())
            ->assertOk();

        $this->assertSame(1, PushSubscription::query()->count());
        $this->assertSame($second->id, PushSubscription::query()->firstOrFail()->user_id);
    }

    public function test_subscription_input_is_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('push.subscriptions.store'), [
                'endpoint' => 'http://insecure.example.test/push',
                'keys' => ['p256dh' => '', 'auth' => ''],
                'content_encoding' => 'rot13',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['endpoint', 'keys.p256dh', 'keys.auth', 'content_encoding']);
    }

    public function test_only_the_owner_can_remove_a_subscribed_device(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $id = $this->actingAs($owner)
            ->postJson(route('push.subscriptions.store'), $this->payload())
            ->assertCreated()
            ->json('device.id');

        $this->actingAs($other)
            ->deleteJson(route('push.subscriptions.destroy', $id))
            ->assertForbidden();

        $this->assertDatabaseHas('push_subscriptions', ['id' => $id]);

        $this->actingAs($owner)
            ->deleteJson(route('push.subscriptions.destroy', $id))
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('push_subscriptions', ['id' => $id]);
    }
}
