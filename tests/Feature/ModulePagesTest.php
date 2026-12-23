<?php

namespace Tests\Feature;

use App\Enums\BillingCycle;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\FinanceCategory;
use App\Models\Note;
use App\Models\NoteCategory;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModulePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_module_form_pages_render_for_the_owner(): void
    {
        $user = User::factory()->create();

        $financeCategory = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Food', 'type' => TransactionType::Expense]);
        $transaction = Transaction::create([
            'user_id' => $user->id,
            'finance_category_id' => $financeCategory->id,
            'type' => TransactionType::Expense,
            'amount' => '45000.00',
            'occurred_on' => '2026-12-22',
            'description' => 'Lunch',
        ]);
        $budget = Budget::create([
            'user_id' => $user->id,
            'finance_category_id' => $financeCategory->id,
            'period_start' => '2026-12-01',
            'amount' => '1500000.00',
        ]);

        $noteCategory = NoteCategory::create(['user_id' => $user->id, 'name' => 'Ideas']);
        $note = Note::create([
            'user_id' => $user->id,
            'note_category_id' => $noteCategory->id,
            'title' => 'A note',
        ]);

        $project = Project::create(['user_id' => $user->id, 'title' => 'Launch', 'status' => ProjectStatus::Active]);
        Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'A task',
            'status' => TaskStatus::Todo,
            'priority' => TaskPriority::Medium,
        ]);

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'name' => 'Music',
            'price' => '54990.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => '2026-12-28',
            'is_active' => true,
        ]);

        $routes = [
            route('finance.transactions.create'),
            route('finance.transactions.edit', $transaction),
            route('finance.categories.create'),
            route('finance.categories.edit', $financeCategory),
            route('finance.budgets.create'),
            route('finance.budgets.edit', $budget),
            route('knowledge.notes.create'),
            route('knowledge.notes.show', $note),
            route('knowledge.notes.edit', $note),
            route('knowledge.categories.index'),
            route('projects.create'),
            route('projects.show', $project),
            route('projects.edit', $project),
            route('subscriptions.create'),
            route('subscriptions.edit', $subscription),
        ];

        foreach ($routes as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }
}
