<?php

namespace App\Reminders;

use App\Enums\BillingCycle;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\Task;
use App\Models\User;
use App\Support\Decimal;
use App\Support\Idr;
use Illuminate\Support\Carbon;

/**
 * Derives actionable reminders from the user's existing finance, project, task,
 * and subscription records. Nothing here is persisted except read/push state.
 */
class ReminderService
{
    private const GROUP_ORDER = ['overdue' => 0, 'today' => 1, 'upcoming' => 2, 'budget' => 3];

    /**
     * All current reminders for a user, filtered by their notification preferences.
     *
     * @return list<Reminder>
     */
    public function forUser(User $user, ?Carbon $now = null): array
    {
        $now = ($now ?? Carbon::now())->copy()->timezone('Asia/Jakarta');

        if (! $user->notificationPreferences()['enabled']) {
            return [];
        }

        $today = $now->copy()->startOfDay();
        $leadDays = max(0, (int) config('reminders.upcoming_days', 3));
        $lookahead = $today->copy()->addDays($leadDays);

        $reminders = [];

        if ($user->wantsReminder('tasks')) {
            $reminders = [...$reminders, ...$this->taskReminders($user, $today, $lookahead)];
        }

        if ($user->wantsReminder('subscriptions')) {
            $reminders = [...$reminders, ...$this->subscriptionReminders($user, $today, $lookahead)];
        }

        if ($user->wantsReminder('projects')) {
            $reminders = [...$reminders, ...$this->projectReminders($user, $today, $lookahead)];
        }

        if ($user->wantsReminder('budgets')) {
            $reminders = [...$reminders, ...$this->budgetReminders($user, $today)];
        }

        usort($reminders, function (Reminder $a, Reminder $b): int {
            return [
                self::GROUP_ORDER[$a->group] ?? 9,
                -$a->priority,
                $a->dueDate ?? '',
                $a->key,
            ] <=> [
                self::GROUP_ORDER[$b->group] ?? 9,
                -$b->priority,
                $b->dueDate ?? '',
                $b->key,
            ];
        });

        return $reminders;
    }

    /**
     * @return list<Reminder>
     */
    private function taskReminders(User $user, Carbon $today, Carbon $lookahead): array
    {
        $tasks = $user->tasks()
            ->with('project:id,title')
            ->where('status', '!=', TaskStatus::Done->value)
            ->whereNotNull('due_on')
            ->whereDate('due_on', '<=', $lookahead->toDateString())
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();

        $reminders = [];

        foreach ($tasks as $task) {
            /** @var Task $task */
            $due = $task->due_on->copy()->timezone('Asia/Jakarta')->startOfDay();
            $projectSuffix = $task->project ? ' · '.$task->project->title : '';

            if ($due->lt($today)) {
                $daysLate = intdiv($today->getTimestamp() - $due->getTimestamp(), 86400);
                $when = $daysLate === 1 ? __('yesterday') : __(':days days ago', ['days' => $daysLate]);

                $reminders[] = new Reminder(
                    key: "task:{$task->id}:overdue",
                    type: 'task',
                    group: 'overdue',
                    title: $task->title,
                    message: __('Overdue, was due :when', ['when' => $when]).$projectSuffix,
                    url: route('projects.show', $task->project_id),
                    icon: 'list-todo',
                    tone: 'danger',
                    priority: 100,
                    dueDate: $due->toDateString(),
                );
            } elseif ($due->isSameDay($today)) {
                $reminders[] = new Reminder(
                    key: "task:{$task->id}:today",
                    type: 'task',
                    group: 'today',
                    title: $task->title,
                    message: __('Task due today').$projectSuffix,
                    url: route('projects.show', $task->project_id),
                    icon: 'list-todo',
                    tone: 'warning',
                    priority: 85,
                    dueDate: $due->toDateString(),
                );
            } else {
                $reminders[] = new Reminder(
                    key: "task:{$task->id}:upcoming",
                    type: 'task',
                    group: 'upcoming',
                    title: $task->title,
                    message: __('Task due :date', ['date' => $due->locale(app()->getLocale())->translatedFormat('D, j M')]).$projectSuffix,
                    url: route('projects.show', $task->project_id),
                    icon: 'list-todo',
                    tone: 'accent',
                    priority: 60,
                    dueDate: $due->toDateString(),
                );
            }
        }

        return $reminders;
    }

