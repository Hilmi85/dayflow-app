<x-app-layout>
    <x-slot name="title">{{ __('Settings') }} · {{ config('app.name') }}</x-slot>
    <x-slot name="header">
        <h1 class="truncate text-base font-semibold text-ink">{{ __('Settings') }}</h1>
    </x-slot>

    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Settings') }}</h2>
            <p class="mt-1 text-sm text-ink-muted">{{ __('Manage your password, reminder notifications, and account.') }}</p>
        </div>

        @if ($user->must_change_password)
            <div role="status" class="flex items-start gap-3 rounded-xl border border-accent/30 bg-accent-soft px-4 py-3 text-sm text-accent-soft-ink">
                <x-icon name="lock" class="mt-0.5 h-[18px] w-[18px] shrink-0" />
                <div>
                    <p class="font-semibold">{{ __('Change your temporary password') }}</p>
                    <p class="mt-1">{{ __('Enter the temporary password from your administrator as the current password, then choose and confirm a new password to continue.') }}</p>
                </div>
            </div>
        @endif

        <div class="space-y-6">
            <section id="update-password" @class([
                'card scroll-mt-24 p-5 sm:p-6',
                'border-accent/40 ring-1 ring-accent/20' => $user->must_change_password,
            ])>
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </section>

            <section class="card p-5 sm:p-6" aria-labelledby="language-settings-title">
                <div class="max-w-xl">
                    <h2 id="language-settings-title" class="text-base font-semibold text-ink">{{ __('Language') }}</h2>
                    <p class="mt-1 text-sm text-ink-muted">{{ __('Choose the language used across Dayflow.') }}</p>

                    <form method="POST" action="{{ route('settings.language.update') }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end" x-data="submitForm()" x-on:submit="submit($event)">
                        @csrf
                        @method('PATCH')
                        <div class="min-w-0 flex-1">
                            <x-input-label for="locale" :value="__('App language')" />
                            <x-select-input id="locale" name="locale" class="mt-1 block w-full">
                                <option value="en" @selected($locale === 'en')>{{ __('English') }}</option>
                                <option value="id" @selected($locale === 'id')>{{ __('Bahasa Indonesia') }}</option>
                            </x-select-input>
                        </div>
                        <x-primary-button type="submit" icon="check" x-bind:disabled="submitting">{{ __('Save language') }}</x-primary-button>
                    </form>
                </div>
            </section>

            @can('manage-user-password-resets')
                @if (! $user->must_change_password)
                    <section class="card p-5 sm:p-6" aria-labelledby="password-assistance-title">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="max-w-xl">
                                <h2 id="password-assistance-title" class="text-base font-semibold text-ink">{{ __('Password assistance') }}</h2>
                                <p class="mt-1 text-sm text-ink-muted">{{ __('Create a one-time temporary password for a user who cannot access their account.') }}</p>
                            </div>
                            <x-link-button variant="secondary" :href="route('admin.password-resets.create')" icon="lock">{{ __('Manage password requests') }}</x-link-button>
                        </div>
                    </section>
                @endif
            @endcan

            @include('profile.partials.notification-settings')

            <div class="card border-danger-line p-5 sm:p-6">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
