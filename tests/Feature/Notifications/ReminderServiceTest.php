<?php

namespace Tests\Feature\Notifications;

use App\Enums\BillingCycle;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\FinanceCategory;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use App\Reminders\Reminder;
use App\Reminders\ReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReminderServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function service(): ReminderService
    {
        return app(ReminderService::class);
    }

    /**
     * @param  list<Reminder>  $reminders
     * @return list<string>
     */
    private function keys(array $reminders): array
    {
        return array_map(fn (Reminder $reminder) => $reminder->key, $reminders);
    }

    public function test_tasks_are_classified_as_overdue_today_and_upcoming_and_done_is_ignored(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00', 'Asia/Jakarta'));

        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'title' => 'Website relaunch',
            'status' => ProjectStatus::Active,
        ]);

        $overdue = Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Send proposal',
            'status' => TaskStatus::Todo,
            'priority' => 'high',
            'due_on' => '2026-12-20',
        ]);
        $today = Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Review copy',
            'status' => TaskStatus::InProgress,
            'priority' => 'medium',
            'due_on' => '2026-12-22',
        ]);
        $upcoming = Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Publish site',
            'status' => TaskStatus::Todo,
            'priority' => 'low',
            'due_on' => '2026-12-24',
        ]);
        $later = Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Later task',
            'status' => TaskStatus::Todo,
            'priority' => 'low',
            'due_on' => '2026-12-26',
        ]);
        $done = Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Already finished',
            'status' => TaskStatus::Done,
            'priority' => 'high',
            'due_on' => '2026-12-20',
        ]);

        $reminders = $this->service()->forUser($user);

        $this->assertSame([
            "task:{$overdue->id}:overdue",
            "task:{$today->id}:today",
            "task:{$upcoming->id}:upcoming",
        ], $this->keys($reminders));

        $this->assertSame('overdue', $reminders[0]->group);
        $this->assertSame('danger', $reminders[0]->tone);
        $this->assertStringContainsString('2 days ago', $reminders[0]->message);
        $this->assertStringContainsString('Website relaunch', $reminders[0]->message);
        $this->assertSame(route('projects.show', $project), $reminders[0]->url);

        $this->assertSame('today', $reminders[1]->group);
        $this->assertSame('warning', $reminders[1]->tone);

        $this->assertSame('upcoming', $reminders[2]->group);
        $this->assertSame('accent', $reminders[2]->tone);
        $this->assertNotContains("task:{$later->id}:upcoming", $this->keys($reminders));
        $this->assertNotContains("task:{$done->id}:overdue", $this->keys($reminders));
    }

    public function test_subscriptions_only_remind_for_active_subscriptions_and_include_price(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00', 'Asia/Jakarta'));

        $user = User::factory()->create();

        $overdue = Subscription::create([
            'user_id' => $user->id,
            'name' => 'Cloud storage',
            'price' => '99000.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => '2026-12-21',
            'is_active' => true,
        ]);
        $today = Subscription::create([
            'user_id' => $user->id,
            'name' => 'Music plan',
            'price' => '540000.00',
            'billing_cycle' => BillingCycle::Yearly,
            'next_payment_on' => '2026-12-22',
            'is_active' => true,
        ]);
        $inactive = Subscription::create([
            'user_id' => $user->id,
            'name' => 'Old gym app',
            'price' => '50000.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => '2026-12-20',
            'is_active' => false,
        ]);

        $reminders = $this->service()->forUser($user);

        $this->assertSame([
            "subscription:{$overdue->id}:overdue",
            "subscription:{$today->id}:today",
        ], $this->keys($reminders));
        $this->assertStringContainsString('Rp 99.000', $reminders[0]->message);
        $this->assertStringContainsString('per month', $reminders[0]->message);
        $this->assertStringContainsString('Rp 540.000', $reminders[1]->message);
        $this->assertStringContainsString('per year', $reminders[1]->message);
        $this->assertNotContains("subscription:{$inactive->id}:overdue", $this->keys($reminders));
    }

    public function test_project_deadlines_only_remind_for_active_projects_and_report_progress(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00', 'Asia/Jakarta'));

        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'title' => 'Kitchen renovation',
            'status' => ProjectStatus::Active,
            'deadline' => '2026-12-23',
        ]);
        Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Pick tiles',
            'status' => TaskStatus::Done,
            'priority' => 'medium',
        ]);
        Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Order cabinets',
            'status' => TaskStatus::Todo,
            'priority' => 'medium',
        ]);

        Project::create([
            'user_id' => $user->id,
            'title' => 'Someday idea',
            'status' => ProjectStatus::Planned,
            'deadline' => '2026-12-22',
        ]);

        $reminders = $this->service()->forUser($user);

        $this->assertCount(1, $reminders);
        $this->assertSame("project:{$project->id}:upcoming", $reminders[0]->key);
        $this->assertStringContainsString('Kitchen renovation', $reminders[0]->message);
        $this->assertStringContainsString('50% complete', $reminders[0]->message);
    }

    public function test_budgets_warn_at_configured_threshold_and_flag_exceeded_amounts_for_current_month(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00', 'Asia/Jakarta'));

        $user = User::factory()->create();
        $food = FinanceCategory::create([
            'user_id' => $user->id,
            'name' => 'Food',
            'type' => TransactionType::Expense,
        ]);
        $transport = FinanceCategory::create([
            'user_id' => $user->id,
            'name' => 'Transport',
            'type' => TransactionType::Expense,
        ]);

        $warning = Budget::create([
            'user_id' => $user->id,
            'finance_category_id' => $food->id,
            'period_start' => '2026-12-01',
            'amount' => '1000000.00',
        ]);
        $exceeded = Budget::create([
            'user_id' => $user->id,
            'period_start' => '2026-12-01',
            'amount' => '700000.00',
        ]);
        $safe = Budget::create([
            'user_id' => $user->id,
            'finance_category_id' => $transport->id,
            'period_start' => '2026-12-01',
            'amount' => '500000.00',
        ]);
        $oldMonth = Budget::create([
            'user_id' => $user->id,
            'period_start' => '2026-11-01',
            'amount' => '1.00',
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'finance_category_id' => $food->id,
            'type' => TransactionType::Expense,
            'amount' => '800000.00',
            'occurred_on' => '2026-12-05',
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'finance_category_id' => $transport->id,
            'type' => TransactionType::Expense,
            'amount' => '100000.00',
            'occurred_on' => '2026-12-06',
        ]);
        // Income and other months/users must not count toward the budget.
        Transaction::create([
            'user_id' => $user->id,
            'finance_category_id' => $food->id,
            'type' => TransactionType::Income,
            'amount' => '5000000.00',
            'occurred_on' => '2026-12-11',
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'finance_category_id' => $food->id,
            'type' => TransactionType::Expense,
            'amount' => '900000.00',
            'occurred_on' => '2026-11-30',
        ]);

        $otherUser = User::factory()->create();
        Transaction::create([
            'user_id' => $otherUser->id,
            'type' => TransactionType::Expense,
            'amount' => '9000000.00',
            'occurred_on' => '2026-12-12',
        ]);

        $reminders = $this->service()->forUser($user);
        $budgetReminders = array_values(array_filter(
            $reminders,
            fn (Reminder $reminder) => $reminder->type === 'budget'
        ));

        $keys = $this->keys($budgetReminders);

        $this->assertSame([
            "budget:{$exceeded->id}:2026-12:exceeded",
            "budget:{$warning->id}:2026-12:warning",
        ], $keys);
        $this->assertNotContains("budget:{$safe->id}:2026-12:warning", $keys);
        $this->assertNotContains("budget:{$safe->id}:2026-12:exceeded", $keys);
        foreach ($keys as $key) {
            $this->assertStringNotContainsString("budget:{$oldMonth->id}:", $key);
        }

        $this->assertSame('danger', $budgetReminders[0]->tone);
        $this->assertStringContainsString('Spent Rp 900.000 of Rp 700.000', $budgetReminders[0]->message);
        $this->assertStringContainsString('129%', $budgetReminders[0]->message);
        $this->assertStringContainsString('December 2026', $budgetReminders[0]->message);
        $this->assertSame(route('finance.budgets.index', ['period' => '2026-12']), $budgetReminders[0]->url);

        $this->assertSame('warning', $budgetReminders[1]->tone);
        $this->assertStringContainsString('Food', $budgetReminders[1]->title);
        $this->assertStringContainsString('80%', $budgetReminders[1]->message);
    }

    public function test_reminders_are_scoped_to_the_owner_and_respect_preferences(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00', 'Asia/Jakarta'));

        $user = User::factory()->create();
        $other = User::factory()->create();

        $otherProject = Project::create([
            'user_id' => $other->id,
            'title' => 'Other project',
            'status' => ProjectStatus::Active,
        ]);
        $project = Project::create([
            'user_id' => $user->id,
            'title' => 'My project',
            'status' => ProjectStatus::Active,
        ]);

        Task::create([
            'user_id' => $other->id,
            'project_id' => $otherProject->id,
            'title' => 'Someone else task',
            'status' => TaskStatus::Todo,
            'priority' => 'high',
            'due_on' => '2026-12-22',
        ]);
        Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'My task',
            'status' => TaskStatus::Todo,
            'priority' => 'high',
            'due_on' => '2026-12-22',
        ]);
        Subscription::create([
            'user_id' => $user->id,
            'name' => 'My subscription',
            'price' => '10000.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => '2026-12-22',
            'is_active' => true,
        ]);

        $all = $this->service()->forUser($user);
        $this->assertStringNotContainsString('Someone else task', json_encode(array_map(fn ($r) => $r->toArray(), $all)));

        $user->updateNotificationPreferences(['subscriptions' => false]);
        $user->refresh();

        $filtered = $this->keys($this->service()->forUser($user));
        $this->assertCount(1, $filtered);
        $this->assertStringStartsWith('task:', $filtered[0]);

        $user->updateNotificationPreferences(['enabled' => false]);
        $user->refresh();

        $this->assertSame([], $this->service()->forUser($user));
    }
}
