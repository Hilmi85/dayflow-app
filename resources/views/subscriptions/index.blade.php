@use('App\Support\Idr')

<x-app-layout>
    <x-slot name="title">Subscriptions · {{ config('app.name') }}</x-slot>

    <x-page-header title="Subscriptions" description="Track recurring services, monthly cost, and upcoming payments.">
        <x-slot:actions>
            <x-link-button variant="primary" href="{{ route('subscriptions.create') }}"><x-icon name="plus" class="h-4 w-4" />Add subscription</x-link-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-6">
        <!-- Summary -->
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="card p-5">
                <p class="text-sm font-medium text-ink-muted">Monthly equivalent</p>
                <p class="mt-2 text-2xl font-semibold tracking-tight text-ink">{{ Idr::format($monthlyTotal) }}</p>
                <p class="mt-2 text-xs text-ink-muted">Active subscriptions, yearly prices divided by 12</p>
            </div>
            <div class="card p-5">
                <p class="text-sm font-medium text-ink-muted">Active subscriptions</p>
                <p class="mt-2 text-2xl font-semibold tracking-tight text-ink">{{ $activeCount }}</p>
                <p class="mt-2 text-xs text-ink-muted">Services currently billed</p>
            </div>
            <div class="card p-5">
                <p class="text-sm font-medium text-ink-muted">Due in the next 7 days</p>
                @if ($dueSoon->isEmpty())
                    <p class="mt-2 text-sm text-ink-muted">Nothing due soon.</p>
                @else
                    <ul class="mt-2 space-y-1">
                        @foreach ($dueSoon as $item)
                            <li class="flex items-center justify-between gap-2 text-sm">
                                <span class="truncate font-medium text-ink">{{ $item->name }}</span>
                                <span class="shrink-0 text-xs text-warning">{{ $item->next_payment_on->format('j M') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <!-- Filters -->
        <form method="GET" action="{{ route('subscriptions.index') }}" x-data="submitForm()" x-on:submit="submit($event)" class="card grid gap-4 p-4 sm:grid-cols-4 lg:items-end">
            <div class="sm:col-span-2">
                <x-input-label for="q" value="Search" />
                <x-text-input id="q" name="q" type="search" class="mt-1 block w-full" :value="$filters['q'] ?? ''" placeholder="Search service or category" />
            </div>
            <div>
                <x-input-label for="status" value="Status" />
                <x-select-input id="status" name="status" class="mt-1 block w-full">
                    <option value="">All</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                </x-select-input>
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-line-subtle pt-3 sm:col-span-4">
                <x-primary-button type="submit" icon="filter">Apply</x-primary-button>
                <x-link-button variant="ghost" href="{{ route('subscriptions.index') }}" icon="rotate-ccw">Reset</x-link-button>
            </div>
        </form>

        <!-- List -->
        <div class="card overflow-hidden">
            @if ($subscriptions->isEmpty())
                <div class="p-5">
                    <x-empty-state title="No subscriptions yet" description="Add recurring services to see your monthly cost and upcoming payments.">
                        <x-slot:action>
                            <x-link-button variant="primary" href="{{ route('subscriptions.create') }}"><x-icon name="plus" class="h-4 w-4" />Add subscription</x-link-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead class="bg-surface-muted text-left text-xs font-semibold uppercase tracking-wide text-ink-muted">
                            <tr>
                                <th scope="col" class="px-4 py-3">Service</th>
                                <th scope="col" class="px-4 py-3">Billing</th>
                                <th scope="col" class="px-4 py-3 text-right">Price</th>
                                <th scope="col" class="px-4 py-3 text-right">Monthly</th>
                                <th scope="col" class="px-4 py-3">Next payment</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3 text-right">Actions</th>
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
                                        <span class="text-ink-muted">{{ $subscription->next_payment_on->format('j M Y') }}</span>
                                        @if ($subscription->isDueSoon())
                                            <x-status-badge color="amber" class="ms-1">Due soon</x-status-badge>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <x-status-badge :color="$subscription->is_active ? 'green' : 'slate'">{{ $subscription->is_active ? 'Active' : 'Inactive' }}</x-status-badge>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('subscriptions.edit', $subscription) }}" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-line-subtle bg-accent-soft px-1.5 py-0 text-xs font-semibold text-accent-soft-ink transition hover:opacity-80" aria-label="Edit subscription {{ $subscription->name }}"><x-icon name="pencil" class="h-3.5 w-3.5" />Edit</a>
                                            <form method="POST" action="{{ route('subscriptions.destroy', $subscription) }}" x-data="submitForm('Delete this subscription?')" x-on:submit="submit($event)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-danger-line bg-danger-soft px-1.5 py-0 text-xs font-semibold text-danger-soft-ink transition hover:bg-danger-line disabled:opacity-60" x-bind:disabled="submitting" aria-label="Delete subscription {{ $subscription->name }}"><x-icon name="trash-2" class="h-3.5 w-3.5" />Delete</button>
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
