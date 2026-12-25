@use('App\Support\Idr')
@use('Illuminate\Support\Str')

<x-app-layout>
    <x-slot name="title">Subscriptions · {{ config('app.name') }}</x-slot>

    <x-page-header title="Subscriptions" description="Track recurring services, monthly cost, and upcoming payments." />

    @php
        $activeAdvancedFilters = array_filter([
            'status' => $filters['status'] ?? null,
        ], fn ($value) => filled($value));
        $activeAdvancedFilterCount = count($activeAdvancedFilters);
        $activeFilterChips = [];

        if (filled($filters['q'] ?? null)) {
            $activeFilterChips[] = [
                'label' => __('Search: :value', ['value' => Str::limit($filters['q'], 20)]),
                'url' => route('subscriptions.index', array_filter(array_merge($filters, ['q' => null]), fn ($value) => filled($value))),
            ];
        }
        if (filled($filters['status'] ?? null)) {
            $statusLabel = $filters['status'] === 'active' ? 'Active' : 'Inactive';
            $activeFilterChips[] = [
                'label' => __('Status: :value', ['value' => $statusLabel]),
                'url' => route('subscriptions.index', array_filter(array_merge($filters, ['status' => null]), fn ($value) => filled($value))),
            ];
        }
    @endphp

    <div class="mt-6 space-y-4 lg:space-y-6">
        <!-- Summary -->
        <section class="df-stagger grid grid-cols-2 gap-2.5 sm:gap-4" aria-label="{{ __('Subscription summary') }}">
            <article class="relative col-span-2 flex h-full min-h-[152px] min-w-0 flex-col overflow-hidden rounded-2xl bg-linear-to-br from-brand-800 to-brand-600 p-4 text-white shadow-md shadow-brand-900/10 sm:col-span-1 sm:min-h-[184px] sm:p-5" aria-label="{{ __('Monthly equivalent') }}">
                <div class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></div>
                <div class="relative flex items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-white/20 bg-white/15 sm:h-11 sm:w-11">
                        <x-icon name="wallet" class="h-4 w-4 sm:h-5 sm:w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-semibold text-white sm:text-sm">{{ __('Monthly') }}</p>
                        <p class="text-[10px] text-white/70 sm:text-xs">{{ __('Equivalent cost') }}</p>
                    </div>
                </div>
                <p class="relative mt-auto whitespace-nowrap pt-3 text-[clamp(1.875rem,7vw,2.5rem)] font-bold leading-none tracking-tight tabular-nums sm:pt-4">{{ Idr::format($monthlyTotal) }}</p>
                <p class="relative mt-1.5 text-[10px] text-white/75 sm:text-xs">{{ __('Yearly plans divided by 12') }}</p>
            </article>

            <article class="relative col-span-2 flex h-full min-h-[112px] min-w-0 flex-col overflow-hidden rounded-2xl border border-success-line bg-success-soft/70 p-2.5 shadow-sm sm:col-span-1 sm:min-h-[132px] sm:p-3" aria-label="{{ __('Active subscriptions') }}">
                <div class="pointer-events-none absolute -right-5 -top-6 h-20 w-20 rounded-full bg-success/10 blur-2xl" aria-hidden="true"></div>
                <div class="relative flex items-center gap-2">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-success-line bg-surface text-success shadow-sm sm:h-8 sm:w-8">
                        <x-icon name="repeat" class="h-3.5 w-3.5" />
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-[10px] font-semibold text-success-soft-ink sm:text-xs">{{ __('Active') }}</p>
                        <p class="text-[8px] text-success-soft-ink/70 sm:text-[10px]">{{ __('Subscriptions') }}</p>
                    </div>
                </div>
                <p class="relative mt-auto pt-2 text-2xl font-bold leading-none tracking-tight text-success-soft-ink tabular-nums sm:pt-3 sm:text-3xl">{{ $activeCount }}</p>
                <p class="relative mt-1 text-[8px] text-success-soft-ink/75 sm:text-[10px]">{{ __('Services currently billed') }}</p>
            </article>

            <article class="col-span-2 overflow-hidden rounded-2xl border border-line bg-surface p-3 shadow-sm sm:p-4" aria-label="{{ __('Due in the next 7 days') }}">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-warning-line bg-warning-soft text-warning">
                            <x-icon name="calendar-clock" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-semibold text-ink sm:text-base">{{ __('Due in the next 7 days') }}</h2>
                            <p class="mt-0.5 text-xs text-ink-muted">{{ __('Upcoming subscription payments') }}</p>
                        </div>
                    </div>
                    @if ($dueSoon->isEmpty())
                        <span class="shrink-0 rounded-full border border-success-line bg-success-soft px-2.5 py-1 text-[10px] font-semibold text-success-soft-ink">{{ __('All clear') }}</span>
                    @else
                        <span class="shrink-0 rounded-full border border-warning-line bg-warning-soft px-2.5 py-1 text-[10px] font-semibold text-warning">{{ $dueSoon->count() }} {{ __('Due') }}</span>
                    @endif
                </div>
                @if ($dueSoon->isEmpty())
                    <p class="mt-3 rounded-xl border border-dashed border-line px-3 py-2 text-center text-xs text-ink-muted">{{ __('You are all set. No payments are due soon.') }}</p>
                @else
                    <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach ($dueSoon as $item)
                            <li class="flex min-w-0 items-center justify-between gap-3 rounded-xl border border-line-subtle bg-surface-muted/60 px-3 py-2">
                                <span class="flex min-w-0 items-center gap-2">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-surface text-ink-muted">
                                        <x-icon name="repeat" class="h-3 w-3" />
                                    </span>
                                    <span class="truncate text-sm font-semibold text-ink">{{ $item->name }}</span>
                                </span>
                                <span class="shrink-0 text-xs font-semibold text-warning">{{ $item->next_payment_on->locale(app()->getLocale())->translatedFormat('j M') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </article>
        </section>

        <div class="flex justify-end">
            <x-link-button variant="primary" href="{{ route('subscriptions.create') }}"><x-icon name="plus" class="h-4 w-4" />{{ __('Add subscription') }}</x-link-button>
        </div>

        <!-- Desktop filters -->
        <form method="GET" action="{{ route('subscriptions.index') }}" x-data="submitForm()" x-on:submit="submit($event)" class="card hidden gap-4 p-4 lg:grid lg:grid-cols-3 lg:items-end" aria-label="{{ __('Subscription filters') }}">
            <div class="lg:col-span-2">
                <x-input-label for="q" value="Search" />
                <x-text-input id="q" name="q" type="search" class="mt-1 block w-full" :value="$filters['q'] ?? ''" placeholder="{{ __('Search service or category') }}" />
            </div>
            <div>
                <x-input-label for="status" value="Status" />
                <x-select-input id="status" name="status" class="mt-1 block w-full">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('Inactive') }}</option>
                </x-select-input>
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-line-subtle pt-3 lg:col-span-3">
                <x-primary-button type="submit" icon="filter">{{ __('Apply filters') }}</x-primary-button>
                <x-link-button variant="ghost" href="{{ route('subscriptions.index') }}" icon="rotate-ccw">{{ __('Reset') }}</x-link-button>
            </div>
        </form>

        <!-- List -->
        <div class="card overflow-hidden">
            <div class="relative z-20 border-b border-line-subtle lg:hidden" x-data="{ filtersOpen: false }" x-on:click.outside="filtersOpen = false" x-on:keydown.escape.window="filtersOpen = false">
                <form method="GET" action="{{ route('subscriptions.index') }}" x-data="submitForm()" x-on:submit="submit($event)" aria-label="{{ __('Mobile subscription filters') }}">
                    <div class="flex items-center gap-2 px-2.5 py-2">
                        <div class="relative min-w-0 flex-1">
                            <label for="q-mobile" class="sr-only">{{ __('Search subscriptions') }}</label>
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" />
                            <input id="q-mobile" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search subscriptions') }}" enterkeyhint="search" autocomplete="off" class="field h-9 min-h-0 w-full rounded-xl py-1.5 pl-9 pr-10 text-base">
                            <button type="submit" x-bind:disabled="submitting" class="absolute right-1 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface-subtle hover:text-primary disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500" aria-label="{{ __('Search subscriptions') }}">
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </button>
                        </div>
                        <button
                            type="button"
                            @click="filtersOpen = !filtersOpen"
                            aria-controls="mobile-subscription-filters"
                            x-bind:aria-expanded="filtersOpen.toString()"
                            x-bind:aria-label="filtersOpen ? @js(__('Close subscription filters')) : @js(__('Open subscription filters'))"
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
                            <span class="sr-only">{{ __('Filters') }}</span>
                        </button>
                    </div>
                    @if ($activeFilterChips !== [])
                        <div class="flex items-center gap-1.5 overflow-x-auto border-t border-line-subtle px-2.5 pb-2 pt-0.5" aria-label="{{ __('Active filters') }}">
                            @foreach ($activeFilterChips as $chip)
                                <a href="{{ $chip['url'] }}" class="inline-flex h-6 shrink-0 items-center gap-1 rounded-full bg-accent-soft px-2 text-[10px] font-semibold text-accent-soft-ink transition hover:bg-brand-100" aria-label="{{ __('Remove filter :name', ['name' => $chip['label']]) }}">
                                    <span class="whitespace-nowrap">{{ $chip['label'] }}</span>
                                    <x-icon name="x" class="h-2.5 w-2.5" />
                                </a>
                            @endforeach
                        </div>
                    @endif
                    <div
                        id="mobile-subscription-filters"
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
                                    <p class="text-xs font-semibold text-ink">{{ __('Refine subscriptions') }}</p>
                                    <p class="text-[10px] text-ink-muted">{{ __('Choose a billing status') }}</p>
                                </div>
                            </div>
                            <a href="{{ route('subscriptions.index') }}" class="shrink-0 rounded-lg px-2 py-1.5 text-[11px] font-semibold text-ink-muted transition hover:bg-surface-muted hover:text-primary">{{ __('Reset') }}</a>
                        </div>
                        <label for="status-mobile" class="block text-[10px] font-semibold text-ink-muted">{{ __('Status') }}</label>
                        <select id="status-mobile" name="status" class="field mt-1 h-9 min-h-0 w-full rounded-lg px-2 py-1.5 text-base">
                            <option value="">{{ __('All statuses') }}</option>
                            <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('Active') }}</option>
                            <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('Inactive') }}</option>
                        </select>
                        <div class="mt-2.5 flex items-center gap-2">
                            <button type="submit" x-bind:disabled="submitting" class="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary px-3 text-xs font-semibold text-white shadow-sm transition hover:bg-primary-hover active:bg-primary-active disabled:opacity-60">
                                <x-icon name="check" class="h-3.5 w-3.5" />
                                {{ __('Apply filters') }}
                            </button>
                            <button type="button" @click="filtersOpen = false" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line text-ink-muted transition hover:bg-surface-muted hover:text-ink" aria-label="{{ __('Close filters') }}">
                                <x-icon name="x" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            @if ($subscriptions->isEmpty())
                <div class="p-5">
                    <x-empty-state title="No subscriptions yet" description="Add recurring services to see your monthly cost and upcoming payments.">
                        <x-slot:action>
                            <x-link-button variant="primary" href="{{ route('subscriptions.create') }}"><x-icon name="plus" class="h-4 w-4" />{{ __('Add subscription') }}</x-link-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead class="bg-surface-muted text-left text-xs font-semibold uppercase tracking-wide text-ink-muted">
                            <tr>
                                <th scope="col" class="px-4 py-3">{{ __('Service') }}</th>
                                <th scope="col" class="px-4 py-3">{{ __('Billing') }}</th>
                                <th scope="col" class="px-4 py-3 text-right">{{ __('Price') }}</th>
                                <th scope="col" class="px-4 py-3 text-right">{{ __('Monthly') }}</th>
                                <th scope="col" class="px-4 py-3">{{ __('Next payment') }}</th>
                                <th scope="col" class="px-4 py-3">{{ __('Status') }}</th>
                                <th scope="col" class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line-subtle">
                            @foreach ($subscriptions as $subscription)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-ink">{{ $subscription->name }}</p>
                                        @if ($subscription->category)
                                            <p class="text-xs text-ink-muted">{{ $subscription->category }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-muted">{{ $subscription->billing_cycle->label() }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-ink">{{ Idr::format($subscription->price) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-ink">{{ Idr::format($subscription->monthlyEquivalent()) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="text-ink-muted">{{ $subscription->next_payment_on->locale(app()->getLocale())->translatedFormat('j M Y') }}</span>
                                        @if ($subscription->isDueSoon())
                                            <x-status-badge color="amber" class="ms-1">{{ __('Due soon') }}</x-status-badge>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <x-status-badge :color="$subscription->is_active ? 'green' : 'slate'">{{ __($subscription->is_active ? 'Active' : 'Inactive') }}</x-status-badge>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('subscriptions.edit', $subscription) }}" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-line-subtle bg-accent-soft px-1.5 py-0 text-xs font-semibold text-accent-soft-ink transition hover:opacity-80" aria-label="{{ __('Edit subscription :name', ['name' => $subscription->name]) }}"><x-icon name="pencil" class="h-3.5 w-3.5" />{{ __('Edit') }}</a>
                                            <form method="POST" action="{{ route('subscriptions.destroy', $subscription) }}" x-data="submitForm(@js(__('Delete this subscription?')))" x-on:submit="submit($event)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-danger-line bg-danger-soft px-1.5 py-0 text-xs font-semibold text-danger-soft-ink transition hover:bg-danger-line disabled:opacity-60" x-bind:disabled="submitting" aria-label="{{ __('Delete subscription :name', ['name' => $subscription->name]) }}"><x-icon name="trash-2" class="h-3.5 w-3.5" />{{ __('Delete') }}</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-line-subtle px-4 py-3">
                    {{ $subscriptions->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
