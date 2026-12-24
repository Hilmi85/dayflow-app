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

class DispatchRemindersCommandTest extends TestCase
{
    use RefreshDatabase;

    private FakePushSender $fake;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00', 'Asia/Jakarta'));

        $this->fake = new FakePushSender;
        $this->app->instance(PushSender::class, $this->fake);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function makeUserWithDueTask(string $title = 'Pay electricity bill', string $name = 'User'): array
    {
        $user = User::factory()->create(['name' => $name]);
        $project = Project::create([
            'user_id' => $user->id,
            'title' => 'General',
            'status' => ProjectStatus::Active,
        ]);
        $task = Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => $title,
            'status' => TaskStatus::Todo,
            'priority' => 'high',
            'due_on' => '2026-12-22',
        ]);
        PushSubscription::create([
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', 'https://push.example.test/'.$user->id),
            'endpoint' => 'https://push.example.test/'.$user->id,
            'public_key' => str_repeat('a', 87),
            'auth_token' => str_repeat('b', 22),
            'content_encoding' => 'aes128gcm',
            'device_name' => 'Chrome on Android',
        ]);

        return [$user, $project, $task];
    }

    public function test_due_reminders_are_pushed_once_and_then_marked_pushed(): void
    {
        [$user, $project, $task] = $this->makeUserWithDueTask();
        $key = "task:{$task->id}:today";

        $this->artisan('reminders:dispatch')
            ->expectsOutputToContain('1 sent')
            ->assertSuccessful();

        $this->assertCount(1, $this->fake->sent);
        $payload = $this->fake->payloads()[0];
        $this->assertSame('Pay electricity bill', $payload['title']);
        $this->assertSame($key, $payload['tag']);
        $this->assertSame('today', $payload['group']);
        $this->assertSame(route('projects.show', $project), $payload['url']);

        $state = ReminderState::query()->where('user_id', $user->id)->where('reminder_key', $key)->firstOrFail();
        $this->assertNotNull($state->pushed_at);

        $this->artisan('reminders:dispatch')->assertSuccessful();
        $this->assertCount(1, $this->fake->sent);
    }

    public function test_users_who_disabled_reminders_receive_nothing(): void
    {
        [$user] = $this->makeUserWithDueTask();
        $user->updateNotificationPreferences(['enabled' => false]);
        $user->refresh();

        $this->artisan('reminders:dispatch')->assertSuccessful();

        $this->assertCount(0, $this->fake->sent);
        $this->assertSame(0, ReminderState::query()->where('user_id', $user->id)->count());
    }

    public function test_expired_and_failed_subscriptions_are_handled_correctly(): void
    {
        [$user] = $this->makeUserWithDueTask();

        $this->fake->queueOutcomes([
            PushOutcome::Expired,
            PushOutcome::Failed,
        ]);

        // First dispatch: the only device is expired, so it is removed and the reminder stays pending.
        $this->artisan('reminders:dispatch')->assertSuccessful();

        $this->assertSame(0, PushSubscription::query()->where('user_id', $user->id)->count());
        $this->assertSame(0, ReminderState::query()->where('user_id', $user->id)->whereNotNull('pushed_at')->count());

        // Second device: delivery fails, it stays subscribed and the reminder stays pending.
        PushSubscription::create([
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', 'https://push.example.test/retry'),
            'endpoint' => 'https://push.example.test/retry',
            'public_key' => str_repeat('a', 87),
            'auth_token' => str_repeat('b', 22),
            'content_encoding' => 'aes128gcm',
            'device_name' => 'Firefox on Windows',
        ]);

        $this->artisan('reminders:dispatch')->assertSuccessful();

        $this->assertCount(1, PushSubscription::query()->where('user_id', $user->id)->get());
        $this->assertSame(0, ReminderState::query()->where('user_id', $user->id)->whereNotNull('pushed_at')->count());
    }

    public function test_dismissed_reminders_are_not_pushed(): void
    {
        [$user, , $task] = $this->makeUserWithDueTask();

        ReminderState::create([
            'user_id' => $user->id,
            'reminder_key' => "task:{$task->id}:today",
            'dismissed_at' => now(),
        ]);

        $this->artisan('reminders:dispatch')->assertSuccessful();

        $this->assertCount(0, $this->fake->sent);
    }

    public function test_dry_run_lists_pending_reminders_without_sending_or_saving_state(): void
    {
        $this->fake->setConfigured(false);
        [$user, , $task] = $this->makeUserWithDueTask();

        $this->artisan('reminders:dispatch', ['--dry-run' => true])
            ->expectsOutputToContain('Pay electricity bill')
            ->expectsOutputToContain('Dry run complete. Nothing was sent.')
            ->assertSuccessful();

        $this->assertCount(0, $this->fake->attempts);
        $this->assertSame(0, ReminderState::query()->where('user_id', $user->id)->count());
    }

    public function test_command_fails_when_web_push_is_not_configured(): void
    {
        $this->fake->setConfigured(false);
        $this->makeUserWithDueTask();

        $this->artisan('reminders:dispatch')
            ->expectsOutputToContain('Web Push is not configured')
            ->assertFailed();

        $this->assertCount(0, $this->fake->attempts);
    }

    public function test_user_option_limits_dispatch_to_one_user(): void
    {
        [$first, , $firstTask] = $this->makeUserWithDueTask('First user task', 'First');
        [$second, , $secondTask] = $this->makeUserWithDueTask('Second user task', 'Second');

        $this->artisan('reminders:dispatch', ['--user' => $second->id])->assertSuccessful();

        $this->assertCount(1, $this->fake->sent);
        $this->assertSame('Second user task', $this->fake->payloads()[0]['title']);
        $this->assertSame(0, ReminderState::query()->where('user_id', $first->id)->count());
        $this->assertSame(1, ReminderState::query()->where('user_id', $second->id)->where('reminder_key', "task:{$secondTask->id}:today")->count());
        $this->assertSame(0, ReminderState::query()->where('user_id', $first->id)->where('reminder_key', "task:{$firstTask->id}:today")->count());
    }

    public function test_unknown_user_option_fails_clearly(): void
    {
        $this->artisan('reminders:dispatch', ['--user' => 999999])
            ->expectsOutputToContain('User #999999 was not found.')
            ->assertFailed();
    }

    public function test_obsolete_reminder_state_is_pruned_after_a_task_is_completed(): void
    {
        [$user, , $task] = $this->makeUserWithDueTask();
        $key = "task:{$task->id}:today";

        $this->artisan('reminders:dispatch')->assertSuccessful();
        $this->assertSame(1, ReminderState::query()->where('user_id', $user->id)->count());

        $task->forceFill(['status' => TaskStatus::Done])->save();

        $this->artisan('reminders:dispatch')
            ->expectsOutputToContain('1 stale state row')
            ->assertSuccessful();

        $this->assertSame(0, ReminderState::query()->where('user_id', $user->id)->count());
    }

    public function test_dispatch_caps_pushes_per_user_and_sends_the_rest_on_the_next_run(): void
    {
        [$user, $project] = $this->makeUserWithDueTask('Task 1');

        foreach (range(2, 7) as $number) {
            Task::create([
                'user_id' => $user->id,
                'project_id' => $project->id,
                'title' => "Task {$number}",
                'status' => TaskStatus::Todo,
                'priority' => 'high',
                'due_on' => '2026-12-22',
            ]);
        }

        config(['reminders.max_pushes_per_run' => 5]);

        $this->artisan('reminders:dispatch')->assertSuccessful();
        $this->assertCount(5, $this->fake->sent);
        $this->assertSame(5, ReminderState::query()->where('user_id', $user->id)->whereNotNull('pushed_at')->count());

        $this->artisan('reminders:dispatch')->assertSuccessful();
        $this->assertCount(7, $this->fake->sent);
        $this->assertSame(7, ReminderState::query()->where('user_id', $user->id)->whereNotNull('pushed_at')->count());

        $this->artisan('reminders:dispatch')->assertSuccessful();
        $this->assertCount(7, $this->fake->sent);
    }
}
