<x-guest-layout>
    <x-slot name="title">{{ __('Change temporary password') }} · {{ config('app.name') }}</x-slot>

    <div class="mb-6">
        <h1 class="text-xl font-semibold tracking-tight text-ink">{{ __('Choose your new password') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __('For your security, change the temporary password before continuing to Dayflow.') }}</p>
    </div>

    <x-error-summary />

    <form method="POST" action="{{ route('password.temporary.update') }}" class="space-y-5" x-data="submitForm()" x-on:submit="submit($event)">
        @csrf
        @method('PUT')

        <div>
            <x-input-label for="current_password" :value="__('Current temporary password')" />
            <x-text-input id="current_password" name="current_password" type="password" class="mt-1.5 block w-full" required autocomplete="current-password" autofocus />
            <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('New Password')" />
            <x-text-input id="password" name="password" type="password" class="mt-1.5 block w-full" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1.5 block w-full" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="w-full" icon="lock" x-bind:disabled="submitting">{{ __('Save new password') }}</x-primary-button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-5 text-center">
        @csrf
        <button type="submit" class="text-sm font-medium text-ink-muted underline decoration-line underline-offset-4 hover:text-ink">{{ __('Log out') }}</button>
    </form>
</x-guest-layout>
