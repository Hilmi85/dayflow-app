<x-app-layout>
    <x-slot name="title">Categories · Finance · {{ config('app.name') }}</x-slot>

    <x-page-header title="Finance categories" description="Organize income and expense categories.">
        <x-slot:actions>
            <x-link-button variant="secondary" href="{{ route('finance.transactions.index') }}" icon="receipt-text">{{ __('Transactions') }}</x-link-button>
            <x-link-button variant="primary" href="{{ route('finance.categories.create') }}"><x-icon name="plus" class="h-4 w-4" />{{ __('Add category') }}</x-link-button>
        </x-slot:actions>
    </x-page-header>

    <div class="card mt-6 overflow-hidden">
        @if ($categories->isEmpty())
            <div class="p-5">
                <x-empty-state title="No categories yet" description="Create categories such as Salary, Food, or Transport to organize transactions.">
                    <x-slot:action>
                        <x-link-button variant="primary" href="{{ route('finance.categories.create') }}"><x-icon name="plus" class="h-4 w-4" />{{ __('Add category') }}</x-link-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-sm">
                    <thead class="bg-surface-muted text-left text-xs font-semibold uppercase tracking-wide text-ink-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">{{ __('Name') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Type') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Transactions') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-subtle">
                        @foreach ($categories as $category)
                            <tr>
                                <td class="px-4 py-3 font-medium text-ink">{{ $category->name }}</td>
                                <td class="px-4 py-3">
                                    <x-status-badge :color="$category->type->value === 'income' ? 'green' : 'red'">{{ $category->type->label() }}</x-status-badge>
                                </td>
                                <td class="px-4 py-3 text-right text-ink-muted">{{ $category->transactions_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('finance.categories.edit', $category) }}" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-line-subtle bg-accent-soft px-1.5 py-0 text-xs font-semibold text-accent-soft-ink transition hover:opacity-80" aria-label="{{ __('Edit category :name', ['name' => $category->name]) }}"><x-icon name="pencil" class="h-3.5 w-3.5" />{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('finance.categories.destroy', $category) }}" x-data="submitForm(@js(__('Delete this category? Transactions will become uncategorized.')))" x-on:submit="submit($event)">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-danger-line bg-danger-soft px-1.5 py-0 text-xs font-semibold text-danger-soft-ink transition hover:bg-danger-line disabled:opacity-60" x-bind:disabled="submitting" aria-label="{{ __('Delete category :name', ['name' => $category->name]) }}"><x-icon name="trash-2" class="h-3.5 w-3.5" />{{ __('Delete') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-app-layout>
