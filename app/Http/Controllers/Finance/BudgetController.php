<?php

namespace App\Http\Controllers\Finance;

use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\StoreBudgetRequest;
use App\Http\Requests\Finance\UpdateBudgetRequest;
use App\Models\Budget;
use App\Models\FinanceCategory;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Budget::class);

        $user = $request->user();

        $validated = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
        ]);

        $period = $validated['period'] ?? now()->format('Y-m');
        // The "!" reset prevents PHP filling the day from today's date, which
        // would overflow short months (e.g. on the 31st when viewing February).
        $start = Carbon::createFromFormat('!Y-m', $period)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $budgets = $user->budgets()
            ->with('category')
            ->whereDate('period_start', $start->toDateString())
            ->orderBy('id')
            ->get();

        $expenses = $user->transactions()
            ->where('type', TransactionType::Expense->value)
            ->whereDate('occurred_on', '>=', $start->toDateString())
            ->whereDate('occurred_on', '<=', $end->toDateString());

        $spentByCategory = (clone $expenses)
            ->whereNotNull('finance_category_id')
            ->selectRaw('finance_category_id, SUM(amount) as total')
            ->groupBy('finance_category_id')
            ->pluck('total', 'finance_category_id')
            ->map(fn ($total) => Decimal::formatMinor(Decimal::toMinor((string) $total)));

        return view('finance.budgets.index', [
            'budgets' => $budgets,
            'period' => $period,
            'periodStart' => $start,
            'spentByCategory' => $spentByCategory,
            'totalSpent' => Decimal::formatMinor(Decimal::toMinor((string) (clone $expenses)->sum('amount'))),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Budget::class);

        return view('finance.budgets.create', [
            'budget' => new Budget([
                'period_start' => now()->startOfMonth()->toDateString(),
            ]),
            'categories' => $this->expenseCategories($request),
        ]);
    }

    public function store(StoreBudgetRequest $request): RedirectResponse
    {
        $this->authorize('create', Budget::class);

        $budget = $request->user()->budgets()->create($request->validated());

        return redirect()->route('finance.budgets.index', ['period' => $budget->period_start->format('Y-m')])
            ->with('status', __('Budget saved.'));
    }

    public function edit(Request $request, Budget $budget): View
    {
        $this->authorize('update', $budget);

        return view('finance.budgets.edit', [
            'budget' => $budget,
            'categories' => $this->expenseCategories($request),
        ]);
    }

    public function update(UpdateBudgetRequest $request, Budget $budget): RedirectResponse
    {
        $this->authorize('update', $budget);

        $budget->update($request->validated());

        return redirect()->route('finance.budgets.index', ['period' => $budget->period_start->format('Y-m')])
            ->with('status', __('Budget updated.'));
    }

    public function destroy(Budget $budget): RedirectResponse
    {
        $this->authorize('delete', $budget);

        $period = $budget->period_start->format('Y-m');
        $budget->delete();

        return redirect()->route('finance.budgets.index', ['period' => $period])->with('status', __('Budget deleted.'));
    }

    /**
     * @return Collection<int, FinanceCategory>
     */
    private function expenseCategories(Request $request)
    {
        return $request->user()->financeCategories()
            ->where('type', TransactionType::Expense->value)
            ->orderBy('name')
            ->get();
    }
}
