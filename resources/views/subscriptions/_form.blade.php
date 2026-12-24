<x-error-summary />

<form method="POST"
      action="{{ $subscription->exists ? route('subscriptions.update', $subscription) : route('subscriptions.store') }}"
      class="card max-w-2xl space-y-5 p-5 sm:p-6"
      x-data="submitForm()" x-on:submit="submit($event)">
    @csrf
    @if ($subscription->exists)
        @method('PUT')
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="name" value="Service name" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $subscription->name)" maxlength="120" placeholder="{{ __('e.g. Music streaming') }}" required />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="category" value="Category (optional)" />
            <x-text-input id="category" name="category" type="text" class="mt-1 block w-full" :value="old('category', $subscription->category)" maxlength="80" placeholder="{{ __('e.g. Entertainment') }}" />
            <x-input-error :messages="$errors->get('category')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="price" value="Price (IDR)" />
            <x-text-input id="price" name="price" type="text" inputmode="decimal" class="mt-1 block w-full" :value="old('price', $subscription->price)" placeholder="54990" required />
            <x-input-error :messages="$errors->get('price')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="billing_cycle" value="Billing cycle" />
            <x-select-input id="billing_cycle" name="billing_cycle" class="mt-1 block w-full" required>
                @foreach ($cycles as $cycle)
                    <option value="{{ $cycle->value }}" @selected(old('billing_cycle', $subscription->billing_cycle?->value ?? 'monthly') === $cycle->value)>{{ $cycle->label() }}</option>
                @endforeach
            </x-select-input>
            <x-input-error :messages="$errors->get('billing_cycle')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="next_payment_on" value="Next payment date" />
            <x-text-input id="next_payment_on" name="next_payment_on" type="date" class="mt-1 block w-full" :value="old('next_payment_on', $subscription->next_payment_on?->format('Y-m-d'))" required />
            <x-input-error :messages="$errors->get('next_payment_on')" class="mt-2" />
        </div>
    </div>

    <div>
        <input type="hidden" name="is_active" value="0">
        <label for="is_active" class="inline-flex items-center gap-2 text-sm text-ink-muted">
            <input id="is_active" type="checkbox" name="is_active" value="1" class="checkbox" @checked(old('is_active', $subscription->is_active ?? true))>
            <span>{{ __('Active subscription (included in monthly totals and reminders)') }}</span>
        </label>
    </div>

    <div class="flex items-center gap-3">
        <x-primary-button :icon="$subscription->exists ? 'check' : 'plus'">{{ __($subscription->exists ? 'Save changes' : 'Save subscription') }}</x-primary-button>
        <x-link-button variant="ghost" href="{{ route('subscriptions.index') }}" icon="x">{{ __('Cancel') }}</x-link-button>
    </div>
</form>
