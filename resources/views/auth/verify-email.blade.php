<x-guest-layout>
    <x-slot name="title">Verify email · {{ config('app.name') }}</x-slot>

    <div class="mb-6">
        <h2 class="text-xl font-semibold tracking-tight text-ink">{{ __('Verify your email') }}</h2>
        <p class="mt-1 text-sm text-ink-muted">
            {{ __('Thanks for signing up! Before getting started, please verify your email address by clicking the link we just emailed to you. If you did not receive it, we can send another.') }}
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 text-sm font-medium text-success">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}" x-data="submitForm()" x-on:submit="submit($event)">
            @csrf

            <x-primary-button icon="mail">
                {{ __('Resend verification email') }}
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}" x-data="submitForm()" x-on:submit="submit($event)">
            @csrf

            <button type="submit" class="inline-flex min-h-8 items-center gap-1 rounded-md border border-line bg-surface-muted px-2 py-0 text-sm font-medium text-ink-muted transition hover:bg-surface-subtle hover:text-ink">
                <x-icon name="log-out" class="h-4 w-4" />
                {{ __('Log out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
