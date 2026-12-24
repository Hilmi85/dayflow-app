<x-error-summary />

<form method="POST"
      action="{{ $budget->exists ? route('finance.budgets.update', $budget) : route('finance.budgets.store') }}"
      class="card max-w-xl space-y-5 p-5 sm:p-6"
      x-data="submitForm()" x-on:submit="submit($event)">
    @csrf
    @if ($budget->exists)
        @method('PUT')
    @endif

    <div>
        <x-input-label for="finance_category_id" value="Category" />
        <x-select-input id="finance_category_id" name="finance_category_id" class="mt-1 block w-full">
            <option value="">{{ __('All categories (overall budget)') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('finance_category_id', $budget->finance_category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </x-select-input>
        <p class="mt-1 text-xs text-ink-muted">{{ __('Budgets use expense categories. An overall budget compares against all expenses in the month.') }}</p>
        <x-input-error :messages="$errors->get('finance_category_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="period_start" value="Month" />
        <x-text-input id="period_start" name="period_start" type="month" class="mt-1 block w-full" :value="old('period_start', $budget->period_start?->format('Y-m'))" required />
        <x-input-error :messages="$errors->get('period_start')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="amount" value="Monthly limit (IDR)" />
        <x-text-input id="amount" name="amount" type="text" inputmode="decimal" class="mt-1 block w-full" :value="old('amount', $budget->amount)" placeholder="1500000" required />
        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
    </div>

    <div class="flex items-center gap-3">
        <x-primary-button :icon="$budget->exists ? 'check' : 'plus'">{{ __($budget->exists ? 'Save changes' : 'Save budget') }}</x-primary-button>
        <x-link-button variant="ghost" href="{{ route('finance.budgets.index') }}" icon="x">{{ __('Cancel') }}</x-link-button>
    </div>
</form>
