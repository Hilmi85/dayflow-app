<?php

namespace Tests\Feature\Finance;

use App\Enums\TransactionType;
use App\Models\FinanceCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_update_and_delete_a_category(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('finance.categories.store'), [
            'name' => 'Food',
            'type' => 'expense',
        ])->assertRedirect(route('finance.categories.index'));

        $category = FinanceCategory::sole();
        $this->assertSame($user->id, $category->user_id);
        $this->assertSame(TransactionType::Expense, $category->type);

        $this->actingAs($user)->put(route('finance.categories.update', $category), [
            'name' => 'Groceries',
            'type' => 'expense',
        ])->assertRedirect(route('finance.categories.index'));

        $this->assertSame('Groceries', $category->fresh()->name);

        $this->actingAs($user)->delete(route('finance.categories.destroy', $category))
            ->assertRedirect(route('finance.categories.index'));

        $this->assertDatabaseCount('finance_categories', 0);
    }

    public function test_category_names_are_unique_per_user_and_type(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        FinanceCategory::create(['user_id' => $user->id, 'name' => 'Bonus', 'type' => TransactionType::Income]);

        // Same name + same type for same user is rejected.
        $this->actingAs($user)->post(route('finance.categories.store'), [
            'name' => 'Bonus',
            'type' => 'income',
        ])->assertSessionHasErrors(['name']);

        // Same name with a different type is allowed.
        $this->actingAs($user)->post(route('finance.categories.store'), [
            'name' => 'Bonus',
            'type' => 'expense',
        ])->assertSessionHasNoErrors();

        // Same name is allowed for a different user.
        $this->actingAs($other)->post(route('finance.categories.store'), [
            'name' => 'Bonus',
            'type' => 'income',
        ])->assertSessionHasNoErrors();
    }

    public function test_category_type_cannot_change_while_transactions_exist(): void
    {
        $user = User::factory()->create();
        $category = FinanceCategory::create(['user_id' => $user->id, 'name' => 'Food', 'type' => TransactionType::Expense]);

        Transaction::create([
            'user_id' => $user->id,
            'finance_category_id' => $category->id,
            'type' => TransactionType::Expense,
            'amount' => '10000.00',
            'occurred_on' => '2026-12-22',
        ]);

        $this->actingAs($user)->put(route('finance.categories.update', $category), [
            'name' => 'Food',
            'type' => 'income',
        ])->assertSessionHasErrors(['type']);

        $this->assertSame(TransactionType::Expense, $category->fresh()->type);
    }

    public function test_deleting_a_category_keeps_transactions_uncategorized(): void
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

        $this->actingAs($user)->delete(route('finance.categories.destroy', $category));

        $this->assertNull($transaction->fresh()->finance_category_id);
    }

    public function test_user_cannot_modify_another_users_category(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $category = FinanceCategory::create(['user_id' => $owner->id, 'name' => 'Food', 'type' => TransactionType::Expense]);

        $this->actingAs($intruder)->get(route('finance.categories.edit', $category))->assertForbidden();
        $this->actingAs($intruder)->put(route('finance.categories.update', $category), ['name' => 'Hacked', 'type' => 'expense'])->assertForbidden();
        $this->actingAs($intruder)->delete(route('finance.categories.destroy', $category))->assertForbidden();

        $this->assertDatabaseHas('finance_categories', ['id' => $category->id, 'name' => 'Food']);
    }

    public function test_index_only_lists_own_categories(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        FinanceCategory::create(['user_id' => $user->id, 'name' => 'Mine', 'type' => TransactionType::Expense]);
        FinanceCategory::create(['user_id' => $other->id, 'name' => 'Theirs', 'type' => TransactionType::Expense]);

        $this->actingAs($user)->get(route('finance.categories.index'))
            ->assertOk()
            ->assertSee('Mine')
            ->assertDontSee('Theirs');
    }
}
