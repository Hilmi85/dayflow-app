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
use Tests\TestCase;

class RouteProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_every_protected_route(): void
    {
        $user = User::factory()->create();

        $category = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Food', 'type' => TransactionType::Expense]);
        $transaction = Transaction::create([
            'user_id' => $user->id,
            'finance_category_id' => $category->id,
            'type' => TransactionType::Expense,
            'amount' => '10000.00',
            'occurred_on' => '2026-12-22',
        ]);
        $budget = Budget::create([
            'user_id' => $user->id,
            'finance_category_id' => $category->id,
            'period_start' => '2026-12-01',
            'amount' => '500000.00',
        ]);

        $noteCategory = NoteCategory::create(['user_id' => $user->id, 'name' => 'Ideas']);
        $tag = Tag::create(['user_id' => $user->id, 'name' => 'ideas']);
        $note = Note::create([
            'user_id' => $user->id,
            'note_category_id' => $noteCategory->id,
            'title' => 'Private note',
        ]);
        $note->tags()->attach($tag->id);

        $project = Project::create(['user_id' => $user->id, 'title' => 'Launch', 'status' => ProjectStatus::Active]);
        $task = Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Task',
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

        $getRoutes = [
            route('dashboard'),
            route('finance.transactions.index'),
            route('finance.transactions.create'),
            route('finance.transactions.edit', $transaction),
            route('finance.categories.index'),
            route('finance.categories.create'),
            route('finance.categories.edit', $category),
            route('finance.budgets.index'),
            route('finance.budgets.create'),
            route('finance.budgets.edit', $budget),
            route('knowledge.notes.index'),
            route('knowledge.notes.create'),
            route('knowledge.notes.show', $note),
            route('knowledge.notes.edit', $note),
            route('knowledge.categories.index'),
            route('projects.index'),
            route('projects.create'),
            route('projects.show', $project),
            route('projects.edit', $project),
            route('subscriptions.index'),
            route('subscriptions.create'),
            route('subscriptions.edit', $subscription),
            route('profile.edit'),
            route('settings.edit'),
        ];

        foreach ($getRoutes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $writeRoutes = [
            ['post', route('finance.transactions.store')],
            ['put', route('finance.transactions.update', $transaction)],
            ['delete', route('finance.transactions.destroy', $transaction)],
            ['post', route('finance.categories.store')],
            ['put', route('finance.categories.update', $category)],
            ['delete', route('finance.categories.destroy', $category)],
            ['post', route('finance.budgets.store')],
            ['put', route('finance.budgets.update', $budget)],
            ['delete', route('finance.budgets.destroy', $budget)],
            ['post', route('knowledge.notes.store')],
            ['put', route('knowledge.notes.update', $note)],
            ['patch', route('knowledge.notes.pin', $note)],
            ['delete', route('knowledge.notes.destroy', $note)],
            ['post', route('knowledge.categories.store')],
            ['put', route('knowledge.categories.update', $noteCategory)],
            ['delete', route('knowledge.categories.destroy', $noteCategory)],
            ['delete', route('knowledge.tags.destroy', $tag)],
            ['post', route('projects.store')],
            ['put', route('projects.update', $project)],
            ['delete', route('projects.destroy', $project)],
            ['post', route('projects.tasks.store', $project)],
            ['patch', route('projects.tasks.update', $task)],
            ['delete', route('projects.tasks.destroy', $task)],
            ['post', route('subscriptions.store')],
            ['put', route('subscriptions.update', $subscription)],
            ['delete', route('subscriptions.destroy', $subscription)],
            ['patch', route('profile.update')],
            ['delete', route('profile.destroy')],
        ];

        foreach ($writeRoutes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect(route('login'));
        }

        // None of the guest requests changed stored records.
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id]);
        $this->assertDatabaseHas('notes', ['id' => $note->id, 'title' => 'Private note']);
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
        $this->assertDatabaseHas('subscriptions', ['id' => $subscription->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseCount('note_tag', 1);
    }
}
