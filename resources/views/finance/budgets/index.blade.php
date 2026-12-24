@use('App\Support\Idr')
@use('App\Support\Decimal')

<x-app-layout>
    <x-slot name="title">Budgets · Finance · {{ config('app.name') }}</x-slot>

    <x-page-header title="Budgets" description="Set monthly spending limits per category or overall.">
        <x-slot:actions>
            <x-link-button variant="secondary" href="{{ route('finance.transactions.index') }}" icon="receipt-text">{{ __('Transactions') }}</x-link-button>
            <x-link-button variant="primary" href="{{ route('finance.budgets.create') }}"><x-icon name="plus" class="h-4 w-4" />{{ __('Add budget') }}</x-link-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-6">
        <form method="GET" action="{{ route('finance.budgets.index') }}" x-data="submitForm()" x-on:submit="submit($event)" class="card flex flex-wrap items-end gap-4 p-4">
            <div>
                <x-input-label for="period" value="Month" />
                <x-text-input id="period" name="period" type="month" class="mt-1 block" :value="$period" />
            </div>
            <div class="flex w-full flex-wrap items-center justify-between gap-3 border-t border-line-subtle pt-3">
                <p class="text-sm text-ink-muted">{{ __('Total spent this month:') }} <span class="font-semibold text-ink">{{ Idr::format($totalSpent) }}</span></p>
                <x-primary-button type="submit" icon="calendar">{{ __('Show month') }}</x-primary-button>
            </div>
        </form>

        <div class="card overflow-hidden">
            @if ($budgets->isEmpty())
                <div class="p-5">
                    <x-empty-state title="{{ __('No budgets for :month', ['month' => $periodStart->locale(app()->getLocale())->translatedFormat('F Y')]) }}" description="Add a monthly limit for a category or an overall budget.">
                        <x-slot:action>
                            <x-link-button variant="primary" href="{{ route('finance.budgets.create') }}"><x-icon name="plus" class="h-4 w-4" />{{ __('Add budget') }}</x-link-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @else
                <ul class="divide-y divide-line-subtle">
                    @foreach ($budgets as $budget)
                        @php
                            $spent = $budget->finance_category_id
                                ? (string) ($spentByCategory[$budget->finance_category_id] ?? '0')
                                : $totalSpent;
                            $percent = Decimal::percent(Decimal::toMinor($spent), Decimal::toMinor($budget->amount));
                            $remainingMinor = Decimal::toMinor($budget->amount) - Decimal::toMinor($spent);
                        @endphp
                        <li class="p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="font-medium text-ink">{{ $budget->category?->name ?? __('All categories') }}</p>
                                    <p class="mt-0.5 text-sm text-ink-muted">
                                        {{ __('Spent :spent of :limit', ['spent' => Idr::format($spent), 'limit' => Idr::format($budget->amount)]) }}
                                        &middot;
                                        @if ($remainingMinor >= 0)
                                            {{ __(':amount left', ['amount' => Idr::format(Decimal::formatMinor($remainingMinor))]) }}
                                        @else
                                            <span class="text-danger">{{ __(':amount over budget', ['amount' => Idr::format(Decimal::formatMinor($remainingMinor))]) }}</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('finance.budgets.edit', $budget) }}" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-line-subtle bg-accent-soft px-1.5 py-0 text-xs font-semibold text-accent-soft-ink transition hover:opacity-80" aria-label="{{ __('Edit budget :name', ['name' => $budget->category?->name ?? __('All categories')]) }}"><x-icon name="pencil" class="h-3.5 w-3.5" />{{ __('Edit') }}</a>
                                    <form method="POST" action="{{ route('finance.budgets.destroy', $budget) }}" x-data="submitForm(@js(__('Delete this budget?')))" x-on:submit="submit($event)">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-danger-line bg-danger-soft px-1.5 py-0 text-xs font-semibold text-danger-soft-ink transition hover:bg-danger-line disabled:opacity-60" x-bind:disabled="submitting" aria-label="{{ __('Delete budget :name', ['name' => $budget->category?->name ?? __('All categories')]) }}"><x-icon name="trash-2" class="h-3.5 w-3.5" />{{ __('Delete') }}</button>
                                    </form>
                                </div>
                            </div>

                            <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-surface-subtle" role="progressbar" aria-valuenow="{{ min(100, $percent) }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Budget used for :category', ['category' => $budget->category?->name ?? __('All categories')]) }}">
                                <div class="h-2 rounded-full {{ $percent > 100 ? 'bg-danger' : ($percent >= 80 ? 'bg-warning' : 'bg-accent') }}" style="width: {{ min(100, $percent) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-app-layout>
