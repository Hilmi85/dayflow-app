@use('App\Support\Idr')

<x-app-layout>
    <x-slot name="title">Transactions · Finance · {{ config('app.name') }}</x-slot>

    <x-page-header title="Transactions" description="Track income and expenses in IDR.">
        <x-slot:actions>
            <x-link-button variant="secondary" href="{{ route('finance.categories.index') }}" icon="tags">Categories</x-link-button>
            <x-link-button variant="secondary" href="{{ route('finance.budgets.index') }}" icon="piggy-bank">Budgets</x-link-button>
            <x-link-button variant="primary" href="{{ route('finance.transactions.create') }}"><x-icon name="plus" class="h-4 w-4" />Add transaction</x-link-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-6">
        <!-- Filters -->
        <form method="GET" action="{{ route('finance.transactions.index') }}" x-data="submitForm()" x-on:submit="submit($event)" class="card grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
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
            <div class="flex flex-wrap justify-end gap-2 border-t border-line-subtle pt-3 sm:col-span-2 lg:col-span-6">
                <x-primary-button type="submit" icon="filter">Apply filters</x-primary-button>
                <x-link-button variant="ghost" href="{{ route('finance.transactions.index') }}" icon="rotate-ccw">Reset</x-link-button>
            </div>
        </form>

        <!-- Totals for the current filter -->
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-ink-muted">Income</p>
                <p class="mt-1 text-xl font-semibold text-success">{{ Idr::format($incomeTotal) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-ink-muted">Expense</p>
                <p class="mt-1 text-xl font-semibold text-danger">{{ Idr::format($expenseTotal) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-ink-muted">Net</p>
                <p class="mt-1 text-xl font-semibold {{ str_starts_with($netTotal, '-') ? 'text-danger' : 'text-ink' }}">{{ Idr::format($netTotal) }}</p>
            </div>
        </div>

        <!-- List -->
        <div class="card overflow-hidden">
            @if ($transactions->isEmpty())
                <div class="p-5">
                    <x-empty-state title="No transactions yet" description="Add your first income or expense to start seeing totals and trends.">
                        <x-slot:action>
                            <x-link-button variant="primary" href="{{ route('finance.transactions.create') }}"><x-icon name="plus" class="h-4 w-4" />Add transaction</x-link-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-sm">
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
