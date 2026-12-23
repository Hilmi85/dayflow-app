<?php

namespace Tests\Feature;

use App\Enums\BillingCycle;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TransactionType;
use App\Models\FinanceCategory;
use App\Models\Note;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_renders_empty_states_for_a_new_user(): void
    {
        $user = User::factory()->create(['name' => 'Ilham Pratama']);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Ilham Pratama')
            ->assertSee('Nothing due today')
            ->assertSee('No upcoming deadlines')
            ->assertSee('No notes yet')
            ->assertSee('Rp 0');
    }

    public function test_dashboard_summarises_only_the_authenticated_users_records(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00'));

        $user = User::factory()->create();
        $other = User::factory()->create();

        $category = FinanceCategory::create([
            'user_id' => $user->id,
            'name' => 'Salary',
            'type' => TransactionType::Income,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'finance_category_id' => $category->id,
            'type' => TransactionType::Income,
            'amount' => '5000000.00',
            'occurred_on' => '2026-12-02',
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'type' => TransactionType::Expense,
            'amount' => '1250000.00',
            'occurred_on' => '2026-12-20',
        ]);

        // Another user's data must never leak into this dashboard.
        Transaction::create([
            'user_id' => $other->id,
            'type' => TransactionType::Income,
            'amount' => '99000000.00',
            'occurred_on' => '2026-12-05',
        ]);

        $project = Project::create([
            'user_id' => $user->id,
            'title' => 'Dayflow launch',
            'status' => ProjectStatus::Active,
        ]);

        $otherProject = Project::create([
            'user_id' => $other->id,
            'title' => 'Other project',
            'status' => ProjectStatus::Active,
        ]);

        Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Write setup docs',
            'status' => TaskStatus::Todo,
            'priority' => TaskPriority::High,
            'due_on' => '2026-12-22',
        ]);

        Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Review schema',
            'status' => TaskStatus::InProgress,
            'priority' => TaskPriority::Medium,
            'due_on' => '2026-12-25',
        ]);

        Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Finished task',
            'status' => TaskStatus::Done,
            'priority' => TaskPriority::Low,
            'due_on' => '2026-12-22',
        ]);

        Task::create([
            'user_id' => $other->id,
            'project_id' => $otherProject->id,
            'title' => 'Secret other task',
            'status' => TaskStatus::Todo,
            'priority' => TaskPriority::High,
            'due_on' => '2026-12-22',
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'name' => 'Cloud storage',
            'price' => '99000.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => '2026-12-30',
            'is_active' => true,
        ]);

        Note::create([
            'user_id' => $user->id,
            'title' => 'Weekly reflection',
            'is_pinned' => true,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Rp 3.750.000')
            ->assertSee('Rp 5.000.000')
            ->assertSee('Rp 1.250.000')
            ->assertSee('Write setup docs')
            ->assertSee('Review schema')
            ->assertSee('Weekly reflection')
            ->assertDontSee('Finished task')
            ->assertDontSee('Secret other task')
            ->assertDontSee('Rp 99.000.000')
            ->assertDontSee('Other project');

        // Two open tasks belong to the current user: one due today and one later this week.
        $response->assertViewHas('openTasks', 2)
            ->assertViewHas('activeProjects', 1)
            ->assertViewHas('activeSubscriptions', 1)
            ->assertViewHas('balanceThisMonth', '3750000.00');
    }

    public function test_dashboard_lists_active_subscriptions_due_within_seven_days_only(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00'));

        $user = User::factory()->create();

        Subscription::create([
            'user_id' => $user->id,
            'name' => 'Cloud storage',
            'price' => '99000.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => '2026-12-25',
            'is_active' => true,
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'name' => 'Streaming',
            'price' => '54990.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => '2026-12-23',
            'is_active' => false,
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'name' => 'Yearly backup',
            'price' => '1200000.00',
            'billing_cycle' => BillingCycle::Yearly,
            'next_payment_on' => '2027-01-10',
            'is_active' => true,
        ]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Cloud storage')
            ->assertSee('Rp 99.000')
            ->assertDontSee('Streaming')
            ->assertDontSee('Yearly backup')
            ->assertViewHas('dueSoonSubscriptions', fn ($subscriptions) => $subscriptions->count() === 1);
    }

    public function test_dashboard_subscription_reminders_include_exact_boundaries_only(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00'));

        $user = User::factory()->create();

        $make = fn (string $name, string $date) => Subscription::create([
            'user_id' => $user->id,
            'name' => $name,
            'price' => '50000.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => $date,
            'is_active' => true,
        ]);

        $make('Due today', '2026-12-22');
        $make('Due in seven days', '2026-12-29');
        $make('Due yesterday', '2026-12-21');
        $make('Due in eight days', '2026-12-30');

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Due today')
            ->assertSee('Due in seven days')
            ->assertDontSee('Due yesterday')
            ->assertDontSee('Due in eight days')
            ->assertViewHas('dueSoonSubscriptions', fn ($subscriptions) => $subscriptions->pluck('name')->all() === ['Due today', 'Due in seven days']);
    }

    public function test_dashboard_cash_flow_series_covers_the_last_six_months_with_boundaries(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00'));

        $user = User::factory()->create();
        $other = User::factory()->create();

        $transaction = fn (int $userId, TransactionType $type, string $amount, string $date) => Transaction::create([
            'user_id' => $userId,
            'type' => $type->value,
            'amount' => $amount,
            'occurred_on' => $date,
        ]);

        // First included day of the six-month window (July 2026).
        $transaction($user->id, TransactionType::Income, '5000000.00', '2026-07-01');
        $transaction($user->id, TransactionType::Expense, '1250000.50', '2026-07-31');
        $transaction($user->id, TransactionType::Expense, '100000.00', '2026-08-05');
        $transaction($user->id, TransactionType::Income, '100000.00', '2026-09-15');
        $transaction($user->id, TransactionType::Expense, '300000.00', '2026-12-22');

        // Outside the six-month window and the current month.
        $transaction($user->id, TransactionType::Income, '700000.00', '2026-06-30');
        $transaction($user->id, TransactionType::Expense, '800000.00', '2027-01-01');

        // Another owner's records must never be included.
        $transaction($other->id, TransactionType::Income, '99000000.00', '2026-12-01');

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertDontSee('Rp 99.000.000')
            ->assertViewHas('balanceThisMonth', '-300000.00')
            ->assertViewHas('cashflowSeries', function (array $series): bool {
                $expected = [
                    ['label' => 'Jul 2026', 'income' => '5000000.00', 'expense' => '1250000.50'],
                    ['label' => 'Aug 2026', 'income' => '0.00', 'expense' => '100000.00'],
                    ['label' => 'Sep 2026', 'income' => '100000.00', 'expense' => '0.00'],
                    ['label' => 'Oct 2026', 'income' => '0.00', 'expense' => '0.00'],
                    ['label' => 'Nov 2026', 'income' => '0.00', 'expense' => '0.00'],
                    ['label' => 'Dec 2026', 'income' => '0.00', 'expense' => '300000.00'],
                ];

                return $series === $expected;
            });
    }

    public function test_dashboard_monthly_money_summaries_remain_decimal_strings(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00'));

        $user = User::factory()->create();

        Transaction::create([
            'user_id' => $user->id,
            'type' => TransactionType::Income,
            'amount' => '0.10',
            'occurred_on' => '2026-12-02',
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'type' => TransactionType::Expense,
            'amount' => '0.03',
            'occurred_on' => '2026-12-03',
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('incomeThisMonth', '0.10')
            ->assertViewHas('expenseThisMonth', '0.03')
            ->assertViewHas('balanceThisMonth', '0.07');
    }
}
