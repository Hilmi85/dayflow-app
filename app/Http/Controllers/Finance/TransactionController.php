<?php

namespace App\Http\Controllers\Finance;

use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\StoreTransactionRequest;
use App\Http\Requests\Finance\UpdateTransactionRequest;
use App\Models\Transaction;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Transaction::class);

        $user = $request->user();

        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(TransactionType::class)],
            'category_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = $user->transactions()
            ->with('category')
            ->when($filters['type'] ?? null, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($filters['category_id'] ?? null, fn (Builder $q, $categoryId) => $q->where('finance_category_id', $categoryId))
            ->when($filters['from'] ?? null, fn (Builder $q, string $from) => $q->whereDate('occurred_on', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $q, string $to) => $q->whereDate('occurred_on', '<=', $to))
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where('description', 'like', '%'.$term.'%'));

        $incomeTotal = Decimal::formatMinor(Decimal::toMinor((string) (clone $query)->where('type', TransactionType::Income->value)->sum('amount')));
        $expenseTotal = Decimal::formatMinor(Decimal::toMinor((string) (clone $query)->where('type', TransactionType::Expense->value)->sum('amount')));

        return view('finance.transactions.index', [
            'transactions' => $query->orderByDesc('occurred_on')->orderByDesc('id')->paginate(15)->withQueryString(),
            'categories' => $user->financeCategories()->orderBy('name')->get(),
            'filters' => $filters,
            'incomeTotal' => $incomeTotal,
            'expenseTotal' => $expenseTotal,
            'netTotal' => Decimal::formatMinor(
                Decimal::toMinor($incomeTotal) - Decimal::toMinor($expenseTotal)
            ),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Transaction::class);

        return view('finance.transactions.create', [
            'transaction' => new Transaction([
                'type' => TransactionType::Expense,
                'occurred_on' => now()->toDateString(),
            ]),
            'categories' => $request->user()->financeCategories()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        $this->authorize('create', Transaction::class);

        $request->user()->transactions()->create($request->validated());

        return redirect()->route('finance.transactions.index')->with('status', __('Transaction saved.'));
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        $this->authorize('update', $transaction);

        return view('finance.transactions.edit', [
            'transaction' => $transaction,
            'categories' => $request->user()->financeCategories()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('update', $transaction);

        $transaction->update($request->validated());

        return redirect()->route('finance.transactions.index')->with('status', __('Transaction updated.'));
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $this->authorize('delete', $transaction);

        $transaction->delete();

        return redirect()->route('finance.transactions.index')->with('status', __('Transaction deleted.'));
    }
}
