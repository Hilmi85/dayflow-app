<x-app-layout>
    <x-slot name="title">{{ __('Password assistance') }} · {{ config('app.name') }}</x-slot>
    <x-slot name="header">
        <h1 class="truncate text-base font-semibold text-ink">{{ __('Password assistance') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-6">
        <x-page-header
            :title="__('Password assistance')"
            :description="__('Create a one-time temporary password for a user who cannot access their account.')"
        />

        <x-auth-session-status :status="session('status')" />
        <x-error-summary />

        @if ($temporaryPassword)
            <section class="card border-accent/30 bg-accent-soft p-5 sm:p-6" aria-labelledby="temporary-password-title">
                <h2 id="temporary-password-title" class="text-base font-semibold text-accent-soft-ink">{{ __('Temporary password') }}</h2>
                <p class="mt-1 text-sm text-accent-soft-ink">{{ __('Shown only once. Share it privately, then ask the user to change it immediately.') }}</p>
                <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <code class="min-w-0 flex-1 select-all break-all rounded-xl border border-line bg-surface px-3 py-3 text-sm font-semibold text-ink">{{ $temporaryPassword }}</code>
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink transition hover:bg-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                        x-data="{ copied: false }"
                        @click="navigator.clipboard.writeText(@js($temporaryPassword)).then(() => copied = true)"
                        x-text="copied ? @js(__('Copied')) : @js(__('Copy password'))"
                    >{{ __('Copy password') }}</button>
                </div>
                <p class="mt-3 text-xs text-accent-soft-ink">{{ __('The user must sign in with this password and choose a new one before continuing.') }}</p>
            </section>
        @endif

        <form method="POST" action="{{ route('admin.password-resets.store') }}" class="card space-y-5 p-5 sm:p-6" x-data="submitForm()" x-on:submit="submit($event)">
            @csrf

            <div>
                <x-input-label for="email" :value="__('User email')" />
                <x-text-input id="email" name="email" type="email" class="mt-1.5 block w-full" :value="old('email')" required autocomplete="off" placeholder="user@example.com" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                <p class="mt-2 text-xs text-ink-muted">{{ __('Check that this is the correct account before generating a temporary password.') }}</p>
            </div>

            <x-primary-button type="submit" icon="lock" x-bind:disabled="submitting">{{ __('Generate temporary password') }}</x-primary-button>
        </form>
    </div>
</x-app-layout>
