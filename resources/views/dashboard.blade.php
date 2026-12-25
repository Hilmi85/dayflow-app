@use('App\Support\Idr')

@php
    $cashflowLabels = array_column($cashflowSeries, 'label');
    $cashflowIncome = array_column($cashflowSeries, 'income');
    $cashflowExpense = array_column($cashflowSeries, 'expense');

    $statusCards = [
        ['label' => __('Active projects'), 'value' => $activeProjects, 'detail' => __('Projects in motion'), 'icon' => 'folder-kanban', 'tone' => 'accent'],
        ['label' => __('To do'), 'value' => $todoTasks, 'detail' => __('Waiting to get started'), 'icon' => 'list-todo', 'tone' => 'neutral'],
        ['label' => __('In progress'), 'value' => $inProgressTasks, 'detail' => __('Currently underway'), 'icon' => 'clock', 'tone' => 'warning'],
        ['label' => __('Overdue'), 'value' => $overdueTasks, 'detail' => __('Need your attention'), 'icon' => 'triangle-alert', 'tone' => 'danger'],
        ['label' => __('Completed'), 'value' => $completedTasks, 'detail' => __('Marked as done'), 'icon' => 'circle-check', 'tone' => 'success'],
    ];

    $statusTones = [
        'accent' => 'bg-accent-soft text-accent-soft-ink',
        'neutral' => 'bg-info-soft text-info-soft-ink',
        'warning' => 'bg-warning-soft text-warning-soft-ink',
        'danger' => 'bg-danger-soft text-danger-soft-ink',
        'success' => 'bg-success-soft text-success-soft-ink',
    ];
@endphp

