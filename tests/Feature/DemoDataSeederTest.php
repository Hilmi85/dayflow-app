<?php

namespace Tests\Feature;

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
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_populates_every_module_for_a_verified_demo_user(): void
    {
        $this->seed(DemoDataSeeder::class);

        $user = User::where('email', DemoDataSeeder::DEMO_EMAIL)->firstOrFail();

        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check(DemoDataSeeder::DEMO_PASSWORD, $user->password));

        $this->assertSame(11, FinanceCategory::where('user_id', $user->id)->count());
        $this->assertSame(6, Budget::where('user_id', $user->id)->count());
        $this->assertGreaterThan(100, Transaction::where('user_id', $user->id)->count());
        $this->assertTrue(Transaction::where('user_id', $user->id)->where('type', TransactionType::Income->value)->exists());
        $this->assertTrue(Transaction::where('user_id', $user->id)->where('type', TransactionType::Expense->value)->exists());

        $this->assertSame(5, NoteCategory::where('user_id', $user->id)->count());
        $this->assertSame(8, Tag::where('user_id', $user->id)->count());
        $this->assertSame(10, Note::where('user_id', $user->id)->count());
        $this->assertSame(2, Note::where('user_id', $user->id)->where('is_pinned', true)->count());
        $this->assertTrue(Note::where('user_id', $user->id)->has('tags')->exists());

        $this->assertSame(6, Project::where('user_id', $user->id)->count());
        $this->assertGreaterThanOrEqual(20, Task::where('user_id', $user->id)->count());
        $this->assertTrue(Task::where('user_id', $user->id)->whereDate('due_on', today()->toDateString())->exists());

        $this->assertSame(8, Subscription::where('user_id', $user->id)->count());
        $this->assertSame(4, Subscription::where('user_id', $user->id)->where('is_active', true)
            ->whereDate('next_payment_on', '>=', today()->toDateString())
            ->whereDate('next_payment_on', '<=', today()->copy()->addDays(7)->toDateString())
            ->count());

        $this->assertContainsOnlyInstancesOf(Transaction::class, Transaction::where('user_id', $user->id)->get()->all());
        $this->assertSame(0, Transaction::where('user_id', '!=', $user->id)->count());

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Raka Pratama')
            ->assertSee('Netflix Premium')
            ->assertSee('Rp');
    }

    public function test_demo_seeder_is_idempotent_and_does_not_overwrite_existing_demo_data(): void
    {
        $this->seed(DemoDataSeeder::class);

        $countsBefore = [
            'users' => User::count(),
            'transactions' => Transaction::count(),
            'notes' => Note::count(),
            'projects' => Project::count(),
            'tasks' => Task::count(),
            'subscriptions' => Subscription::count(),
        ];

        $this->seed(DemoDataSeeder::class);

        $this->assertSame($countsBefore['users'], User::count());
        $this->assertSame($countsBefore['transactions'], Transaction::count());
        $this->assertSame($countsBefore['notes'], Note::count());
        $this->assertSame($countsBefore['projects'], Project::count());
        $this->assertSame($countsBefore['tasks'], Task::count());
        $this->assertSame($countsBefore['subscriptions'], Subscription::count());
    }

    public function test_demo_seeder_does_not_run_outside_local_or_testing_environments(): void
    {
        $this->app->instance('env', 'production');

        app(DemoDataSeeder::class)->run();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseMissing('users', ['email' => DemoDataSeeder::DEMO_EMAIL]);
    }
}
