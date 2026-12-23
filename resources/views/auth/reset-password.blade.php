<x-guest-layout>
    <x-slot name="title">Choose a new password · {{ config('app.name') }}</x-slot>

    <div class="mb-6">
        <h2 class="text-xl font-semibold tracking-tight text-ink">{{ __('Choose a new password') }}</h2>
        <p class="mt-1 text-sm text-ink-muted">{{ __('Set a new password for your Dayflow account.') }}</p>
    </div>

    <x-error-summary />

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5" x-data="submitForm()" x-on:submit="submit($event)">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1.5 block w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input id="password_confirmation" class="mt-1.5 block w-full"
                                type="password"
                                name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="w-full" icon="lock">
            {{ __('Reset password') }}
        </x-primary-button>
    </form>
</x-guest-layout>