<x-app-layout>
    <x-slot name="title">{{ __('Dashboard') }} | {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <!-- Greeting, finance summary, and grouped quick actions -->
        <section class="card dashboard-hero df-rise p-4 sm:p-5" aria-label="{{ __('Finance summary and quick actions') }}">
            <div class="grid gap-5 md:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)] md:items-center">
                <div class="min-w-0">
                    <h2 class="text-lg font-semibold tracking-tight text-ink sm:text-xl">{{ __($greeting) }}, {{ auth()->user()->name }}</h2>
                    <p class="mt-0.5 text-xs text-ink-muted sm:text-sm">{{ __('Here is a clear view of your projects, tasks, and personal plans.') }}</p>

                    <div class="mt-4 border-t border-line-subtle pt-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-icon name="wallet" class="h-3.5 w-3.5 text-accent" />
                            <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-ink-muted">{{ __('Finance snapshot') }}</p>
                            <span class="rounded-full bg-surface-muted px-2 py-0.5 text-[10px] font-medium text-ink-muted">{{ $financeMonthLabel }}</span>
                        </div>
                        <div class="mt-2 grid max-w-2xl grid-cols-3 gap-2 sm:gap-3">
                            <div class="finance-stat-card finance-stat-card--balance min-w-0 rounded-lg px-2.5 py-2 sm:px-3">
                                <span class="finance-stat-icon" aria-hidden="true">
                                    <x-icon name="wallet" class="h-2.5 w-2.5 sm:h-3 sm:w-3" />
                                </span>
                                <p class="relative truncate pe-5 text-[11px] font-medium text-ink-muted sm:pe-6">{{ __('Balance') }}</p>
                                <p class="relative whitespace-nowrap text-[11px] font-bold tracking-tight sm:text-sm {{ $balanceThisMonth < 0 ? 'text-danger-soft-ink' : 'text-accent-soft-ink' }}">{{ Idr::format($balanceThisMonth) }}</p>
                            </div>
                            <div class="finance-stat-card finance-stat-card--income min-w-0 rounded-lg px-2.5 py-2 sm:px-3">
                                <span class="finance-stat-icon" aria-hidden="true">
                                    <x-icon name="arrow-up-right" class="h-2.5 w-2.5 sm:h-3 sm:w-3" />
                                </span>
                                <p class="relative truncate pe-5 text-[11px] font-medium text-ink-muted sm:pe-6">{{ __('Income') }}</p>
                                <p class="relative whitespace-nowrap text-[11px] font-bold tracking-tight text-success-soft-ink sm:text-sm">{{ Idr::format($incomeThisMonth) }}</p>
                            </div>
                            <div class="finance-stat-card finance-stat-card--expense min-w-0 rounded-lg px-2.5 py-2 sm:px-3">
                                <span class="finance-stat-icon" aria-hidden="true">
                                    <x-icon name="arrow-down-left" class="h-2.5 w-2.5 sm:h-3 sm:w-3" />
                                </span>
                                <p class="relative truncate pe-5 text-[11px] font-medium text-ink-muted sm:pe-6">{{ __('Expense') }}</p>
                                <p class="relative whitespace-nowrap text-[11px] font-bold tracking-tight text-danger-soft-ink sm:text-sm">{{ Idr::format($expenseThisMonth) }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="md:w-full md:max-w-sm md:justify-self-end md:border-l md:border-line-subtle md:pl-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-ink-muted">{{ __('Quick access') }}</p>
                            <p class="mt-0.5 text-[11px] text-ink-muted">{{ __('Create something in Dayflow') }}</p>
                        </div>

                        <div
                            class="relative shrink-0"
                            x-data="{ open: false }"
                            @click.outside="open = false"
                            @keydown.escape.window="if (open) { open = false; $nextTick(() => $refs.trigger.focus()) }"
                        >
                            <button
                                x-ref="trigger"
                                type="button"
                                data-tour="quick-create"
                                @click="open = !open"
                                :aria-expanded="open.toString()"
                                aria-controls="dashboard-quick-actions-menu"
                                class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-line bg-surface-muted px-3 text-xs font-semibold text-ink transition hover:border-line-strong hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
                            >
                                <x-icon name="plus" class="h-3.5 w-3.5 text-accent" />
                                {{ __('Create') }}
                                <x-icon name="chevron-down" class="h-3 w-3 text-ink-muted transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
                            </button>

                            <div
                                id="dashboard-quick-actions-menu"
                                x-cloak
                                x-show="open"
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 translate-y-1 scale-[0.98]"
                                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                                class="absolute right-0 top-full z-30 mt-2 w-[min(20rem,calc(100vw-2rem))] rounded-xl border border-line bg-surface p-2 shadow-xl"
                            >
                                <p class="px-2.5 pb-1.5 pt-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-ink-muted">{{ __('Quick actions') }}</p>
                                <nav aria-label="{{ __('Dashboard quick actions') }}" class="space-y-0.5">
                                    <a href="{{ route('projects.create') }}" @click="open = false" class="group flex min-h-12 items-center gap-3 rounded-lg px-2.5 py-2 transition hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-accent-soft text-accent-soft-ink">
                                            <x-icon name="folder-plus" class="h-4 w-4" />
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-xs font-semibold text-ink">{{ __('New project') }}</span>
                                            <span class="mt-0.5 block text-[10px] text-ink-muted">{{ __('Plan work and track progress') }}</span>
                                        </span>
                                        <x-icon name="arrow-right" class="h-3.5 w-3.5 text-ink-muted opacity-0 transition group-hover:translate-x-0.5 group-hover:opacity-100" />
                                    </a>
                                    <a href="{{ route('finance.transactions.create') }}" @click="open = false" class="group flex min-h-12 items-center gap-3 rounded-lg px-2.5 py-2 transition hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-success-soft text-success-soft-ink">
                                            <x-icon name="wallet" class="h-4 w-4" />
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-xs font-semibold text-ink">{{ __('Add transaction') }}</span>
                                            <span class="mt-0.5 block text-[10px] text-ink-muted">{{ __('Record income or an expense') }}</span>
                                        </span>
                                        <x-icon name="arrow-right" class="h-3.5 w-3.5 text-ink-muted opacity-0 transition group-hover:translate-x-0.5 group-hover:opacity-100" />
                                    </a>
                                    <a href="{{ route('knowledge.notes.create') }}" @click="open = false" class="group flex min-h-12 items-center gap-3 rounded-lg px-2.5 py-2 transition hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-warning-soft text-warning-soft-ink">
                                            <x-icon name="notebook-pen" class="h-4 w-4" />
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-xs font-semibold text-ink">{{ __('New note') }}</span>
                                            <span class="mt-0.5 block text-[10px] text-ink-muted">{{ __('Save an idea or useful detail') }}</span>
                                        </span>
                                        <x-icon name="arrow-right" class="h-3.5 w-3.5 text-ink-muted opacity-0 transition group-hover:translate-x-0.5 group-hover:opacity-100" />
                                    </a>
                                    <a href="{{ route('subscriptions.create') }}" @click="open = false" class="group flex min-h-12 items-center gap-3 rounded-lg px-2.5 py-2 transition hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-surface-subtle text-ink-muted">
                                            <x-icon name="repeat" class="h-4 w-4" />
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-xs font-semibold text-ink">{{ __('Add subscription') }}</span>
                                            <span class="mt-0.5 block text-[10px] text-ink-muted">{{ __('Keep upcoming payments in view') }}</span>
                                        </span>
                                        <x-icon name="arrow-right" class="h-3.5 w-3.5 text-ink-muted opacity-0 transition group-hover:translate-x-0.5 group-hover:opacity-100" />
                                    </a>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Status overview -->
        <section aria-labelledby="status-overview-heading">
            <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 id="status-overview-heading" class="text-sm font-semibold text-ink">{{ __('Status overview') }}</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">{{ __('A quick snapshot of your current workload.') }}</p>
                </div>
                <a href="{{ route('projects.index') }}" class="inline-flex min-h-8 items-center gap-1 rounded-md px-2 text-xs font-semibold text-accent-soft-ink transition hover:bg-accent-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    {{ __('View projects and tasks') }}
                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            </div>

            <div class="df-stagger grid grid-cols-6 gap-2 sm:grid-cols-2 sm:gap-3 lg:grid-cols-5">
                @foreach ($statusCards as $card)
                    <article class="card status-card status-card--{{ $card['tone'] }} {{ $loop->index < 2 ? 'col-span-3 aspect-[2/1] min-h-20 p-2' : 'col-span-2 aspect-square p-2.5' }} flex min-w-0 flex-col justify-between sm:col-span-1 sm:aspect-auto sm:min-h-0 sm:justify-start sm:p-5">
                        <div class="flex min-w-0 items-center justify-between gap-1 sm:gap-3">
                            <p class="min-w-0 text-[10px] font-semibold leading-tight text-ink-muted sm:text-xs">{{ __($card['label']) }}</p>
                            <span class="status-card-icon flex h-6 w-6 shrink-0 items-center justify-center rounded-lg {{ $statusTones[$card['tone']] }} sm:h-8 sm:w-8" aria-hidden="true">
                                <x-icon :name="$card['icon']" class="h-3.5 w-3.5 sm:h-4 sm:w-4" />
                            </span>
                        </div>
                        <p class="status-card-value {{ $loop->index < 2 ? 'mt-0 leading-none' : 'mt-1' }} text-xl font-semibold tracking-tight sm:mt-2 sm:leading-normal sm:text-2xl">{{ number_format($card['value']) }}</p>
                        <p class="mt-0.5 line-clamp-2 text-[10px] leading-tight text-ink-muted sm:mt-1 sm:line-clamp-none sm:text-xs">{{ __($card['detail']) }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <!-- Dashboard cards ordered for mobile and aligned into three desktop columns -->
        <section class="mobile-deferred-section grid gap-4 lg:grid-cols-3" aria-label="{{ __('Dashboard') }}">
            <article class="card flex min-w-0 flex-col p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-ink">
                            <x-icon name="calendar-clock" class="h-4 w-4 text-accent" />
                            {{ __('Today, my tasks') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-ink-muted">
                            {{ $tasksDueTodayCount }} {{ __('Due today') }}
                            @if ($tasksDueTodayCount > $tasksDueToday->count())
                                <span>&middot; {{ __('Showing the first :count', ['count' => $tasksDueToday->count()]) }}</span>
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('projects.index') }}" class="rounded-md px-2 py-1 text-xs font-semibold text-ink-muted transition hover:bg-surface-subtle hover:text-ink">{{ __('All tasks') }}</a>
                </div>

                @if ($tasksDueToday->isEmpty())
                    <div class="mt-4 flex flex-1 flex-col justify-center rounded-xl border border-dashed border-line-strong bg-surface-muted/50 p-4">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-success-soft text-success-soft-ink" aria-hidden="true">
                            <x-icon name="circle-check" class="h-4 w-4" />
                        </span>
                        <p class="mt-3 text-sm font-semibold text-ink">{{ __('Nothing due today') }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-ink-muted">{{ __('Your day is clear. Add a task from any project when you are ready.') }}</p>
                    </div>
                @else
                    <ul class="mt-3 divide-y divide-line-subtle">
                        @foreach ($tasksDueToday as $task)
                            <li class="flex items-start gap-3 py-3 first:pt-1 last:pb-0">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $task->status->value === 'in_progress' ? 'bg-warning-soft-ink' : 'bg-accent' }}" aria-hidden="true"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $task->title }}</p>
                                    <p class="mt-0.5 truncate text-xs text-ink-muted">
                                        {{ $task->project?->title ?? __('Personal task') }}
                                        <span aria-hidden="true">&middot;</span>
                                        {{ __(':priority priority', ['priority' => $task->priority->label()]) }}
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-full bg-surface-subtle px-2 py-1 text-[10px] font-semibold text-ink-muted">{{ $task->status->label() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </article>

            <article class="card flex min-w-0 flex-col p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-ink">
                            <x-icon name="list-todo" class="h-4 w-4 text-accent" />
                            {{ __('Coming up') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-ink-muted">
                            {{ __('Open tasks due in the next 7 days') }}
                            @if ($upcomingTasksCount > $upcomingTasks->count())
                                <span>&middot; {{ __('Showing the first :count', ['count' => $upcomingTasks->count()]) }}</span>
                            @endif
                        </p>
                    </div>
                    <span class="rounded-full bg-accent-soft px-2.5 py-1 text-xs font-semibold text-accent-soft-ink">{{ $upcomingTasksCount }}</span>
                </div>

                @if ($upcomingTasks->isEmpty())
                    <div class="mt-4 flex flex-1 flex-col justify-center rounded-xl border border-dashed border-line-strong bg-surface-muted/50 p-4">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-surface-subtle text-ink-muted" aria-hidden="true">
                            <x-icon name="inbox" class="h-4 w-4" />
                        </span>
                        <p class="mt-3 text-sm font-semibold text-ink">{{ __('No upcoming deadlines') }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-ink-muted">{{ __('Tasks due this week will show here.') }}</p>
                    </div>
                @else
                    <ul class="mt-3 divide-y divide-line-subtle">
                        @foreach ($upcomingTasks as $task)
                            <li class="flex items-start justify-between gap-3 py-3 first:pt-1 last:pb-0">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $task->title }}</p>
                                    <p class="mt-0.5 truncate text-xs text-ink-muted">{{ $task->project?->title ?? __('Personal task') }} &middot; {{ $task->status->label() }}</p>
                                </div>
                                <time datetime="{{ $task->due_on->toDateString() }}" class="shrink-0 rounded-md bg-surface-subtle px-2 py-1 text-xs font-semibold text-ink-muted">
                                    {{ $task->due_on->locale(app()->getLocale())->translatedFormat('D, j M') }}
                                </time>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </article>

            <article class="card min-w-0 p-4 sm:p-5" aria-labelledby="calendar-heading">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="calendar-heading" class="flex items-center gap-2 text-sm font-semibold text-ink">
                            <x-icon name="calendar" class="h-4 w-4 text-accent" />
                            {{ __('Calendar') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-ink-muted">{{ __('Tasks and payments this month') }}</p>
                    </div>
                    <span class="rounded-md bg-surface-subtle px-2 py-1 text-xs font-semibold text-ink-muted">{{ $calendarMonth->locale(app()->getLocale())->translatedFormat('F Y') }}</span>
                </div>

                <div class="mt-4 grid grid-cols-7 gap-1 text-center">
                    @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                        <span class="pb-1 text-[10px] font-semibold uppercase tracking-wide text-ink-muted">{{ __($weekday) }}</span>
                    @endforeach

                    @foreach ($calendarDays as $calendarDay)
                        @php
                            $calendarDate = $calendarDay['date'];
                        @endphp
                        <div
                            class="flex aspect-square min-w-0 flex-col items-center justify-center rounded-lg {{ $calendarDay['isToday'] ? 'bg-primary text-white shadow-sm' : ($calendarDay['isCurrentMonth'] ? 'text-ink hover:bg-surface-subtle' : 'text-ink-muted/50') }}"
                            aria-label="{{ __(':date: :tasks task deadlines, :payments subscription payments', ['date' => $calendarDate->locale(app()->getLocale())->translatedFormat('l, j F'), 'tasks' => $calendarDay['taskCount'], 'payments' => $calendarDay['subscriptionCount']]) }}"
                        >
                            <time datetime="{{ $calendarDate->toDateString() }}" class="text-xs font-semibold">{{ $calendarDate->format('j') }}</time>
                            <span class="mt-1 flex h-1.5 items-center gap-0.5" aria-hidden="true">
                                @if ($calendarDay['taskCount'] > 0)
                                    <span class="h-1 w-1 rounded-full {{ $calendarDay['isToday'] ? 'bg-white' : 'bg-accent' }}"></span>
                                @endif
                                @if ($calendarDay['subscriptionCount'] > 0)
                                    <span class="h-1 w-1 rounded-full {{ $calendarDay['isToday'] ? 'bg-warning-soft' : 'bg-warning-soft-ink' }}"></span>
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>

                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 border-t border-line-subtle pt-3 text-[11px] font-medium text-ink-muted">
                    <span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-accent" aria-hidden="true"></span>{{ __('Task due') }}</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-warning-soft-ink" aria-hidden="true"></span>{{ __('Payment due') }}</span>
                </div>
            </article>

            <article class="card order-4 min-w-0 p-4 sm:p-5 lg:order-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-ink">
                            <x-icon name="notebook-pen" class="h-4 w-4 text-accent" />
                            {{ __('Recent notes') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-ink-muted">{{ __('Pick up where you left off') }}</p>
                    </div>
                    <a href="{{ route('knowledge.notes.index') }}" class="rounded-md px-2 py-1 text-xs font-semibold text-ink-muted transition hover:bg-surface-subtle hover:text-ink">{{ __('All notes') }}</a>
                </div>

                @if ($recentNotes->isEmpty())
                    <div class="mt-4 rounded-xl border border-dashed border-line-strong bg-surface-muted/50 p-4">
                        <p class="text-sm font-semibold text-ink">{{ __('No notes yet') }}</p>
                        <p class="mt-1 text-xs text-ink-muted">{{ __('Save an idea or a useful detail for later.') }}</p>
                        <x-link-button class="mt-3" variant="secondary" :href="route('knowledge.notes.create')" icon="notebook-pen">{{ __('Create a note') }}</x-link-button>
                    </div>
                @else
                    <ul class="mt-3 divide-y divide-line-subtle">
                        @foreach ($recentNotes as $note)
                            <li class="py-3 first:pt-1 last:pb-0">
                                <a href="{{ route('knowledge.notes.show', $note) }}" class="group block rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                    <div class="flex items-start justify-between gap-3">
                                        <p class="flex min-w-0 items-center gap-1.5 truncate text-sm font-semibold text-ink group-hover:text-accent">
                                            @if ($note->is_pinned)
                                                <x-icon name="pin" class="h-3.5 w-3.5 text-accent" />
                                            @endif
                                            <span class="truncate">{{ $note->title }}</span>
                                        </p>
                                        <x-icon name="arrow-up-right" class="h-3.5 w-3.5 shrink-0 text-ink-muted" />
                                    </div>
                                    <p class="mt-1 text-xs text-ink-muted">{{ __('Updated') }} {{ $note->updated_at->locale(app()->getLocale())->diffForHumans() }}</p>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </article>

            <article class="card order-5 min-w-0 p-4 sm:p-5 lg:order-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-ink">
                            <x-icon name="folder-kanban" class="h-4 w-4 text-accent" />
                            {{ __('Project progress') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-ink-muted">{{ __('Your most recently updated active projects') }}</p>
                    </div>
                    <a href="{{ route('projects.index') }}" class="rounded-md px-2 py-1 text-xs font-semibold text-ink-muted transition hover:bg-surface-subtle hover:text-ink">{{ __('All projects') }}</a>
                </div>

                @if ($activeProjectList->isEmpty())
                    <div class="mt-4 rounded-xl border border-dashed border-line-strong bg-surface-muted/50 p-4">
                        <p class="text-sm font-semibold text-ink">{{ __('No active projects yet') }}</p>
                        <p class="mt-1 text-xs text-ink-muted">{{ __('Create a project to start tracking tasks and progress.') }}</p>
                        <x-link-button class="mt-3" variant="secondary" :href="route('projects.create')" icon="folder-plus">{{ __('Create a project') }}</x-link-button>
                    </div>
                @else
                    <ul class="mt-3 divide-y divide-line-subtle">
                        @foreach ($activeProjectList as $project)
                            @php($progress = $project->progressPercent())
                            <li class="py-3 first:pt-1 last:pb-0">
                                <a href="{{ route('projects.show', $project) }}" class="group block rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-ink group-hover:text-accent">{{ $project->title }}</p>
                                            <p class="mt-0.5 text-xs text-ink-muted">
                                                {{ __(':done of :total tasks complete', ['done' => $project->done_tasks_count, 'total' => $project->tasks_count]) }}
                                                @if ($project->deadline)
                                                    &middot; {{ __('Due :date', ['date' => $project->deadline->locale(app()->getLocale())->translatedFormat('j M Y')]) }}
                                                @endif
                                            </p>
                                        </div>
                                        <span class="shrink-0 text-xs font-semibold text-ink-muted">{{ $progress }}%</span>
                                    </div>
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-surface-subtle" role="progressbar" aria-label="{{ __('Progress for :project', ['project' => $project->title]) }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}">
                                        <span class="block h-full rounded-full bg-accent transition-[width]" style="width: {{ $progress }}%"></span>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </article>

            <article class="card order-6 min-w-0 p-4 sm:p-5 lg:order-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-ink">
                            <x-icon name="repeat" class="h-4 w-4 text-accent" />
                            {{ __('Upcoming subscriptions') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-ink-muted">{{ __('Active payments due within the next 7 days') }}</p>
                    </div>
                    <a href="{{ route('subscriptions.index') }}" class="rounded-md px-2 py-1 text-xs font-semibold text-ink-muted transition hover:bg-surface-subtle hover:text-ink">{{ __('All subscriptions') }}</a>
                </div>

                @if ($dueSoonSubscriptions->isEmpty())
                    <div class="mt-4 rounded-xl border border-dashed border-line-strong bg-surface-muted/50 p-4">
                        <p class="text-sm font-semibold text-ink">{{ __('Nothing due this week') }}</p>
                        <p class="mt-1 text-xs text-ink-muted">{{ __('Active subscription reminders will appear here.') }}</p>
                        <x-link-button class="mt-3" variant="secondary" :href="route('subscriptions.create')" icon="plus">{{ __('Add a subscription') }}</x-link-button>
                    </div>
                @else
                    <ul class="mt-3 divide-y divide-line-subtle">
                        @foreach ($dueSoonSubscriptions as $subscription)
                            <li class="flex items-center justify-between gap-3 py-3 first:pt-1 last:pb-0">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-warning-soft text-warning-soft-ink" aria-hidden="true">
                                        <x-icon name="repeat" class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-ink">{{ $subscription->name }}</p>
                                        <p class="mt-0.5 text-xs text-ink-muted">{{ $subscription->billing_cycle->label() }}</p>
                                    </div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-semibold text-ink">{{ Idr::format($subscription->price) }}</p>
                                    <time datetime="{{ $subscription->next_payment_on->toDateString() }}" class="text-xs font-medium {{ $subscription->next_payment_on->isSameDay($today) ? 'text-danger' : 'text-warning' }}">
                                        {{ $subscription->next_payment_on->isSameDay($today) ? __('Due today') : $subscription->next_payment_on->locale(app()->getLocale())->translatedFormat('j M') }}
                                    </time>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </article>
        </section>

        <!-- Finance summary -->
        <section class="mobile-deferred-section" aria-label="{{ __('Finance summary') }}">
            <article class="card min-w-0 p-4 sm:p-5" aria-labelledby="cashflow-heading">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 id="cashflow-heading" class="flex items-center gap-2 text-sm font-semibold text-ink">
                            <x-icon name="chart-column" class="h-4 w-4 text-accent" />
                            {{ __('Cash flow') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-ink-muted">Six-month trend ending {{ $financeMonthLabel }}</p>
                    </div>
                    <form action="{{ route('dashboard') }}" method="GET" class="flex flex-wrap items-end gap-2" aria-label="{{ __('Filter cash flow by month and year') }}">
                        <label for="cashflow-month" class="grid gap-1 text-[10px] font-semibold text-ink-muted">
                            {{ __('Month') }}
                            <select id="cashflow-month" name="month" class="field min-h-8 w-32 rounded-md px-2 py-1 text-xs font-medium text-ink">
                                @foreach ($financeMonths as $monthNumber => $monthName)
                                    <option value="{{ $monthNumber }}" @selected($financeMonth === $monthNumber)>{{ $monthName }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label for="cashflow-year" class="grid gap-1 text-[10px] font-semibold text-ink-muted">
                            {{ __('Year') }}
                            <select id="cashflow-year" name="year" class="field min-h-8 w-20 rounded-md px-2 py-1 text-xs font-medium text-ink">
                                @foreach ($financeYears as $year)
                                    <option value="{{ $year }}" @selected($financeYear === $year)>{{ $year }}</option>
                                @endforeach
                            </select>
                        </label>
                        <x-primary-button icon="filter">{{ __('Apply') }}</x-primary-button>
                    </form>
                </div>

                <div class="mt-4 flex items-center gap-4 text-xs font-medium text-ink-muted">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-success" aria-hidden="true"></span>{{ __('Income') }}</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-danger" aria-hidden="true"></span>{{ __('Expense') }}</span>
                    <a href="{{ route('finance.transactions.index') }}" class="ms-auto inline-flex min-h-7 items-center gap-1 rounded-md px-2 text-xs font-semibold text-accent-soft-ink transition hover:bg-accent-soft">
                        {{ __('View transactions') }}
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </div>

                <div class="mt-2 h-52 sm:h-60">
                    <canvas
                        data-chart="finance-months"
                        data-labels="{{ json_encode($cashflowLabels) }}"
                        data-income="{{ json_encode($cashflowIncome) }}"
                        data-expense="{{ json_encode($cashflowExpense) }}"
                        role="img"
                        aria-label="{{ __('Bar chart comparing monthly income and expenses over the six months ending :month. The same data is available in the table below.', ['month' => $financeMonthLabel]) }}"
                    ></canvas>
                </div>

                <details class="mt-3 rounded-lg border border-line bg-surface-muted/50 px-3 py-2">
                    <summary class="inline-flex min-h-7 cursor-pointer items-center gap-1.5 rounded-md px-1 text-xs font-semibold text-ink-muted transition hover:text-ink">
                        <x-icon name="columns-3" class="h-3.5 w-3.5" />
                        {{ __('View as table') }}
                    </summary>
                    <div class="mt-2 overflow-x-auto pb-1">
                        <table class="min-w-full text-left text-sm">
                            <thead class="text-[10px] uppercase tracking-wide text-ink-muted">
                                <tr>
                                    <th scope="col" class="py-2 pe-4 font-semibold">{{ __('Month') }}</th>
                                    <th scope="col" class="py-2 pe-4 text-right font-semibold">{{ __('Income') }}</th>
                                    <th scope="col" class="py-2 text-right font-semibold">{{ __('Expense') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-subtle">
                                @foreach ($cashflowSeries as $month)
                                    <tr>
                                        <th scope="row" class="py-2 pe-4 font-medium text-ink">{{ $month['label'] }}</th>
                                        <td class="py-2 pe-4 text-right text-success">{{ Idr::format($month['income']) }}</td>
                                        <td class="py-2 text-right text-danger">{{ Idr::format($month['expense']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </article>

        </section>
    </div>

    <x-onboarding-tour />
</x-app-layout>
