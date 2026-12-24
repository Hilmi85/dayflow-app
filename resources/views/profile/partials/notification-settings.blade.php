@php
    $pushConfigured = filled(config('reminders.webpush.public_key')) && filled(config('reminders.webpush.private_key'));
    $canSendTestNotification = auth()->user()->can('manage-user-password-resets');

    $reminderOptions = [
        ['key' => 'tasks', 'label' => __('Task due dates'), 'help' => __('Overdue tasks and tasks coming due.'), 'icon' => 'list-todo'],
        ['key' => 'subscriptions', 'label' => __('Subscription renewals'), 'help' => __('Active subscriptions due soon, today, or past their payment date.'), 'icon' => 'repeat'],
        ['key' => 'projects', 'label' => __('Project deadlines'), 'help' => __('Active project deadlines that are coming up, today, or overdue.'), 'icon' => 'folder-kanban'],
        ['key' => 'budgets', 'label' => __('Budget alerts'), 'help' => __('Monthly budgets that reach 80% or go over the limit.'), 'icon' => 'piggy-bank'],
    ];

    $notificationSettingsConfig = [
        'pushConfigured' => $pushConfigured,
        'vapidPublicKey' => (string) config('reminders.webpush.public_key'),
        'subscribeUrl' => route('push.subscriptions.store'),
        'subscriptionsUrl' => url('/push/subscriptions'),
        'devices' => $pushSubscriptions->map(fn ($subscription) => $subscription->toDeviceArray())->values()->all(),
        'messages' => [
            'permissionDenied' => __('Notifications are blocked for Dayflow. Allow them in your browser or phone settings and try again.'),
            'permissionNotGranted' => __('Notification permission was not granted.'),
            'enabled' => __('Notifications are on for this device.'),
            'enableFailed' => __('Could not enable notifications on this device. Please try again.'),
            'disabled' => __('Notifications are off for this device.'),
            'disableFailed' => __('Could not turn off notifications on this device.'),
            'removed' => __('Device removed from reminders.'),
            'removeFailed' => __('Could not remove this device.'),
            'refreshFailed' => __('Could not refresh this device subscription.'),
        ],
    ];

    if ($canSendTestNotification) {
        $notificationSettingsConfig['testUrl'] = route('notifications.test');
        $notificationSettingsConfig['messages']['testSent'] = __('Test notification sent.');
        $notificationSettingsConfig['messages']['testFailed'] = __('Could not send a test notification.');
    }

    $upcomingDays = (int) config('reminders.upcoming_days', 3);
@endphp

<div
    id="notifications"
    class="card scroll-mt-20 p-5 sm:p-6"
    x-data="notificationSettings(@js($notificationSettingsConfig))"
