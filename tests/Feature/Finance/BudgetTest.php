<?php

namespace Tests\Feature\Finance;

use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\FinanceCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_user_can_create_a_category_budget_and_period_is_normalised(): void
    {
        $user = User::factory()->create();
        $category = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Food', 'type' => TransactionType::Expense]);

        $response = $this->actingAs($user)->post(route('finance.budgets.store'), [
            'finance_category_id' => $category->id,
            'period_start' => '2026-12-18',
            'amount' => '1500000.00',
        ]);

        $budget = Budget::sole();
        $response->assertRedirect(route('finance.budgets.index', ['period' => '2026-12']));
        $this->assertSame('2026-12-01', $budget->period_start->toDateString());
        $this->assertSame('1500000.00', $budget->amount);
        $this->assertSame($category->id, $budget->finance_category_id);
    }

    public function test_month_input_is_accepted_and_saved_as_first_day(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('finance.budgets.store'), [
            'finance_category_id' => '',
            'period_start' => '2027-01',
            'amount' => '3000000',
        ])->assertRedirect(route('finance.budgets.index', ['period' => '2027-01']));

        $budget = Budget::sole();
        $this->assertNull($budget->finance_category_id);
        $this->assertSame('2027-01-01', $budget->period_start->toDateString());
    }

    public function test_duplicate_budgets_are_rejected_for_categories_and_overall_budgets(): void
    {
        $user = User::factory()->create();
        $category = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Food', 'type' => TransactionType::Expense]);

        $payload = [
            'finance_category_id' => $category->id,
            'period_start' => '2026-12-01',
            'amount' => '1000000',
        ];

        $this->actingAs($user)->post(route('finance.budgets.store'), $payload)->assertSessionHasNoErrors();
        $this->actingAs($user)->post(route('finance.budgets.store'), $payload)->assertSessionHasErrors(['period_start']);
        $this->assertDatabaseCount('budgets', 1);

        // Nullable category: a second overall budget for the same month is also rejected.
        $overall = [
            'finance_category_id' => '',
            'period_start' => '2026-12-01',
            'amount' => '5000000',
        ];

        $this->actingAs($user)->post(route('finance.budgets.store'), $overall)->assertSessionHasNoErrors();
        $this->actingAs($user)->post(route('finance.budgets.store'), $overall)->assertSessionHasErrors(['period_start']);
        $this->assertDatabaseCount('budgets', 2);

        // Another month or another category is fine.
        $this->actingAs($user)->post(route('finance.budgets.store'), [
            'finance_category_id' => $category->id,
            'period_start' => '2027-01-01',
            'amount' => '1000000',
        ])->assertSessionHasNoErrors();
    }

    public function test_updating_a_budget_does_not_conflict_with_itself(): void
    {
        $user = User::factory()->create();
        $budget = Budget::create([
            'user_id' => $user->id,
            'period_start' => '2026-12-01',
            'amount' => '1000000.00',
        ]);

        $this->actingAs($user)->put(route('finance.budgets.update', $budget), [
            'finance_category_id' => '',
            'period_start' => '2026-12',
            'amount' => '1750000',
        ])->assertSessionHasNoErrors()->assertRedirect(route('finance.budgets.index', ['period' => '2026-12']));

        $this->assertSame('1750000.00', $budget->fresh()->amount);
    }

    public function test_budget_requires_an_owned_expense_category(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $othersCategory = FinanceCategory::create(['user_id' => $other->id, 'name' => 'Food', 'type' => TransactionType::Expense]);
        $incomeCategory = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Salary', 'type' => TransactionType::Income]);

        $base = ['period_start' => '2026-12-01', 'amount' => '500000'];

        $this->actingAs($user)->post(route('finance.budgets.store'), $base + ['finance_category_id' => $othersCategory->id])
            ->assertSessionHasErrors(['finance_category_id']);

        $this->actingAs($user)->post(route('finance.budgets.store'), $base + ['finance_category_id' => $incomeCategory->id])
            ->assertSessionHasErrors(['finance_category_id']);

        $this->actingAs($user)->post(route('finance.budgets.store'), ['finance_category_id' => '', 'period_start' => '2026-12-01', 'amount' => '0'])
            ->assertSessionHasErrors(['amount']);
    }

    public function test_user_cannot_modify_another_users_budget(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $budget = Budget::create([
            'user_id' => $owner->id,
            'period_start' => '2026-12-01',
            'amount' => '1000000.00',
        ]);

        $this->actingAs($intruder)->get(route('finance.budgets.edit', $budget))->assertForbidden();
        $this->actingAs($intruder)->put(route('finance.budgets.update', $budget), [
            'period_start' => '2026-12',
            'amount' => '1',
        ])->assertForbidden();
        $this->actingAs($intruder)->delete(route('finance.budgets.destroy', $budget))->assertForbidden();

        $this->assertDatabaseHas('budgets', ['id' => $budget->id, 'amount' => '1000000.00']);
    }

    public function test_budget_index_shows_spending_for_the_selected_month(): void
    {
        $user = User::factory()->create();
        $food = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Food', 'type' => TransactionType::Expense]);

        $categoryBudget = Budget::create([
            'user_id' => $user->id,
            'finance_category_id' => $food->id,
            'period_start' => '2026-12-01',
            'amount' => '1000000.00',
        ]);
        Budget::create([
            'user_id' => $user->id,
            'period_start' => '2026-12-01',
            'amount' => '4000000.00',
        ]);

        Transaction::create(['user_id' => $user->id, 'finance_category_id' => $food->id, 'type' => TransactionType::Expense, 'amount' => '250000.00', 'occurred_on' => '2026-12-10']);
        Transaction::create(['user_id' => $user->id, 'type' => TransactionType::Expense, 'amount' => '100000.00', 'occurred_on' => '2026-12-11']);
        // Outside the selected month: must be ignored.
        Transaction::create(['user_id' => $user->id, 'finance_category_id' => $food->id, 'type' => TransactionType::Expense, 'amount' => '900000.00', 'occurred_on' => '2027-01-02']);

        $this->actingAs($user)->get(route('finance.budgets.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSee('All categories')
            ->assertSee('Rp 250.000')
            ->assertSee('Rp 350.000')
            ->assertViewHas('period', '2026-12')
            ->assertViewHas('budgets', fn ($budgets) => $budgets->count() === 2);
    }

    public function test_budget_index_keeps_the_selected_month_at_month_end(): void
    {
        // On the 31st, parsing "2026-02" with the current day would overflow into March.
        Carbon::setTestNow(Carbon::parse('2026-03-31 10:00:00'));

        $user = User::factory()->create();
        $food = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Food', 'type' => TransactionType::Expense]);

        Budget::create([
            'user_id' => $user->id,
            'finance_category_id' => $food->id,
            'period_start' => '2026-02-01',
            'amount' => '1000000.00',
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'finance_category_id' => $food->id,
            'type' => TransactionType::Expense,
            'amount' => '250000.00',
            'occurred_on' => '2026-02-10',
        ]);

        $this->actingAs($user)->get(route('finance.budgets.index', ['period' => '2026-02']))
            ->assertOk()
            ->assertSee('Food')
            ->assertSee('Rp 250.000')
            ->assertDontSee('No budgets for')
            ->assertViewHas('period', '2026-02')
            ->assertViewHas('periodStart', fn ($start) => $start->toDateString() === '2026-02-01');

        // Default month also resolves to the first of the current month.
        $this->actingAs($user)->get(route('finance.budgets.index'))
            ->assertOk()
            ->assertViewHas('period', '2026-03')
            ->assertViewHas('periodStart', fn ($start) => $start->toDateString() === '2026-03-01');
    }

    public function test_budget_index_invalid_month_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('finance.budgets.index'))
            ->get(route('finance.budgets.index', ['period' => '2026-13']))
            ->assertRedirect(route('finance.budgets.index'))
            ->assertSessionHasErrors(['period']);
    }

    public function test_over_budget_uses_the_danger_progress_bar(): void
    {
        $user = User::factory()->create();
        $food = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Food', 'type' => TransactionType::Expense]);

        Budget::create([
            'user_id' => $user->id,
            'finance_category_id' => $food->id,
            'period_start' => '2026-12-01',
            'amount' => '100000.00',
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'finance_category_id' => $food->id,
            'type' => TransactionType::Expense,
            'amount' => '150000.00',
            'occurred_on' => '2026-12-10',
        ]);

        $this->actingAs($user)->get(route('finance.budgets.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSee('-Rp 50.000')
            ->assertSee('over budget')
            ->assertSee('rounded-full bg-danger"', false)
            ->assertDontSee('bg-danger-soft0', false);
    }
}
