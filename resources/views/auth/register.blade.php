<x-guest-layout>
    <x-slot name="title">Create account · {{ config('app.name') }}</x-slot>

    <div class="mb-6">
        <h2 class="text-xl font-semibold tracking-tight text-ink">{{ __('Create your account') }}</h2>
        <p class="mt-1 text-sm text-ink-muted">{{ __('Start bringing your day into better flow.') }}</p>
    </div>

    <x-error-summary />

    <form method="POST" action="{{ route('register') }}" class="space-y-5" x-data="submitForm()" x-on:submit="submit($event)">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="mt-1.5 block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1.5 block w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />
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

        <x-primary-button class="w-full" icon="user-round">
            {{ __('Create account') }}
        </x-primary-button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-muted">
        {{ __('Already registered?') }}
        <a class="inline-flex items-center gap-1 font-medium text-accent hover:text-accent-hover" href="{{ route('login') }}"><x-icon name="log-in" class="h-3.5 w-3.5" />{{ __('Log in') }}</a>
    </p>
</x-guest-layout>
