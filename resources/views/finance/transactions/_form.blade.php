<x-error-summary />

<form method="POST"
      action="{{ $transaction->exists ? route('finance.transactions.update', $transaction) : route('finance.transactions.store') }}"
      class="card max-w-2xl space-y-5 p-5 sm:p-6"
      x-data="submitForm()" x-on:submit="submit($event)">
    @csrf
    @if ($transaction->exists)
        @method('PUT')
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="type" value="Type" />
            <x-select-input id="type" name="type" class="mt-1 block w-full" required>
                <option value="expense" @selected(old('type', $transaction->type?->value ?? 'expense') === 'expense')>{{ __('Expense') }}</option>
                <option value="income" @selected(old('type', $transaction->type?->value ?? 'expense') === 'income')>{{ __('Income') }}</option>
            </x-select-input>
            <x-input-error :messages="$errors->get('type')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="amount" value="Amount (IDR)" />
            <x-text-input id="amount" name="amount" type="text" inputmode="decimal" class="mt-1 block w-full" :value="old('amount', $transaction->amount)" placeholder="45000" required />
            <x-input-error :messages="$errors->get('amount')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="occurred_on" value="Date" />
            <x-text-input id="occurred_on" name="occurred_on" type="date" class="mt-1 block w-full" :value="old('occurred_on', $transaction->occurred_on?->format('Y-m-d'))" required />
            <x-input-error :messages="$errors->get('occurred_on')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="finance_category_id" value="Category" />
            <x-select-input id="finance_category_id" name="finance_category_id" class="mt-1 block w-full">
                <option value="">{{ __('Uncategorized') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('finance_category_id', $transaction->finance_category_id) === (string) $category->id)>
                        {{ $category->name }} ({{ $category->type->label() }})
                    </option>
                @endforeach
            </x-select-input>
            <p class="mt-1 text-xs text-ink-muted">{{ __('The category type must match the transaction type.') }}</p>
            <x-input-error :messages="$errors->get('finance_category_id')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="description" value="Description (optional)" />
        <x-textarea-input id="description" name="description" rows="3" class="mt-1 block w-full" placeholder="{{ __('What was this for?') }}">{{ old('description', $transaction->description) }}</x-textarea-input>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    <div class="flex items-center gap-3">
        <x-primary-button :icon="$transaction->exists ? 'check' : 'plus'">{{ __($transaction->exists ? 'Save changes' : 'Add transaction') }}</x-primary-button>
        <x-link-button variant="ghost" href="{{ route('finance.transactions.index') }}" icon="x">{{ __('Cancel') }}</x-link-button>
    </div>
</form>
