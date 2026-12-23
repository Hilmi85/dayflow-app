<x-guest-layout>
    <x-slot name="title">Log in · {{ config('app.name') }}</x-slot>

    <div class="mb-6">
        <h2 class="text-xl font-semibold tracking-tight text-ink">{{ __('Welcome back') }}</h2>
        <p class="mt-1 text-sm text-ink-muted">{{ __('Log in to continue to your Dayflow.') }}</p>
    </div>

    <x-error-summary />

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5" x-data="submitForm()" x-on:submit="submit($event)">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="you@example.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between gap-3">
                <x-input-label for="password" :value="__('Password')" />
                @if (Route::has('password.request'))
                    <a class="inline-flex min-h-7 items-center gap-1 rounded-md bg-surface-muted px-1.5 py-0 text-xs font-semibold text-ink-muted transition hover:bg-surface-subtle hover:text-ink" href="{{ route('password.request') }}">
                        <x-icon name="lock" class="h-3.5 w-3.5" />
                        {{ __('Forgot password?') }}
                    </a>
                @endif
            </div>
            <x-text-input id="password" class="mt-1.5 block w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-ink-muted">
            <input id="remember_me" type="checkbox" class="checkbox" name="remember">
            <span>{{ __('Remember me') }}</span>
        </label>

        <x-primary-button class="w-full" icon="log-in">
            {{ __('Log in') }}
        </x-primary-button>
    </form>

    @if (Route::has('register'))
        <p class="mt-6 text-center text-sm text-ink-muted">
            {{ __('New to Dayflow?') }}
            <a class="inline-flex items-center gap-1 font-medium text-accent hover:text-accent-hover" href="{{ route('register') }}"><x-icon name="user-round" class="h-3.5 w-3.5" />{{ __('Create an account') }}</a>
        </p>
    @endif
</x-guest-layout>
