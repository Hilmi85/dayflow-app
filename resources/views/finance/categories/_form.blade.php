<x-error-summary />

<form method="POST"
      action="{{ $category->exists ? route('finance.categories.update', $category) : route('finance.categories.store') }}"
      class="card max-w-xl space-y-5 p-5 sm:p-6"
      x-data="submitForm()" x-on:submit="submit($event)">
    @csrf
    @if ($category->exists)
        @method('PUT')
    @endif

    <div>
        <x-input-label for="name" value="Name" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $category->name)" maxlength="100" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="type" value="Type" />
        <x-select-input id="type" name="type" class="mt-1 block w-full" required>
            <option value="expense" @selected(old('type', $category->type?->value ?? 'expense') === 'expense')>{{ __('Expense') }}</option>
            <option value="income" @selected(old('type', $category->type?->value ?? 'expense') === 'income')>{{ __('Income') }}</option>
        </x-select-input>
        <x-input-error :messages="$errors->get('type')" class="mt-2" />
    </div>

    <div class="flex items-center gap-3">
        <x-primary-button :icon="$category->exists ? 'check' : 'plus'">{{ __($category->exists ? 'Save changes' : 'Add category') }}</x-primary-button>
        <x-link-button variant="ghost" href="{{ route('finance.categories.index') }}" icon="x">{{ __('Cancel') }}</x-link-button>
    </div>
</form>
