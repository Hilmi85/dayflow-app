<x-app-layout>
    <x-slot name="title">Profile &amp; settings · {{ config('app.name') }}</x-slot>
    <x-slot name="header">
        <h1 class="truncate text-base font-semibold text-ink">Profile &amp; settings</h1>
    </x-slot>

    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-ink">Profile &amp; settings</h2>
            <p class="mt-1 text-sm text-ink-muted">Manage your account details and password.</p>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <div class="card p-5 sm:p-6">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="card p-5 sm:p-6">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="card border-danger-line p-5 sm:p-6 xl:col-span-2">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
