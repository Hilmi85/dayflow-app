<?php

namespace Tests\Feature\Finance;

use App\Enums\TransactionType;
use App\Models\FinanceCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_transactions(): void
    {
        $this->get(route('finance.transactions.index'))->assertRedirect(route('login'));
        $this->post(route('finance.transactions.store'), [])->assertRedirect(route('login'));
    }

    public function test_user_can_create_a_transaction(): void
    {
        $user = User::factory()->create();
        $category = FinanceCategory::create([
            'user_id' => $user->id,
            'name' => 'Food',
            'type' => TransactionType::Expense,
        ]);

        $response = $this->actingAs($user)->post(route('finance.transactions.store'), [
            'type' => 'expense',
            'amount' => '45000.50',
            'occurred_on' => '2026-12-22',
            'finance_category_id' => $category->id,
            'description' => 'Lunch',
        ]);

        $response->assertRedirect(route('finance.transactions.index'))->assertSessionHas('status');

        $transaction = Transaction::sole();
        $this->assertSame($user->id, $transaction->user_id);
        $this->assertSame('45000.50', $transaction->amount);
        $this->assertSame(TransactionType::Expense, $transaction->type);
        $this->assertSame('2026-12-22', $transaction->occurred_on->toDateString());
        $this->assertSame($category->id, $transaction->finance_category_id);
    }

    public function test_transaction_validation_rejects_invalid_input(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('finance.transactions.store'), [
            'type' => 'transfer',
            'amount' => '-5',
            'occurred_on' => '22-12-2026',
            'description' => str_repeat('a', 1001),
        ]);

        $response->assertSessionHasErrors(['type', 'amount', 'occurred_on', 'description']);
        $this->assertDatabaseCount('transactions', 0);

        $this->actingAs($user)->post(route('finance.transactions.store'), [
            'type' => 'income',
            'amount' => '12.345',
            'occurred_on' => '2026-12-22',
        ])->assertSessionHasErrors(['amount']);

        $this->actingAs($user)->post(route('finance.transactions.store'), [
            'type' => 'income',
            'amount' => '0',
            'occurred_on' => '2026-12-22',
        ])->assertSessionHasErrors(['amount']);
    }

    public function test_category_must_belong_to_the_user_and_match_the_type(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $othersCategory = FinanceCategory::create(['user_id' => $other->id, 'name' => 'Food', 'type' => TransactionType::Expense]);
        $incomeCategory = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Salary', 'type' => TransactionType::Income]);

        $this->actingAs($user)->post(route('finance.transactions.store'), [
            'type' => 'expense',
            'amount' => '10000',
            'occurred_on' => '2026-12-22',
            'finance_category_id' => $othersCategory->id,
        ])->assertSessionHasErrors(['finance_category_id']);

        $this->actingAs($user)->post(route('finance.transactions.store'), [
            'type' => 'expense',
            'amount' => '10000',
            'occurred_on' => '2026-12-22',
            'finance_category_id' => $incomeCategory->id,
        ])->assertSessionHasErrors(['finance_category_id']);

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_user_can_update_and_delete_their_transaction(): void
    {
        $user = User::factory()->create();
        $transaction = Transaction::create([
            'user_id' => $user->id,
            'type' => TransactionType::Expense,
            'amount' => '10000.00',
            'occurred_on' => '2026-12-01',
            'description' => 'Old',
        ]);

        $this->actingAs($user)->put(route('finance.transactions.update', $transaction), [
            'type' => 'income',
            'amount' => '250000.00',
            'occurred_on' => '2026-12-05',
            'description' => 'Updated',
        ])->assertRedirect(route('finance.transactions.index'));

        $transaction->refresh();
        $this->assertSame('income', $transaction->type->value);
        $this->assertSame('250000.00', $transaction->amount);
        $this->assertSame('Updated', $transaction->description);

        $this->actingAs($user)->delete(route('finance.transactions.destroy', $transaction))
            ->assertRedirect(route('finance.transactions.index'));

        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
    }

    public function test_user_cannot_access_another_users_transaction(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $transaction = Transaction::create([
            'user_id' => $owner->id,
            'type' => TransactionType::Expense,
            'amount' => '10000.00',
            'occurred_on' => '2026-12-01',
        ]);

        $this->actingAs($intruder)->get(route('finance.transactions.edit', $transaction))->assertForbidden();
        $this->actingAs($intruder)->put(route('finance.transactions.update', $transaction), [
            'type' => 'expense',
            'amount' => '1',
            'occurred_on' => '2026-12-01',
        ])->assertForbidden();
        $this->actingAs($intruder)->delete(route('finance.transactions.destroy', $transaction))->assertForbidden();

        $this->assertDatabaseHas('transactions', ['id' => $transaction->id, 'amount' => '10000.00']);
    }

    public function test_index_only_lists_own_transactions_and_applies_filters(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $food = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Food', 'type' => TransactionType::Expense]);

        Transaction::create(['user_id' => $user->id, 'type' => TransactionType::Income, 'amount' => '5000000.00', 'occurred_on' => '2026-12-02', 'description' => 'Salary']);
        Transaction::create(['user_id' => $user->id, 'finance_category_id' => $food->id, 'type' => TransactionType::Expense, 'amount' => '45000.00', 'occurred_on' => '2026-12-20', 'description' => 'Lunch']);
        Transaction::create(['user_id' => $user->id, 'type' => TransactionType::Expense, 'amount' => '20000.00', 'occurred_on' => '2026-11-15', 'description' => 'Bus ticket']);
        Transaction::create(['user_id' => $other->id, 'type' => TransactionType::Income, 'amount' => '99000000.00', 'occurred_on' => '2026-12-02', 'description' => 'Secret income']);

        $this->actingAs($user)->get(route('finance.transactions.index'))
            ->assertOk()
            ->assertSee('Lunch')
            ->assertSee('Salary')
            ->assertDontSee('Secret income')
            ->assertViewHas('incomeTotal', '5000000.00')
            ->assertViewHas('expenseTotal', '65000.00');

        // Filter by type and date range.
        $this->actingAs($user)->get(route('finance.transactions.index', [
            'type' => 'expense',
            'from' => '2026-12-01',
            'to' => '2026-12-31',
        ]))
            ->assertOk()
            ->assertSee('Lunch')
            ->assertDontSee('Bus ticket')
            ->assertDontSee('Salary')
            ->assertViewHas('incomeTotal', '0.00')
            ->assertViewHas('expenseTotal', '45000.00');

        // Filter by category and search term.
        $this->actingAs($user)->get(route('finance.transactions.index', [
            'category_id' => $food->id,
            'q' => 'lun',
        ]))
            ->assertOk()
            ->assertSee('Lunch')
            ->assertDontSee('Bus ticket');
    }

    public function test_index_renders_mobile_summary_order_compact_filters_and_active_chips(): void
    {
        $user = User::factory()->create();
        $food = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Food', 'type' => TransactionType::Expense]);

        Transaction::create(['user_id' => $user->id, 'type' => TransactionType::Income, 'amount' => '5000000.00', 'occurred_on' => '2026-12-02', 'description' => 'Salary']);
        Transaction::create(['user_id' => $user->id, 'finance_category_id' => $food->id, 'type' => TransactionType::Expense, 'amount' => '45000.00', 'occurred_on' => '2026-12-20', 'description' => 'Lunch']);

        $this->actingAs($user)
            ->get(route('finance.transactions.index'))
            ->assertOk()
            ->assertSee('aria-label="Transaction totals"', false)
            ->assertSee('aria-label="Net total"', false)
            ->assertSee('aria-label="Income total"', false)
            ->assertSee('aria-label="Expense total"', false)
            ->assertSee('class="df-stagger grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-4"', false)
            ->assertSee('Net cash flow')
            ->assertSee('Surplus')
            ->assertSee('aria-label="Transaction filters"', false)
            ->assertSee('aria-label="Mobile transaction filters"', false)
            ->assertSee('aria-controls="mobile-filters"', false)
            ->assertSee('id="mobile-filters"', false)
            ->assertSee('x-data="{ filtersOpen: false }"', false)
            ->assertSeeInOrder([
                'aria-label="Transaction totals"',
                'aria-label="Net total"',
                'aria-label="Income total"',
                'aria-label="Expense total"',
                'aria-label="Mobile transaction filters"',
                '<table',
            ], false);

        $this->actingAs($user)
            ->get(route('finance.transactions.index', ['type' => 'expense']))
            ->assertOk()
            ->assertSee('Deficit');

        $this->actingAs($user)
            ->get(route('finance.transactions.index', [
                'q' => 'Lunch',
                'type' => 'expense',
                'category_id' => $food->id,
                'from' => '2026-12-01',
                'to' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSee('aria-label="Active filters"', false)
            ->assertSee('Search: Lunch')
            ->assertSee('Type: Expense')
            ->assertSee('Category: Food')
            ->assertSee('From: 1 Dec 2026')
            ->assertSee('To: 31 Dec 2026')
            ->assertSee('aria-label="Remove filter Type: Expense"', false);
    }

    public function test_transactions_are_paginated(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 17; $i++) {
            Transaction::create([
                'user_id' => $user->id,
                'type' => TransactionType::Expense,
                'amount' => '1000.00',
                'occurred_on' => '2026-12-01',
                'description' => "Transaction {$i}",
            ]);
        }

        $this->actingAs($user)->get(route('finance.transactions.index'))
            ->assertOk()
            ->assertViewHas('transactions', fn ($paginator) => $paginator->total() === 17 && $paginator->count() === 15);
    }
}
