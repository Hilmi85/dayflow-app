<x-guest-layout>
    <x-slot name="title">Reset password · {{ config('app.name') }}</x-slot>

    <div class="mb-6">
        <h2 class="text-xl font-semibold tracking-tight text-ink">{{ __('Reset your password') }}</h2>
        <p class="mt-1 text-sm text-ink-muted">
            {{ __('Enter your email address and we will send you a link to choose a new password.') }}
        </p>
    </div>

    <x-error-summary />

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5" x-data="submitForm()" x-on:submit="submit($event)">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <x-primary-button class="w-full" icon="mail">
            {{ __('Email password reset link') }}
        </x-primary-button>
    </form>

    <p class="mt-6 text-center text-sm">
        <a class="inline-flex items-center gap-1 font-medium text-accent hover:text-accent-hover" href="{{ route('login') }}"><x-icon name="arrow-left" class="h-3.5 w-3.5" />{{ __('Back to log in') }}</a>
    </p>
</x-guest-layout>