    /**
     * @return list<Reminder>
     */
    private function subscriptionReminders(User $user, Carbon $today, Carbon $lookahead): array
    {
        $subscriptions = $user->subscriptions()
            ->where('is_active', true)
            ->whereDate('next_payment_on', '<=', $lookahead->toDateString())
            ->orderBy('next_payment_on')
            ->orderBy('id')
            ->get();

        $reminders = [];

        foreach ($subscriptions as $subscription) {
            /** @var Subscription $subscription */
            $due = $subscription->next_payment_on->copy()->timezone('Asia/Jakarta')->startOfDay();
            $price = Idr::format((string) $subscription->price);
            $cycle = $subscription->billing_cycle === BillingCycle::Yearly ? __('per year') : __('per month');
            $url = route('subscriptions.index');

            if ($due->lt($today)) {
                $reminders[] = new Reminder(
                    key: "subscription:{$subscription->id}:overdue",
                    type: 'subscription',
                    group: 'overdue',
                    title: __(':name renewal date passed', ['name' => $subscription->name]),
                    message: __('Next payment was due :date, :price :cycle', ['date' => $due->locale(app()->getLocale())->translatedFormat('D, j M'), 'price' => $price, 'cycle' => $cycle]),
                    url: $url,
                    icon: 'repeat',
                    tone: 'danger',
                    priority: 90,
                    dueDate: $due->toDateString(),
                );
            } elseif ($due->isSameDay($today)) {
                $reminders[] = new Reminder(
                    key: "subscription:{$subscription->id}:today",
                    type: 'subscription',
                    group: 'today',
                    title: __(':name renews today', ['name' => $subscription->name]),
                    message: __('Subscription payment, :price :cycle', ['price' => $price, 'cycle' => $cycle]),
                    url: $url,
                    icon: 'repeat',
                    tone: 'warning',
                    priority: 85,
                    dueDate: $due->toDateString(),
                );
            } else {
                $reminders[] = new Reminder(
                    key: "subscription:{$subscription->id}:upcoming",
                    type: 'subscription',
                    group: 'upcoming',
                    title: __(':name renews soon', ['name' => $subscription->name]),
                    message: __('Renews :date, :price :cycle', ['date' => $due->locale(app()->getLocale())->translatedFormat('D, j M'), 'price' => $price, 'cycle' => $cycle]),
                    url: $url,
                    icon: 'repeat',
                    tone: 'accent',
                    priority: 55,
                    dueDate: $due->toDateString(),
                );
            }
        }

        return $reminders;
    }

