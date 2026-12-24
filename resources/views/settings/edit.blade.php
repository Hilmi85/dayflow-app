<x-app-layout>
    <x-slot name="title">Settings · {{ config('app.name') }}</x-slot>
    <x-slot name="header">
        <h1 class="truncate text-base font-semibold text-ink">Settings</h1>
    </x-slot>

    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-ink">Settings</h2>
            <p class="mt-1 text-sm text-ink-muted">Manage your password, reminder notifications, and account.</p>
        </div>

        <div class="space-y-6">
            <div class="card p-5 sm:p-6">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            @include('profile.partials.notification-settings')

            <div class="card border-danger-line p-5 sm:p-6">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