>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="max-w-2xl">
            <h2 class="flex items-center gap-2 text-lg font-semibold tracking-tight text-ink">
                <x-icon name="bell" class="h-5 w-5 text-accent" />
                {{ __('Reminders & notifications') }}
            </h2>
            <p class="mt-1 text-sm text-ink-muted">{{ __('Get nudged on your phone about tasks, renewals, project deadlines, and budgets that need attention. Reminders also appear in the bell menu.') }}</p>
        </div>
        <span
            x-cloak
            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold"
            :class="subscribed ? 'bg-success-soft text-success-soft-ink' : 'bg-surface-muted text-ink-muted'"
        >
            <span class="h-1.5 w-1.5 rounded-full" :class="subscribed ? 'bg-success' : 'bg-ink-muted'"></span>
            <span x-text="subscribed ? @js(__('On for this device')) : (supported ? @js(__('Off on this device')) : @js(__('Unavailable on this device')))"></span>
        </span>
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]">
        <div class="rounded-xl border border-line-subtle bg-surface-muted/40 p-4">
            <div class="flex items-center gap-2">
                <x-icon name="smartphone" class="h-4 w-4 text-accent" />
                <h3 class="text-sm font-semibold text-ink">{{ __('Phone & browser notifications') }}</h3>
            </div>
            <p class="mt-1 text-xs leading-relaxed text-ink-muted">{{ __('Enable push notifications on each phone or browser where you want reminders. Notifications arrive even when Dayflow is closed once the scheduled reminder job is running.') }}</p>

            <p x-cloak x-show="!pushConfigured" class="mt-3 rounded-lg border border-warning-line bg-warning-soft px-3 py-2 text-xs leading-relaxed text-warning-soft-ink">
                {{ __('Phone notifications are not ready yet: the server has no Web Push keys configured. In-app reminders still work in the bell menu.') }}
            </p>
            <p x-cloak x-show="pushConfigured && !supported" class="mt-3 rounded-lg border border-warning-line bg-warning-soft px-3 py-2 text-xs leading-relaxed text-warning-soft-ink">
                {{ __('This browser cannot receive push notifications. Use a recent Chrome, Safari, Firefox, or Edge, and make sure Dayflow is opened over HTTPS.') }}
            </p>
            <p x-cloak x-show="pushConfigured && showIOSHint" class="mt-3 rounded-lg border border-warning-line bg-warning-soft px-3 py-2 text-xs leading-relaxed text-warning-soft-ink">
                {{ __('On iPhone and iPad, open Share, add Dayflow to your Home Screen, then enable notifications here (iOS 16.4+).') }}
            </p>

            <div class="mt-3 flex flex-wrap gap-2" x-cloak x-show="pushConfigured && supported">
                <button
                    type="button"
                    @click="enable()"
                    x-show="!subscribed"
                    :disabled="busy"
                    class="inline-flex min-h-9 items-center gap-2 rounded-lg bg-accent px-3 text-xs font-semibold text-white transition hover:bg-accent-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:opacity-60"
                >
                    <x-icon name="bell" class="h-4 w-4" />
                    <span x-text="busy ? @js(__('Enabling...')) : @js(__('Enable on this device'))"></span>
                </button>
                <button
                    type="button"
                    @click="disable()"
                    x-show="subscribed"
                    :disabled="busy"
                    class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-line bg-surface px-3 text-xs font-semibold text-ink transition hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:opacity-60"
                >
                    <x-icon name="bell" class="h-4 w-4" />
                    <span x-text="busy ? @js(__('Working...')) : @js(__('Turn off on this device'))"></span>
                </button>
                @can('manage-user-password-resets')
                    <button
                        type="button"
                        @click="sendTest()"
                        :disabled="testing || devices.length === 0"
                        class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-line bg-surface px-3 text-xs font-semibold text-ink transition hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:cursor-default disabled:opacity-50"
                    >
                        <x-icon name="send" class="h-3.5 w-3.5" />
                        <span x-text="testing ? @js(__('Sending...')) : @js(__('Send test'))"></span>
                    </button>
                @endcan
            </div>

            <div class="mt-3 space-y-1" aria-live="polite">
                <p x-cloak x-show="message" class="flex items-start gap-1.5 text-xs font-medium text-success">
                    <x-icon name="circle-check" class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                    <span x-text="message"></span>
                </p>
                <p x-cloak x-show="error" class="flex items-start gap-1.5 text-xs font-medium text-danger">
                    <x-icon name="triangle-alert" class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                    <span x-text="error"></span>
                </p>
                <p x-cloak x-show="permission === 'denied' && !error" class="text-xs leading-relaxed text-ink-muted">{{ __('Notifications are blocked for this site. Allow them in your browser or phone settings, then try again.') }}</p>
            </div>

            <div class="mt-4 border-t border-line-subtle pt-3">
                <button
                    type="button"
                    x-cloak
                    x-show="installPrompt"
                    @click="install()"
                    class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-line bg-surface px-3 text-xs font-semibold text-ink transition hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
                >
                    <x-icon name="download" class="h-3.5 w-3.5" />
                    {{ __('Install Dayflow app') }}
                </button>
                <p x-cloak x-show="installed || isStandalone" class="flex items-center gap-1.5 text-xs font-medium text-success">
                    <x-icon name="circle-check" class="h-3.5 w-3.5" />
                    {{ __('Dayflow is installed on this device.') }}
                </p>
                <p class="text-[11px] leading-relaxed text-ink-muted">{{ __('Tip: install Dayflow to your Home Screen for a full-screen, app-like experience and more reliable phone notifications.') }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-line-subtle bg-surface-muted/40 p-4">
            <div class="flex items-center gap-2">
                <x-icon name="smartphone" class="h-4 w-4 text-accent" />
                <h3 class="text-sm font-semibold text-ink">{{ __('Subscribed devices') }}</h3>
            </div>
            <p class="mt-1 text-xs text-ink-muted">{{ __('These phones and browsers receive push reminders.') }}</p>

            <ul class="mt-3 space-y-2" x-show="devices.length > 0">
                <template x-for="device in devices" :key="device.id">
                    <li class="flex items-center justify-between gap-2 rounded-lg border border-line-subtle bg-surface px-3 py-2">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-ink" x-text="device.device_name"></p>
                            <p class="text-[11px] text-ink-muted">{{ __('Added') }} <span x-text="formatDate(device.created_at)"></span></p>
                        </div>
                        <button
                            type="button"
                            @click="removeDevice(device)"
                            :disabled="busy"
                            class="inline-flex min-h-8 shrink-0 items-center gap-1 rounded-md border border-danger-line bg-danger-soft px-2 text-[11px] font-semibold text-danger-soft-ink transition hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:opacity-50"
                            :aria-label="@js(__('Remove device:')) + ' ' + device.device_name"
                        >
                            <x-icon name="trash-2" class="h-3.5 w-3.5" />
                            {{ __('Remove') }}
                        </button>
                    </li>
                </template>
            </ul>

            <p x-cloak x-show="devices.length === 0" class="mt-3 rounded-lg border border-dashed border-line px-3 py-5 text-center text-xs leading-relaxed text-ink-muted">
                {{ __('No devices subscribed yet. Enable notifications on your phone to add it here.') }}
            </p>
        </div>
    </div>

    <form
        method="POST"
        action="{{ route('notifications.preferences.update') }}"
        class="mt-6 border-t border-line-subtle pt-5"
        x-data="submitForm()"
        x-on:submit="submit($event)"
    >
        @csrf
        @method('PATCH')

        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-semibold text-ink">{{ __('What should remind me?') }}</h3>
                <p class="mt-0.5 text-xs text-ink-muted">{{ __('Applies to the bell menu and phone notifications.') }}</p>
            </div>
            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                <input type="hidden" name="enabled" value="0">
                <input type="checkbox" name="enabled" value="1" class="checkbox" @checked($notificationPreferences['enabled'])>
                {{ __('Reminders on') }}
            </label>
        </div>

        <div class="mt-3 grid gap-2 sm:grid-cols-2">
            @foreach ($reminderOptions as $option)
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line-subtle bg-surface-muted/40 p-3 transition hover:bg-surface-subtle">
                    <input type="hidden" name="{{ $option['key'] }}" value="0">
                    <input type="checkbox" name="{{ $option['key'] }}" value="1" class="checkbox mt-0.5" @checked($notificationPreferences[$option['key']])>
                    <span class="flex min-w-0 items-start gap-2.5">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-accent-soft text-accent-soft-ink">
                            <x-icon :name="$option['icon']" class="h-3.5 w-3.5" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-xs font-semibold text-ink">{{ $option['label'] }}</span>
                            <span class="mt-0.5 block text-[11px] leading-snug text-ink-muted">{{ $option['help'] }}</span>
                        </span>
                    </span>
                </label>
            @endforeach
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <p class="max-w-xl text-[11px] leading-relaxed text-ink-muted">{{ __('Upcoming items are flagged :count day ahead.', ['count' => $upcomingDays]) }} {{ __('The scheduled reminder job sends new alerts to your subscribed devices.') }}</p>
            <x-primary-button type="submit" icon="check">{{ __('Save preferences') }}</x-primary-button>
        </div>
    </form>
</div>
