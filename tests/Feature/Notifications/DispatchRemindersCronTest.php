<?php

namespace Tests\Feature\Notifications;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\PushSubscription;
use App\Models\ReminderState;
use App\Models\Task;
use App\Models\User;
use App\Notifications\PushSender;
use App\Notifications\WebPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\FakePushSender;
use Tests\TestCase;

class DispatchRemindersCronTest extends TestCase
{
    use RefreshDatabase;

    private FakePushSender $fake;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00', 'Asia/Jakarta'));

        $this->fake = new FakePushSender;
        $this->app->instance(PushSender::class, $this->fake);
        config(['reminders.cron_secret' => 'test-cron-secret-that-is-long-enough']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array{0: User, 1: Task}
     */
    private function makeUserWithDueTask(): array
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'title' => 'General',
            'status' => ProjectStatus::Active,
        ]);
        $task = Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Pay electricity bill',
            'status' => TaskStatus::Todo,
            'priority' => 'high',
            'due_on' => '2026-12-22',
        ]);
        PushSubscription::create([
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', 'https://push.example.test/cron'),
            'endpoint' => 'https://push.example.test/cron',
            'public_key' => str_repeat('a', 87),
            'auth_token' => str_repeat('b', 22),
            'content_encoding' => 'aes128gcm',
            'device_name' => 'Chrome on Android',
        ]);

        return [$user, $task];
    }

    public function test_it_rejects_requests_without_the_configured_bearer_secret(): void
    {
        $this->makeUserWithDueTask();

        $this->postJson(route('cron.reminders'))->assertUnauthorized();
        $this->postJson(route('cron.reminders'), [], ['Authorization' => 'Bearer wrong-secret'])->assertUnauthorized();
        $this->getJson(route('cron.reminders'))->assertMethodNotAllowed();

        $this->assertCount(0, $this->fake->sent);
    }

    public function test_it_rejects_every_request_when_the_cron_secret_is_not_configured(): void
    {
        $this->makeUserWithDueTask();
        config(['reminders.cron_secret' => null]);

        $this->postJson(route('cron.reminders'), [], ['Authorization' => 'Bearer '])->assertUnauthorized();
        $this->postJson(route('cron.reminders'), [], ['Authorization' => 'Bearer null'])->assertUnauthorized();

        $this->assertCount(0, $this->fake->sent);
    }

    public function test_it_dispatches_reminders_when_the_secret_matches(): void
    {
        [$user, $task] = $this->makeUserWithDueTask();
        $key = "task:{$task->id}:today";

        $response = $this->withHeader('Authorization', 'Bearer test-cron-secret-that-is-long-enough')
            ->postJson(route('cron.reminders'));

        $response->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertStringContainsString(
            'Reminder dispatch complete: 1 sent, 0 failed, 0 expired subscription(s) removed, 0 stale state row(s) pruned.',
            (string) $response->json('message'),
        );

        $this->assertCount(1, $this->fake->sent);
        $this->assertNotNull(
            ReminderState::query()->where('user_id', $user->id)->where('reminder_key', $key)->value('pushed_at')
        );
    }

    public function test_it_returns_an_error_when_push_is_not_configured(): void
    {
        $this->makeUserWithDueTask();
        $this->fake->setConfigured(false);

        $response = $this->withHeader('Authorization', 'Bearer test-cron-secret-that-is-long-enough')
            ->postJson(route('cron.reminders'));

        $response->assertServerError()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', 'Web Push is not configured. Run `php artisan webpush:keys` and set WEBPUSH_VAPID_PUBLIC_KEY and WEBPUSH_VAPID_PRIVATE_KEY.');
    }

    public function test_vercel_configuration_schedules_the_cron_endpoint_every_fifteen_minutes(): void
    {
        $config = json_decode((string) file_get_contents(base_path('vercel.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('*/15 * * * *', $config['schedules']['dispatch-reminders']['schedule']);
        $this->assertSame('/cron/reminders', $config['schedules']['dispatch-reminders']['path']);
        $this->assertSame(url('/cron/reminders'), route('cron.reminders'));
    }

    public function test_production_image_installs_the_bcmath_extension_for_web_push(): void
    {
        $dockerfile = (string) file_get_contents(base_path('Dockerfile.vercel'));

        $this->assertMatchesRegularExpression('/install-php-extensions[^\r\n]*\bbcmath\b/', $dockerfile);
        $this->assertInstanceOf(WebPushSender::class, app(WebPushSender::class));
    }
}
