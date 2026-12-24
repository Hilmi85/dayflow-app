<?php

namespace Tests\Feature\Notifications;

use App\Enums\ProjectStatus;
use App\Enums\PushOutcome;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\PushSubscription;
use App\Models\ReminderState;
use App\Models\Task;
use App\Models\User;
use App\Notifications\PushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\FakePushSender;
use Tests\TestCase;

class ReminderApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function taskFor(User $user, string $title, string $dueOn): Task
    {
        $project = Project::create([
            'user_id' => $user->id,
            'title' => 'General',
            'status' => ProjectStatus::Active,
        ]);

        return Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => $title,
            'status' => TaskStatus::Todo,
            'priority' => 'high',
            'due_on' => $dueOn,
        ]);
    }

    private function subscribe(User $user, string $endpoint = 'https://push.example.test/endpoint-a'): PushSubscription
    {
        return PushSubscription::create([
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', $endpoint),
            'endpoint' => $endpoint,
            'public_key' => str_repeat('a', 87),
            'auth_token' => str_repeat('b', 22),
            'content_encoding' => 'aes128gcm',
            'device_name' => 'Chrome on Android',
        ]);
    }

    public function test_reminder_endpoints_require_authentication(): void
    {
        $this->getJson(route('notifications.reminders'))->assertUnauthorized();
        $this->postJson(route('notifications.reminders.read'), ['key' => 'x'])->assertUnauthorized();
        $this->postJson(route('notifications.test'))->assertUnauthorized();
    }

    public function test_summary_returns_active_reminders_and_unread_count(): void
    {
        $user = User::factory()->create();
        $today = $this->taskFor($user, 'Pay electricity bill', '2026-12-22');

        $response = $this->actingAs($user)->getJson(route('notifications.reminders'));

        $response->assertOk()->assertJsonPath('unread_count', 1);
        $response->assertJsonPath('reminders.0.key', "task:{$today->id}:today");
        $response->assertJsonPath('reminders.0.title', 'Pay electricity bill');
        $response->assertJsonPath('reminders.0.group', 'today');
        $response->assertJsonPath('reminders.0.tone', 'warning');
        $response->assertJsonPath('reminders.0.read', false);
        $this->assertStringContainsString('/projects/', $response->json('reminders.0.url'));
    }

    public function test_marking_a_reminder_read_persists_state_and_lowers_unread_count(): void
    {
        $user = User::factory()->create();
        $task = $this->taskFor($user, 'Pay electricity bill', '2026-12-22');
        $key = "task:{$task->id}:today";

        $this->actingAs($user)
            ->postJson(route('notifications.reminders.read'), ['key' => $key])
            ->assertOk()
            ->assertJsonPath('unread_count', 0)
            ->assertJsonPath('reminders.0.read', true);

        $state = ReminderState::query()->where('user_id', $user->id)->where('reminder_key', $key)->first();
        $this->assertNotNull($state?->read_at);

        // Another user cannot read or dismiss someone else's reminder key.
        $other = User::factory()->create();
        $this->actingAs($other)
            ->postJson(route('notifications.reminders.read'), ['key' => $key])
            ->assertNotFound();
        $this->actingAs($other)
            ->postJson(route('notifications.reminders.dismiss'), ['key' => $key])
            ->assertNotFound();
    }

    public function test_mark_all_read_and_dismiss(): void
    {
        $user = User::factory()->create();
        $today = $this->taskFor($user, 'Today task', '2026-12-22');
        $upcoming = $this->taskFor($user, 'Upcoming task', '2026-12-23');

        $this->actingAs($user)
            ->postJson(route('notifications.reminders.read-all'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertSame(2, ReminderState::query()->where('user_id', $user->id)->whereNotNull('read_at')->count());

        $this->actingAs($user)
            ->postJson(route('notifications.reminders.dismiss'), ['key' => "task:{$today->id}:today"])
            ->assertOk()
            ->assertJsonPath('unread_count', 0)
            ->assertJsonCount(1, 'reminders')
            ->assertJsonPath('reminders.0.key', "task:{$upcoming->id}:upcoming");

        $state = ReminderState::query()
            ->where('user_id', $user->id)
            ->where('reminder_key', "task:{$today->id}:today")
            ->first();
        $this->assertNotNull($state?->dismissed_at);
        $this->assertNotNull($state?->read_at);

        $this->actingAs($user)
            ->postJson(route('notifications.reminders.read'), ['key' => 'task:999999:today'])
            ->assertNotFound();
    }

    public function test_dismissed_reminders_stay_hidden_from_the_summary(): void
    {
        $user = User::factory()->create();
        $task = $this->taskFor($user, 'Hidden task', '2026-12-22');
        $key = "task:{$task->id}:today";

        ReminderState::create([
            'user_id' => $user->id,
            'reminder_key' => $key,
            'dismissed_at' => now(),
        ]);

        $this->actingAs($user)
            ->getJson(route('notifications.reminders'))
            ->assertOk()
            ->assertJsonCount(0, 'reminders')
            ->assertJsonPath('unread_count', 0);
    }

    public function test_test_notification_requires_configuration_and_a_subscribed_device(): void
    {
        $fake = (new FakePushSender)->setConfigured(false);
        $this->app->instance(PushSender::class, $fake);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('notifications.test'))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Web Push is not configured on the server yet. Add VAPID keys and try again.');

        $fake->setConfigured(true);

        $this->actingAs($user)
            ->postJson(route('notifications.test'))
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'No devices have notifications enabled yet. Enable notifications on this device first.']);
    }

    public function test_test_notification_sends_to_all_devices_and_removes_expired_ones(): void
    {
        $fake = new FakePushSender;
        $this->app->instance(PushSender::class, $fake);

        $user = User::factory()->create();
        $first = $this->subscribe($user, 'https://push.example.test/one');
        $second = $this->subscribe($user, 'https://push.example.test/two');
        $fake->queueOutcomes([PushOutcome::Sent, PushOutcome::Expired]);

        $this->actingAs($user)
            ->postJson(route('notifications.test'))
            ->assertOk()
            ->assertJsonPath('sent', 1)
            ->assertJsonPath('expired', 1)
            ->assertJsonFragment(['message' => 'Test notification sent to 1 device.']);

        $this->assertSame('Dayflow test notification', $fake->payloads()[0]['title']);
        $this->assertNotNull($first->fresh()?->last_used_at);
        $this->assertNull($second->fresh());
    }

    public function test_test_notification_reports_failure_when_nothing_was_delivered(): void
    {
        $fake = new FakePushSender;
        $this->app->instance(PushSender::class, $fake);

        $user = User::factory()->create();
        $this->subscribe($user);
        $fake->queueOutcomes([PushOutcome::Failed]);

        $this->actingAs($user)
            ->postJson(route('notifications.test'))
            ->assertStatus(422)
            ->assertJsonPath('sent', 0)
            ->assertJsonPath('failed', 1)
            ->assertJsonFragment(['message' => 'The test notification could not be delivered. Try re-enabling notifications on this device.']);
    }
}
