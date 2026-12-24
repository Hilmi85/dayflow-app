<x-app-layout>
    <x-slot name="title">Profile · {{ config('app.name') }}</x-slot>
    <x-slot name="header">
        <h1 class="truncate text-base font-semibold text-ink">{{ __('Profile') }}</h1>
    </x-slot>

    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Profile') }}</h2>
            <p class="mt-1 text-sm text-ink-muted">{{ __('Manage your account\'s profile information and email address.') }}</p>
        </div>

        <div class="card p-5 sm:p-6">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>
    </div>
</x-app-layout>
