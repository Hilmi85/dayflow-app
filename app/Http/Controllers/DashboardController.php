<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Enums\TransactionType;
use App\Support\Decimal;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the authenticated user's dashboard summary, derived from module data.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->copy()->startOfDay();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();
        $lookahead = $today->copy()->addDays(7);
        $calendarStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $firstTransactionDate = $user->transactions()->min('occurred_on');
        $firstFinanceYear = $firstTransactionDate
            ? min(Carbon::parse((string) $firstTransactionDate, 'Asia/Jakarta')->year, $now->year)
            : $now->year;
        $financeYears = range($now->year, $firstFinanceYear, -1);
        $requestedMonth = filter_var($request->query('month'), FILTER_VALIDATE_INT);
        $requestedYear = filter_var($request->query('year'), FILTER_VALIDATE_INT);
        $financeMonth = is_int($requestedMonth) && $requestedMonth >= 1 && $requestedMonth <= 12
            ? $requestedMonth
            : $now->month;
        $financeYear = is_int($requestedYear) && in_array($requestedYear, $financeYears, true)
            ? $requestedYear
            : $now->year;
        $financeMonthStart = Carbon::createFromDate($financeYear, $financeMonth, 1, 'Asia/Jakarta')->startOfMonth();
        $financeMonthEnd = $financeMonthStart->copy()->endOfMonth();
        $financeMonthLabel = $financeMonthStart->format('F Y');
        $financeMonths = [];

        for ($month = 1; $month <= 12; $month++) {
            $financeMonths[$month] = Carbon::createFromDate(2000, $month, 1, 'Asia/Jakarta')->format('F');
        }

        $monthlyTransactions = $user->transactions()
            ->whereDate('occurred_on', '>=', $financeMonthStart->toDateString())
            ->whereDate('occurred_on', '<=', $financeMonthEnd->toDateString())
            ->select([])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) as income,
                COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) as expense',
                [TransactionType::Income->value, TransactionType::Expense->value]
            )
            ->first();

        $incomeThisMonth = Decimal::formatMinor(Decimal::toMinor((string) $monthlyTransactions->income));
        $expenseThisMonth = Decimal::formatMinor(Decimal::toMinor((string) $monthlyTransactions->expense));

        $taskSummary = $user->tasks()
            ->select([])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as todo_count,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as in_progress_count,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as completed_count,
                COALESCE(SUM(CASE WHEN status != ? AND due_on < ? THEN 1 ELSE 0 END), 0) as overdue_count,
                COALESCE(SUM(CASE WHEN status != ? AND due_on = ? THEN 1 ELSE 0 END), 0) as due_today_count,
                COALESCE(SUM(CASE WHEN status != ? AND due_on > ? AND due_on <= ? THEN 1 ELSE 0 END), 0) as upcoming_count',
                [
                    TaskStatus::Todo->value,
                    TaskStatus::InProgress->value,
                    TaskStatus::Done->value,
                    TaskStatus::Done->value,
                    $today->toDateString(),
                    TaskStatus::Done->value,
                    $today->toDateString(),
                    TaskStatus::Done->value,
                    $today->toDateString(),
                    $lookahead->toDateString(),
                ]
            )
            ->first();

        $todoTasks = (int) $taskSummary->todo_count;
        $inProgressTasks = (int) $taskSummary->in_progress_count;
        $completedTasks = (int) $taskSummary->completed_count;
        $openTasks = $todoTasks + $inProgressTasks;
        $overdueTasks = (int) $taskSummary->overdue_count;

        $tasksDueToday = $user->tasks()
            ->with('project:id,title')
            ->where('status', '!=', TaskStatus::Done->value)
            ->whereDate('due_on', $today->toDateString())
            ->orderBy('id')
            ->limit(5)
            ->get();
        $tasksDueTodayCount = (int) $taskSummary->due_today_count;

        $upcomingTasks = $user->tasks()
            ->with('project:id,title')
            ->where('status', '!=', TaskStatus::Done->value)
            ->whereDate('due_on', '>', $today->toDateString())
            ->whereDate('due_on', '<=', $lookahead->toDateString())
            ->orderBy('due_on')
            ->limit(5)
            ->get();
        $upcomingTasksCount = (int) $taskSummary->upcoming_count;

        $activeProjects = $user->projects()
            ->where('status', ProjectStatus::Active->value)
            ->count();

        $activeProjectList = $user->projects()
            ->where('status', ProjectStatus::Active->value)
            ->select(['id', 'title', 'deadline', 'updated_at'])
            ->withCount('tasks')
            ->withCount(['tasks as done_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Done->value)])
            ->orderByDesc('updated_at')
            ->limit(4)
            ->get();

        $activeSubscriptions = $user->subscriptions()
            ->where('is_active', true)
            ->count();

        $dueSoonSubscriptions = $user->subscriptions()
            ->where('is_active', true)
            ->whereDate('next_payment_on', '>=', $today->toDateString())
            ->whereDate('next_payment_on', '<=', $lookahead->toDateString())
            ->orderBy('next_payment_on')
            ->get();

        $calendarTaskCounts = $user->tasks()
            ->where('status', '!=', TaskStatus::Done->value)
            ->whereBetween('due_on', [$calendarStart->toDateString(), $calendarEnd->toDateString()])
            ->selectRaw('due_on, COUNT(*) as total')
            ->groupBy('due_on')
            ->pluck('total', 'due_on');

        $calendarSubscriptionCounts = $user->subscriptions()
            ->where('is_active', true)
            ->whereBetween('next_payment_on', [$calendarStart->toDateString(), $calendarEnd->toDateString()])
            ->selectRaw('next_payment_on, COUNT(*) as total')
            ->groupBy('next_payment_on')
            ->pluck('total', 'next_payment_on');

        $calendarDays = [];

        for ($day = $calendarStart->copy(); $day->lte($calendarEnd); $day->addDay()) {
            $dateKey = $day->toDateString();

            $calendarDays[] = [
                'date' => $day->copy(),
                'isCurrentMonth' => $day->month === $today->month && $day->year === $today->year,
                'isToday' => $day->isSameDay($today),
                'taskCount' => (int) ($calendarTaskCounts[$dateKey] ?? 0),
                'subscriptionCount' => (int) ($calendarSubscriptionCounts[$dateKey] ?? 0),
            ];
        }

        $cashflowStart = $financeMonthStart->copy()->subMonths(5)->startOfMonth();
        $cashflowBuckets = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = $financeMonthStart->copy()->subMonths($i);
            $cashflowBuckets[$month->format('Y-m')] = [
                'label' => $month->format('M Y'),
                'income' => 0,
                'expense' => 0,
            ];
        }

        $cashflowTransactions = $user->transactions()
            ->whereDate('occurred_on', '>=', $cashflowStart->toDateString())
            ->whereDate('occurred_on', '<=', $financeMonthEnd->toDateString())
            ->get(['type', 'amount', 'occurred_on']);

        foreach ($cashflowTransactions as $transaction) {
            $key = $transaction->occurred_on->format('Y-m');

            if (! isset($cashflowBuckets[$key])) {
                continue;
            }

            $minor = Decimal::toMinor((string) $transaction->amount);
            $type = $transaction->type === TransactionType::Income ? 'income' : 'expense';
            $cashflowBuckets[$key][$type] += $minor;
        }

        $cashflowSeries = array_values(array_map(fn (array $bucket) => [
            'label' => $bucket['label'],
            'income' => Decimal::formatMinor($bucket['income']),
            'expense' => Decimal::formatMinor($bucket['expense']),
        ], $cashflowBuckets));

        return view('dashboard', [
            'today' => $today,
            'cashflowSeries' => $cashflowSeries,
            'financeMonth' => $financeMonth,
            'financeMonthLabel' => $financeMonthLabel,
            'financeMonths' => $financeMonths,
            'financeYear' => $financeYear,
            'financeYears' => $financeYears,
            'calendarDays' => $calendarDays,
            'calendarMonth' => $monthStart,
            'dueSoonSubscriptions' => $dueSoonSubscriptions,
            'greeting' => $this->greeting($now),
            'now' => $now,
            'incomeThisMonth' => $incomeThisMonth,
            'expenseThisMonth' => $expenseThisMonth,
            'balanceThisMonth' => Decimal::formatMinor(
                Decimal::toMinor($incomeThisMonth) - Decimal::toMinor($expenseThisMonth)
            ),
            'openTasks' => $openTasks,
            'todoTasks' => $todoTasks,
            'inProgressTasks' => $inProgressTasks,
            'completedTasks' => $completedTasks,
            'overdueTasks' => $overdueTasks,
            'tasksDueToday' => $tasksDueToday,
            'tasksDueTodayCount' => $tasksDueTodayCount,
            'upcomingTasks' => $upcomingTasks,
            'upcomingTasksCount' => $upcomingTasksCount,
            'activeProjects' => $activeProjects,
            'activeProjectList' => $activeProjectList,
            'activeSubscriptions' => $activeSubscriptions,
            'recentNotes' => $user->notes()->latest('updated_at')->limit(4)->get(),
        ]);
    }

    private function greeting(Carbon $now): string
    {
        return match (true) {
            $now->hour < 12 => 'Good morning',
            $now->hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };
    }
}
