@use('App\Support\Decimal')
@use('App\Support\Idr')
@use('Illuminate\Support\Carbon')
@use('Illuminate\Support\Str')

<x-app-layout>
    <x-slot name="title">Transactions · Finance · {{ config('app.name') }}</x-slot>

    <x-page-header title="Transactions" description="Track income and expenses in IDR.">
        <x-slot:actions>
            <x-link-button class="hidden lg:inline-flex" variant="secondary" href="{{ route('finance.categories.index') }}" icon="tags">Categories</x-link-button>
            <x-link-button class="hidden lg:inline-flex" variant="secondary" href="{{ route('finance.budgets.index') }}" icon="piggy-bank">Budgets</x-link-button>
            <x-link-button class="hidden lg:inline-flex" variant="primary" href="{{ route('finance.transactions.create') }}"><x-icon name="plus" class="h-4 w-4" />Add transaction</x-link-button>
        </x-slot:actions>
    </x-page-header>

    @php
        $advancedFilters = array_filter([
            'type' => $filters['type'] ?? null,
            'category_id' => $filters['category_id'] ?? null,
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
        ], fn ($value) => filled($value));
        $activeAdvancedFilterCount = count($advancedFilters);

        $activeFilterChips = [];
        if (filled($filters['q'] ?? null)) {
            $activeFilterChips[] = [
                'label' => 'Search: '.Str::limit($filters['q'], 20),
                'url' => route('finance.transactions.index', array_filter(array_merge($filters, ['q' => null]), fn ($value) => filled($value))),
            ];
        }
        if (filled($filters['type'] ?? null)) {
            $activeFilterChips[] = [
                'label' => 'Type: '.($filters['type'] === 'income' ? 'Income' : 'Expense'),
                'url' => route('finance.transactions.index', array_filter(array_merge($filters, ['type' => null]), fn ($value) => filled($value))),
            ];
        }
        if (filled($filters['category_id'] ?? null)) {
            $categoryName = $categories->firstWhere('id', (int) $filters['category_id'])?->name ?? 'Category #'.$filters['category_id'];
            $activeFilterChips[] = [
                'label' => 'Category: '.Str::limit($categoryName, 18),
                'url' => route('finance.transactions.index', array_filter(array_merge($filters, ['category_id' => null]), fn ($value) => filled($value))),
            ];
        }
        if (filled($filters['from'] ?? null)) {
            $activeFilterChips[] = [
                'label' => 'From: '.Carbon::parse($filters['from'])->format('j M Y'),
                'url' => route('finance.transactions.index', array_filter(array_merge($filters, ['from' => null]), fn ($value) => filled($value))),
            ];
        }
        if (filled($filters['to'] ?? null)) {
            $activeFilterChips[] = [
                'label' => 'To: '.Carbon::parse($filters['to'])->format('j M Y'),
                'url' => route('finance.transactions.index', array_filter(array_merge($filters, ['to' => null]), fn ($value) => filled($value))),
            ];
        }

        $netMinor = Decimal::toMinor($netTotal);
        $netBadge = $netMinor < 0 ? 'Deficit' : ($netMinor > 0 ? 'Surplus' : 'Balanced');
    @endphp

    <div class="mt-6 space-y-4 lg:space-y-6">
        <!-- Desktop filters -->
        <form method="GET" action="{{ route('finance.transactions.index') }}" x-data="submitForm()" x-on:submit="submit($event)" class="card hidden gap-4 p-4 lg:grid lg:grid-cols-6 lg:items-end" aria-label="Transaction filters">
            <div class="lg:col-span-2">
                <x-input-label for="q" value="Search description" />
                <x-text-input id="q" name="q" type="search" class="mt-1 block w-full" :value="$filters['q'] ?? ''" placeholder="e.g. lunch" />
            </div>
            <div>
                <x-input-label for="type" value="Type" />
                <x-select-input id="type" name="type" class="mt-1 block w-full">
                    <option value="">All types</option>
                    <option value="income" @selected(($filters['type'] ?? '') === 'income')>Income</option>
                    <option value="expense" @selected(($filters['type'] ?? '') === 'expense')>Expense</option>
                </x-select-input>
            </div>
            <div>
                <x-input-label for="category_id" value="Category" />
                <x-select-input id="category_id" name="category_id" class="mt-1 block w-full">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-select-input>
            </div>
            <div>
                <x-input-label for="from" value="From" />
                <x-text-input id="from" name="from" type="date" class="mt-1 block w-full" :value="$filters['from'] ?? ''" />
            </div>
            <div>
                <x-input-label for="to" value="To" />
                <x-text-input id="to" name="to" type="date" class="mt-1 block w-full" :value="$filters['to'] ?? ''" />
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-line-subtle pt-3 lg:col-span-6">
                <x-primary-button type="submit" icon="filter">Apply filters</x-primary-button>
                <x-link-button variant="ghost" href="{{ route('finance.transactions.index') }}" icon="rotate-ccw">Reset</x-link-button>
            </div>
        </form>

        <!-- Totals for the current filter -->
        <section class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-4" aria-label="Transaction totals">
            <article class="relative col-span-2 min-w-0 overflow-hidden rounded-2xl bg-linear-to-br from-brand-800 to-brand-600 p-3.5 text-white shadow-md shadow-brand-900/10 sm:col-span-1 sm:p-4" aria-label="Net total">
                <div class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></div>
                <div class="relative flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-white/20 bg-white/15">
                            <x-icon name="wallet" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold tracking-wide text-white">Net cash flow</p>
                            <p class="mt-0.5 text-[10px] text-white/70">Income minus expense</p>
                        </div>
                    </div>
                    <span class="inline-flex shrink-0 items-center gap-1 rounded-full border px-2 py-1 text-[10px] font-semibold {{ $netMinor < 0 ? 'border-rose-200/30 bg-rose-500/20 text-white' : ($netMinor > 0 ? 'border-emerald-200/30 bg-emerald-400/15 text-white' : 'border-white/25 bg-white/10 text-white') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $netMinor < 0 ? 'bg-rose-200' : ($netMinor > 0 ? 'bg-emerald-200' : 'bg-white/70') }}" aria-hidden="true"></span>
                        {{ $netBadge }}
                    </span>
                </div>
                <p class="relative mt-2.5 whitespace-nowrap text-[clamp(1.35rem,6vw,1.85rem)] font-semibold leading-none tracking-tight tabular-nums">{{ Idr::format($netTotal) }}</p>
            </article>

            <article class="min-w-0 rounded-2xl border border-success-line bg-success-soft/70 p-3 sm:p-4" aria-label="Income total">
                <div class="flex min-w-0 items-center gap-2">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-success-line bg-surface text-success shadow-sm">
                        <x-icon name="arrow-down-left" class="h-3.5 w-3.5" />
                    </span>
                    <p class="truncate text-[11px] font-semibold text-success-soft-ink">Income</p>
                </div>
                <p class="mt-2 whitespace-nowrap text-[clamp(0.78rem,3.8vw,1.25rem)] font-bold leading-none tracking-tight text-success-soft-ink tabular-nums">{{ Idr::format($incomeTotal) }}</p>
            </article>

            <article class="min-w-0 rounded-2xl border border-danger-line bg-danger-soft/70 p-3 sm:p-4" aria-label="Expense total">
                <div class="flex min-w-0 items-center gap-2">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-danger-line bg-surface text-danger shadow-sm">
                        <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                    </span>
                    <p class="truncate text-[11px] font-semibold text-danger-soft-ink">Expense</p>
                </div>
                <p class="mt-2 whitespace-nowrap text-[clamp(0.78rem,3.8vw,1.25rem)] font-bold leading-none tracking-tight text-danger-soft-ink tabular-nums">{{ Idr::format($expenseTotal) }}</p>
            </article>
        </section>

        <section class="grid grid-cols-2 gap-2.5 sm:gap-3 lg:hidden" aria-label="Transaction shortcuts">
            <a href="{{ route('finance.transactions.create') }}" class="group relative col-span-2 flex min-h-[68px] items-center justify-between overflow-hidden rounded-2xl bg-linear-to-r from-brand-700 to-brand-600 px-4 py-3 text-white shadow-md shadow-brand-900/10 transition hover:shadow-lg hover:shadow-brand-900/15 active:scale-[0.99] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas">
                <span class="pointer-events-none absolute -right-4 -top-10 h-28 w-28 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></span>
                <span class="relative flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-white/20 bg-white/15 shadow-inner">
                        <x-icon name="plus" class="h-5 w-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold tracking-wide">Add transaction</span>
                        <span class="mt-0.5 block text-[11px] text-white/75">Record income or expense</span>
                    </span>
                </span>
                <span class="relative flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-white/20 bg-white/10 transition group-hover:translate-x-0.5" aria-hidden="true">
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </span>
            </a>

            <a href="{{ route('finance.categories.index') }}" class="group flex min-h-[68px] min-w-0 items-center gap-2.5 rounded-2xl border border-line bg-surface p-3 shadow-sm transition hover:border-brand-200 hover:shadow-md active:scale-[0.99] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-brand-200 bg-accent-soft text-accent-soft-ink transition group-hover:scale-105">
                    <x-icon name="tags" class="h-4 w-4" />
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-xs font-semibold text-ink">Categories</span>
                    <span class="mt-0.5 block truncate text-[10px] text-ink-muted">Manage labels</span>
                </span>
            </a>

            <a href="{{ route('finance.budgets.index') }}" class="group flex min-h-[68px] min-w-0 items-center gap-2.5 rounded-2xl border border-line bg-surface p-3 shadow-sm transition hover:border-emerald-200 hover:shadow-md active:scale-[0.99] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-success-line bg-success-soft text-success-soft-ink transition group-hover:scale-105">
                    <x-icon name="piggy-bank" class="h-4 w-4" />
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-xs font-semibold text-ink">Budgets</span>
                    <span class="mt-0.5 block truncate text-[10px] text-ink-muted">Monthly limits</span>
                </span>
            </a>
        </section>

        <!-- Transactions list -->
        <div class="card overflow-hidden">
            <!-- Compact mobile search with an overlay filter panel directly above the table -->
            <div class="relative z-20 border-b border-line-subtle lg:hidden" x-data="{ filtersOpen: false }" x-on:click.outside="filtersOpen = false" x-on:keydown.escape.window="filtersOpen = false">
                <form method="GET" action="{{ route('finance.transactions.index') }}" x-data="submitForm()" x-on:submit="submit($event)" aria-label="Mobile transaction filters">
                    <div class="flex items-center gap-2 px-2.5 py-2">
                        <div class="relative min-w-0 flex-1">
                            <label for="q-mobile" class="sr-only">Search description</label>
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" />
                            <input id="q-mobile" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Search transactions" enterkeyhint="search" autocomplete="off" class="field h-9 min-h-0 w-full rounded-xl py-1.5 pl-9 pr-10 text-base">
                            <button type="submit" x-bind:disabled="submitting" class="absolute right-1 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface-subtle hover:text-primary disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500" aria-label="Search transactions">
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </button>
                        </div>
                        <button
                            type="button"
                            @click="filtersOpen = !filtersOpen"
                            aria-controls="mobile-filters"
                            x-bind:aria-expanded="filtersOpen.toString()"
                            x-bind:aria-label="filtersOpen ? 'Close filters' : 'Open filters'"
                            @class([
                                'relative inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface',
                                'border-brand-500/30 bg-accent-soft text-accent-soft-ink' => $activeAdvancedFilterCount > 0,
                                'border-line bg-surface text-ink-muted hover:bg-surface-muted hover:text-ink' => $activeAdvancedFilterCount === 0,
                            ])
                        >
                            <x-icon name="filter" class="h-4 w-4" />
                            @if ($activeAdvancedFilterCount > 0)
                                <span class="absolute -right-1 -top-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full border-2 border-surface bg-primary px-1 text-[9px] font-bold leading-none text-white">{{ $activeAdvancedFilterCount }}</span>
                            @endif
                            <span class="sr-only">Filters</span>
                        </button>
                    </div>

                    @if ($activeFilterChips !== [])
                        <div class="flex items-center gap-1.5 overflow-x-auto border-t border-line-subtle px-2.5 pb-2 pt-0.5" aria-label="Active filters">
                            @foreach ($activeFilterChips as $chip)
                                <a href="{{ $chip['url'] }}" class="inline-flex h-6 shrink-0 items-center gap-1 rounded-full bg-accent-soft px-2 text-[10px] font-semibold text-accent-soft-ink transition hover:bg-brand-100" aria-label="Remove filter {{ $chip['label'] }}">
                                    <span class="whitespace-nowrap">{{ $chip['label'] }}</span>
                                    <x-icon name="x" class="h-2.5 w-2.5" />
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <div
                        id="mobile-filters"
                        x-cloak
                        x-show="filtersOpen"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="translate-y-1 opacity-0"
                        x-transition:enter-end="translate-y-0 opacity-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="translate-y-0 opacity-100"
                        x-transition:leave-end="translate-y-1 opacity-0"
                        class="absolute inset-x-2 top-full z-30 mt-1.5 rounded-2xl border border-line bg-surface p-3 shadow-xl shadow-slate-950/15 ring-1 ring-black/5"
                    >
                        <div class="mb-2.5 flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-2">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-accent-soft text-accent-soft-ink">
                                    <x-icon name="filter" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink">Refine transactions</p>
                                    <p class="text-[10px] text-ink-muted">Type, category, and date range</p>
                                </div>
                            </div>
                            <a href="{{ route('finance.transactions.index') }}" class="shrink-0 rounded-lg px-2 py-1.5 text-[11px] font-semibold text-ink-muted transition hover:bg-surface-muted hover:text-primary">Reset</a>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div class="min-w-0">
                                <label for="type-mobile" class="block text-[10px] font-semibold text-ink-muted">Type</label>
                                <select id="type-mobile" name="type" class="field mt-1 h-9 min-h-0 w-full rounded-lg px-2 py-1.5 text-base">
                                    <option value="">All types</option>
                                    <option value="income" @selected(($filters['type'] ?? '') === 'income')>Income</option>
                                    <option value="expense" @selected(($filters['type'] ?? '') === 'expense')>Expense</option>
                                </select>
                            </div>
                            <div class="min-w-0">
                                <label for="category-mobile" class="block text-[10px] font-semibold text-ink-muted">Category</label>
                                <select id="category-mobile" name="category_id" class="field mt-1 h-9 min-h-0 w-full rounded-lg px-2 py-1.5 text-base">
                                    <option value="">All categories</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="min-w-0">
                                <label for="from-mobile" class="block text-[10px] font-semibold text-ink-muted">From date</label>
                                <input id="from-mobile" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="field mt-1 h-9 min-h-0 w-full rounded-lg px-2 py-1.5 text-base">
                            </div>
                            <div class="min-w-0">
                                <label for="to-mobile" class="block text-[10px] font-semibold text-ink-muted">To date</label>
                                <input id="to-mobile" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="field mt-1 h-9 min-h-0 w-full rounded-lg px-2 py-1.5 text-base">
                            </div>
                        </div>
                        <div class="mt-2.5 flex items-center gap-2">
                            <button type="submit" x-bind:disabled="submitting" class="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary px-3 text-xs font-semibold text-white shadow-sm transition hover:bg-primary-hover active:bg-primary-active disabled:opacity-60">
                                <x-icon name="check" class="h-3.5 w-3.5" />
                                Apply filters
                            </button>
                            <button type="button" @click="filtersOpen = false" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line text-ink-muted transition hover:bg-surface-muted hover:text-ink" aria-label="Close filters">
                                <x-icon name="x" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            @if ($transactions->isEmpty())
                <div class="p-5">
                    <x-empty-state title="No transactions yet" description="Add your first income or expense to start seeing totals and trends.">
                        <x-slot:action>
                            <x-link-button variant="primary" href="{{ route('finance.transactions.create') }}"><x-icon name="plus" class="h-4 w-4" />Add transaction</x-link-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @else
                <div class="overflow-x-auto overscroll-x-contain">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <caption class="sr-only">Transactions</caption>
                        <thead class="bg-surface-muted text-left text-xs font-semibold uppercase tracking-wide text-ink-muted">
                            <tr>
                                <th scope="col" class="px-4 py-3">Date</th>
                                <th scope="col" class="px-4 py-3">Description</th>
                                <th scope="col" class="px-4 py-3">Category</th>
                                <th scope="col" class="px-4 py-3">Type</th>
                                <th scope="col" class="px-4 py-3 text-right">Amount</th>
                                <th scope="col" class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line-subtle">
                            @foreach ($transactions as $transaction)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-muted">{{ $transaction->occurred_on->format('j M Y') }}</td>
                                    <td class="px-4 py-3 text-ink">{{ $transaction->description ?: '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-muted">{{ $transaction->category?->name ?? 'Uncategorized' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <x-status-badge :color="$transaction->type->value === 'income' ? 'green' : 'red'">{{ $transaction->type->label() }}</x-status-badge>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-medium {{ $transaction->type->value === 'income' ? 'text-success' : 'text-danger' }}">
                                        {{ $transaction->type->value === 'income' ? '+' : '−' }}{{ Idr::format($transaction->amount) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('finance.transactions.edit', $transaction) }}" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-line-subtle bg-accent-soft px-1.5 py-0 text-xs font-semibold text-accent-soft-ink transition hover:opacity-80" aria-label="Edit transaction {{ $transaction->description ?: $transaction->occurred_on->format('j M Y') }}"><x-icon name="pencil" class="h-3.5 w-3.5" />Edit</a>
                                            <form method="POST" action="{{ route('finance.transactions.destroy', $transaction) }}" x-data="submitForm('Delete this transaction?')" x-on:submit="submit($event)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-danger-line bg-danger-soft px-1.5 py-0 text-xs font-semibold text-danger-soft-ink transition hover:bg-danger-line disabled:opacity-60" x-bind:disabled="submitting" aria-label="Delete transaction {{ $transaction->description ?: $transaction->occurred_on->format('j M Y') }}"><x-icon name="trash-2" class="h-3.5 w-3.5" />Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-line-subtle px-4 py-3">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