    /**
     * @return list<Reminder>
     */
    private function projectReminders(User $user, Carbon $today, Carbon $lookahead): array
    {
        $projects = $user->projects()
            ->where('status', ProjectStatus::Active->value)
            ->whereNotNull('deadline')
            ->whereDate('deadline', '<=', $lookahead->toDateString())
            ->withCount('tasks')
            ->withCount(['tasks as done_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Done->value)])
            ->orderBy('deadline')
            ->orderBy('id')
            ->get();

        $reminders = [];

        foreach ($projects as $project) {
            /** @var Project $project */
            $due = $project->deadline->copy()->timezone('Asia/Jakarta')->startOfDay();
            $progress = $project->progressPercent();
            $url = route('projects.show', $project);

            if ($due->lt($today)) {
                $reminders[] = new Reminder(
                    key: "project:{$project->id}:overdue",
                    type: 'project',
                    group: 'overdue',
                    title: __('Project deadline passed'),
                    message: __(':name was due :date, :progress% complete', ['name' => $project->title, 'date' => $due->locale(app()->getLocale())->translatedFormat('D, j M'), 'progress' => $progress]),
                    url: $url,
                    icon: 'folder-kanban',
                    tone: 'danger',
                    priority: 85,
                    dueDate: $due->toDateString(),
                );
            } elseif ($due->isSameDay($today)) {
                $reminders[] = new Reminder(
                    key: "project:{$project->id}:today",
                    type: 'project',
                    group: 'today',
                    title: __('Project deadline is today'),
                    message: __(':name, :progress% complete', ['name' => $project->title, 'progress' => $progress]),
                    url: $url,
                    icon: 'folder-kanban',
                    tone: 'warning',
                    priority: 80,
                    dueDate: $due->toDateString(),
                );
            } else {
                $reminders[] = new Reminder(
                    key: "project:{$project->id}:upcoming",
                    type: 'project',
                    group: 'upcoming',
                    title: __('Project deadline :date', ['date' => $due->locale(app()->getLocale())->translatedFormat('D, j M')]),
                    message: __(':name, :progress% complete', ['name' => $project->title, 'progress' => $progress]),
                    url: $url,
                    icon: 'folder-kanban',
                    tone: 'accent',
                    priority: 50,
                    dueDate: $due->toDateString(),
                );
            }
        }

        return $reminders;
    }

    /**
     * @return list<Reminder>
     */
    private function budgetReminders(User $user, Carbon $today): array
    {
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();
        $monthKey = $monthStart->format('Y-m');

        $budgets = $user->budgets()
            ->with('category:id,name')
            ->whereDate('period_start', $monthStart->toDateString())
            ->orderBy('id')
            ->get();

        if ($budgets->isEmpty()) {
            return [];
        }

        $expenses = $user->transactions()
            ->where('type', TransactionType::Expense->value)
            ->whereDate('occurred_on', '>=', $monthStart->toDateString())
            ->whereDate('occurred_on', '<=', $monthEnd->toDateString());

        $spentByCategory = (clone $expenses)
            ->whereNotNull('finance_category_id')
            ->selectRaw('finance_category_id, SUM(amount) as total')
            ->groupBy('finance_category_id')
            ->pluck('total', 'finance_category_id');

        $totalSpent = (string) $expenses->sum('amount');
        $warningPercent = max(1, min(100, (int) config('reminders.budget_warning_percent', 80)));
        $reminders = [];

        foreach ($budgets as $budget) {
            /** @var Budget $budget */
            $limitMinor = Decimal::toMinor((string) $budget->amount);

            if ($limitMinor <= 0) {
                continue;
            }

            $spentRaw = $budget->finance_category_id !== null
                ? (string) ($spentByCategory[$budget->finance_category_id] ?? '0')
                : $totalSpent;
            $spentMinor = Decimal::toMinor($spentRaw);

            if ($spentMinor * 100 < $limitMinor * $warningPercent) {
                continue;
            }

            $percent = Decimal::percent($spentMinor, $limitMinor);
            $spent = Idr::format(Decimal::formatMinor($spentMinor));
            $limit = Idr::format((string) $budget->amount);
            $name = $budget->category?->name ?? __('Overall');
            $url = route('finance.budgets.index', ['period' => $monthKey]);
            $exceeded = $spentMinor >= $limitMinor;

            $reminders[] = new Reminder(
                key: 'budget:'.$budget->id.':'.$monthKey.($exceeded ? ':exceeded' : ':warning'),
                type: 'budget',
                group: 'budget',
                title: __($exceeded ? 'Budget exceeded: :name' : 'Budget watch: :name', ['name' => $name]),
                message: __('Spent :spent of :limit (:percent%) in :month', ['spent' => $spent, 'limit' => $limit, 'percent' => $percent, 'month' => $monthStart->locale(app()->getLocale())->translatedFormat('F Y')]),
                url: $url,
                icon: 'piggy-bank',
                tone: $exceeded ? 'danger' : 'warning',
                priority: $exceeded ? 75 : 45,
                dueDate: $monthEnd->toDateString(),
            );
        }

        return $reminders;
    }
}
