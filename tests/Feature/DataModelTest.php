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
use App\Models\Tag;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DataModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_user_owned_table_has_an_owner_column(): void
    {
        $ownedTables = [
            'finance_categories',
            'transactions',
            'budgets',
            'note_categories',
            'notes',
            'tags',
            'projects',
            'tasks',
            'subscriptions',
        ];

        foreach ($ownedTables as $table) {
            $this->assertTrue(Schema::hasColumn($table, 'user_id'), "{$table} is missing user_id.");
        }
    }

    public function test_money_columns_use_decimal_types(): void
    {
        $user = User::factory()->create();

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'type' => TransactionType::Expense,
            'amount' => '45000.5',
            'occurred_on' => '2026-12-22',
        ]);
        $budget = Budget::create([
            'user_id' => $user->id,
            'period_start' => '2026-12-01',
            'amount' => '1500000',
        ]);
        $subscription = Subscription::create([
            'user_id' => $user->id,
            'name' => 'Storage',
            'price' => '99000',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => '2027-01-05',
        ]);

        // Values are read back as fixed-scale decimal strings, never floats.
        $this->assertSame('45000.50', $transaction->fresh()->amount);
        $this->assertSame('1500000.00', $budget->fresh()->amount);
        $this->assertSame('99000.00', $subscription->fresh()->price);

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            $this->assertSame('decimal(15,2)', strtolower(Schema::getColumnType('transactions', 'amount', true)));
            $this->assertSame('decimal(15,2)', strtolower(Schema::getColumnType('budgets', 'amount', true)));
            $this->assertSame('decimal(12,2)', strtolower(Schema::getColumnType('subscriptions', 'price', true)));
        }
    }

    public function test_user_owns_records_across_all_modules(): void
    {
        $user = User::factory()->create();

        $category = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Food', 'type' => TransactionType::Expense]);
        $transaction = Transaction::create([
            'user_id' => $user->id,
            'finance_category_id' => $category->id,
            'type' => TransactionType::Expense,
            'amount' => '45000.00',
            'occurred_on' => '2026-12-22',
            'description' => 'Lunch',
        ]);
        $budget = Budget::create([
            'user_id' => $user->id,
            'finance_category_id' => $category->id,
            'period_start' => '2026-12-01',
            'amount' => '1500000.00',
        ]);

        $noteCategory = NoteCategory::create(['user_id' => $user->id, 'name' => 'Ideas']);
        $tag = Tag::create(['user_id' => $user->id, 'name' => 'dayflow']);
        $note = Note::create([
            'user_id' => $user->id,
            'note_category_id' => $noteCategory->id,
            'title' => 'Launch checklist',
            'body' => 'Ship the foundation first.',
            'bookmarked_url' => 'https://example.com/guide',
            'is_pinned' => true,
        ]);
        $note->tags()->attach($tag);

        $project = Project::create([
            'user_id' => $user->id,
            'title' => 'Dayflow',
            'description' => 'Personal life management system.',
            'status' => ProjectStatus::Active,
            'deadline' => '2027-01-31',
        ]);
        $task = Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Design schema',
            'status' => TaskStatus::InProgress,
            'priority' => TaskPriority::High,
            'due_on' => '2026-12-24',
        ]);

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'name' => 'Music streaming',
            'price' => '54990.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => '2027-01-05',
            'category' => 'Entertainment',
            'is_active' => true,
        ]);

        $this->assertCount(1, $user->financeCategories);
        $this->assertCount(1, $user->transactions);
        $this->assertCount(1, $user->budgets);
        $this->assertCount(1, $user->noteCategories);
        $this->assertCount(1, $user->notes);
        $this->assertCount(1, $user->tags);
        $this->assertCount(1, $user->projects);
        $this->assertCount(1, $user->tasks);
        $this->assertCount(1, $user->subscriptions);

        // Casts and relationships.
        $this->assertSame(TransactionType::Expense, $transaction->type);
        $this->assertSame('45000.00', $transaction->amount);
        $this->assertSame('2026-12-22', $transaction->occurred_on->toDateString());
        $this->assertTrue($transaction->category->is($category));

        $this->assertSame('1500000.00', $budget->amount);
        $this->assertSame('2026-12-01', $budget->period_start->toDateString());
        $this->assertTrue($budget->category->is($category));

        $this->assertTrue($note->is_pinned);
        $this->assertTrue($note->category->is($noteCategory));
        $this->assertTrue($note->tags->first()->is($tag));
        $this->assertTrue($tag->notes->first()->is($note));

        $this->assertSame(ProjectStatus::Active, $project->status);
        $this->assertSame('2027-01-31', $project->deadline->toDateString());
        $this->assertTrue($project->tasks->first()->is($task));

        $this->assertSame(TaskStatus::InProgress, $task->status);
        $this->assertSame(TaskPriority::High, $task->priority);
        $this->assertTrue($task->project->is($project));

        $this->assertSame(BillingCycle::Monthly, $subscription->billing_cycle);
        $this->assertSame('54990.00', $subscription->price);
        $this->assertTrue($subscription->is_active);
    }

    public function test_deleting_a_category_keeps_transactions_and_budgets_uncategorized(): void
    {
        $user = User::factory()->create();
        $category = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Transport', 'type' => TransactionType::Expense]);

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'finance_category_id' => $category->id,
            'type' => TransactionType::Expense,
            'amount' => '20000.00',
            'occurred_on' => '2026-12-22',
        ]);
        $budget = Budget::create([
            'user_id' => $user->id,
            'finance_category_id' => $category->id,
            'period_start' => '2026-12-01',
            'amount' => '300000.00',
        ]);

        $category->delete();

        $this->assertNull($transaction->fresh()->finance_category_id);
        $this->assertNull($budget->fresh()->finance_category_id);
    }

    public function test_deleting_a_project_removes_its_tasks_and_deleting_a_note_detaches_tags(): void
    {
        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'title' => 'Temporary project']);
        $task = Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Temporary task',
        ]);

        $note = Note::create(['user_id' => $user->id, 'title' => 'Temporary note']);
        $tag = Tag::create(['user_id' => $user->id, 'name' => 'temp']);
        $note->tags()->attach($tag);

        $project->delete();
        $note->delete();

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
        $this->assertDatabaseMissing('note_tag', ['tag_id' => $tag->id]);
        // The tag itself is still owned data and remains until explicitly deleted.
        $this->assertDatabaseHas('tags', ['id' => $tag->id]);
    }

    public function test_deleting_a_user_removes_all_owned_records(): void
    {
        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'title' => 'Owned project']);
        Task::create(['user_id' => $user->id, 'project_id' => $project->id, 'title' => 'Owned task']);
        Subscription::create([
            'user_id' => $user->id,
            'name' => 'Owned subscription',
            'price' => '10000.00',
            'billing_cycle' => BillingCycle::Yearly,
            'next_payment_on' => '2027-01-01',
        ]);

        $user->delete();

        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('tasks', 0);
        $this->assertDatabaseCount('subscriptions', 0);
    }
}
