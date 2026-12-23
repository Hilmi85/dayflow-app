<x-guest-layout>
    <x-slot name="title">Confirm password · {{ config('app.name') }}</x-slot>

    <div class="mb-6">
        <h2 class="text-xl font-semibold tracking-tight text-ink">{{ __('Confirm your password') }}</h2>
        <p class="mt-1 text-sm text-ink-muted">
            {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
        </p>
    </div>

    <x-error-summary />

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5" x-data="submitForm()" x-on:submit="submit($event)">
        @csrf

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1.5 block w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <x-primary-button class="w-full" icon="lock">
            {{ __('Confirm') }}
        </x-primary-button>
    </form>
</x-guest-layout>
