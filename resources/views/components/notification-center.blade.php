<!-- Reminder bell and inbox panel. Reminders are derived from module data; read/dismiss state is stored server-side. -->
@php
    $notificationCenterConfig = [
        'remindersUrl' => route('notifications.reminders'),
        'readUrl' => route('notifications.reminders.read'),
        'readAllUrl' => route('notifications.reminders.read-all'),
        'dismissUrl' => route('notifications.reminders.dismiss'),
        'settingsUrl' => route('settings.edit').'#notifications',
        'messages' => ['loadFailed' => __('Reminders could not be loaded.')],
        'groupLabels' => ['overdue' => __('Overdue'), 'today' => __('Today'), 'upcoming' => __('Upcoming'), 'budget' => __('Budget watch')],
    ];
@endphp

<div
    class="relative"
    x-data="notificationCenter(@js($notificationCenterConfig))"
    @click.outside="open = false"
    @keydown.escape.window="if (open) close()"
>
    <button
        x-ref="trigger"
        type="button"
        @click="toggle()"
        :aria-expanded="open.toString()"
        aria-controls="notification-panel"
        aria-label="{{ __('Notifications and reminders') }}"
        class="relative inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-line bg-surface-muted text-ink-muted transition hover:bg-surface-subtle hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
    >
        <x-icon name="bell" class="h-4 w-4" />
        <span
            x-cloak
            x-show="unreadCount > 0"
            class="absolute -right-1 -top-1 inline-flex min-w-4 items-center justify-center rounded-full bg-danger-solid px-1 text-[10px] font-semibold leading-4 text-white"
            x-text="unreadCount > 9 ? '9+' : unreadCount"
            aria-hidden="true"
        ></span>
    </button>

    <div
        id="notification-panel"
        x-ref="panel"
        x-cloak
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-1 scale-[0.98]"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
        tabindex="-1"
        role="dialog"
        aria-label="{{ __('Reminders') }}"
        class="fixed left-4 right-4 top-[4.5rem] z-50 overflow-hidden rounded-xl border border-line bg-surface shadow-xl focus:outline-none sm:absolute sm:left-auto sm:right-0 sm:top-full sm:mt-2 sm:w-[min(22rem,calc(100vw-2rem))]"
    >
        <p class="sr-only" role="status" x-text="loading ? @js(__('Loading reminders')) : (unreadCount > 0 ? unreadCount + ' ' + @js(__('unread reminders')) : @js(__('No unread reminders')))"></p>

        <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3">
            <div class="flex min-w-0 items-center gap-2">
                <x-icon name="bell" class="h-4 w-4 text-accent" />
                <p class="text-sm font-semibold text-ink">{{ __('Reminders') }}</p>
                <span
                    x-cloak
                    x-show="unreadCount > 0"
                    class="rounded-full bg-accent-soft px-2 py-0.5 text-[10px] font-semibold text-accent-soft-ink"
                    x-text="unreadCount + ' ' + @js(__('new'))"
                ></span>
            </div>
            <button
                type="button"
                @click="markAllRead()"
                :disabled="unreadCount === 0 || actionKey !== null"
                class="inline-flex min-h-7 shrink-0 items-center gap-1 rounded-md px-2 text-xs font-semibold text-accent transition hover:bg-accent-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:cursor-default disabled:opacity-40"
            >
                <x-icon name="check-check" class="h-3.5 w-3.5" />
                {{ __('Mark all read') }}
            </button>
        </div>

        <div class="max-h-[min(26rem,calc(100dvh-12rem))] overflow-y-auto sm:max-h-[min(26rem,calc(100vh-9rem))]">
            <!-- Loading skeleton -->
            <div x-show="loading && reminders.length === 0" class="space-y-3 p-4" aria-hidden="true">
                <div class="flex items-start gap-2.5">
                    <div class="h-8 w-8 shrink-0 animate-pulse rounded-lg bg-surface-subtle"></div>
                    <div class="min-w-0 flex-1 space-y-1.5">
                        <div class="h-3 w-2/3 animate-pulse rounded bg-surface-subtle"></div>
                        <div class="h-2.5 w-full animate-pulse rounded bg-surface-subtle"></div>
                    </div>
                </div>
                <div class="flex items-start gap-2.5">
                    <div class="h-8 w-8 shrink-0 animate-pulse rounded-lg bg-surface-subtle"></div>
                    <div class="min-w-0 flex-1 space-y-1.5">
                        <div class="h-3 w-1/2 animate-pulse rounded bg-surface-subtle"></div>
                        <div class="h-2.5 w-4/5 animate-pulse rounded bg-surface-subtle"></div>
                    </div>
                </div>
            </div>

            <!-- Error state -->
            <div x-show="!loading && error" class="p-5 text-center">
                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-danger-soft text-danger-soft-ink">
                    <x-icon name="triangle-alert" class="h-5 w-5" />
                </span>
                <p class="mt-2 text-xs font-medium text-ink" x-text="error"></p>
                <button
                    type="button"
                    @click="refresh()"
                    class="mt-3 inline-flex min-h-8 items-center gap-1.5 rounded-lg border border-line bg-surface px-3 text-xs font-semibold text-ink transition hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                >
                    <x-icon name="refresh-cw" class="h-3.5 w-3.5" />
                    {{ __('Try again') }}
                </button>
            </div>

            <!-- Empty state -->
            <div x-show="!loading && !error && reminders.length === 0" class="px-5 py-8 text-center">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-success-soft text-success-soft-ink">
                    <x-icon name="circle-check" class="h-5 w-5" />
                </span>
                <p class="mt-3 text-sm font-semibold text-ink">{{ __('You\'re all caught up') }}</p>
                <p class="mx-auto mt-1 max-w-xs text-xs leading-relaxed text-ink-muted">{{ __('New reminders for tasks, renewals, project deadlines, and budgets will appear here.') }}</p>
            </div>

            <!-- Grouped reminders -->
            <div x-show="reminders.length > 0 && !error" class="divide-y divide-line-subtle">
                <template x-for="group in groups" :key="group.key">
                    <section :aria-label="group.label">
                        <p class="bg-surface-muted/70 px-4 py-1.5 text-[10px] font-semibold uppercase tracking-[0.12em] text-ink-muted" x-text="group.label"></p>
                        <ul class="divide-y divide-line-subtle">
                            <template x-for="reminder in group.items" :key="reminder.key">
                                <li class="flex items-start gap-2.5 px-4 py-3 transition" :class="reminder.read ? '' : 'bg-accent-soft/30'">
                                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg" :class="toneClass(reminder.tone)">
                                        <span x-show="reminder.type === 'task'"><x-icon name="list-todo" class="h-4 w-4" /></span>
                                        <span x-show="reminder.type === 'subscription'"><x-icon name="repeat" class="h-4 w-4" /></span>
                                        <span x-show="reminder.type === 'project'"><x-icon name="folder-kanban" class="h-4 w-4" /></span>
                                        <span x-show="reminder.type === 'budget'"><x-icon name="piggy-bank" class="h-4 w-4" /></span>
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start gap-2">
                                            <a
                                                :href="reminder.url"
                                                @click="markRead(reminder)"
                                                class="min-w-0 flex-1 rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                                                :class="reminder.read ? 'text-ink-muted' : 'text-ink'"
                                            >
                                                <span class="block text-xs font-semibold leading-snug" x-text="reminder.title"></span>
                                                <span class="mt-0.5 block text-[11px] leading-snug text-ink-muted" x-text="reminder.message"></span>
                                            </a>
                                            <span x-show="!reminder.read" class="mt-1 h-2 w-2 shrink-0 rounded-full bg-accent" aria-hidden="true"></span>
                                        </div>

                                        <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                            <button
                                                type="button"
                                                x-show="!reminder.read"
                                                @click="markRead(reminder)"
                                                :disabled="actionKey !== null"
                                                class="inline-flex min-h-7 items-center gap-1 rounded-md px-1.5 text-[11px] font-medium text-accent transition hover:bg-accent-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:opacity-50"
                                                :aria-label="@js(__('Mark as read:')) + ' ' + reminder.title"
                                            >
                                                <x-icon name="check" class="h-3 w-3" />
                                                {{ __('Mark read') }}
                                            </button>
                                            <button
                                                type="button"
                                                @click="dismiss(reminder)"
                                                :disabled="actionKey !== null"
                                                class="inline-flex min-h-7 items-center gap-1 rounded-md px-1.5 text-[11px] font-medium text-ink-muted transition hover:bg-surface-muted hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:opacity-50"
                                                :aria-label="@js(__('Dismiss reminder:')) + ' ' + reminder.title"
                                            >
                                                <x-icon name="x" class="h-3 w-3" />
                                                {{ __('Dismiss') }}
                                            </button>
                                        </div>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </section>
                </template>
            </div>

            <div x-show="loading && reminders.length > 0" class="flex items-center justify-center gap-2 border-t border-line-subtle px-4 py-2 text-[11px] text-ink-muted">
                <x-icon name="loader-circle" class="h-3.5 w-3.5 animate-spin" />
                {{ __('Refreshing...') }}
            </div>
        </div>

        <div class="border-t border-line bg-surface-muted/40 px-3 py-1.5">
            <a
                :href="settingsUrl"
                class="flex min-h-8 items-center justify-between gap-2 rounded-lg px-1.5 text-xs font-semibold text-accent transition hover:bg-accent-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
            >
                <span class="inline-flex items-center gap-1.5">
                    <x-icon name="smartphone" class="h-3.5 w-3.5" />
                    {{ __('Notification settings') }}
                </span>
                <x-icon name="arrow-right" class="h-3.5 w-3.5" />
            </a>
        </div>
    </div>
</div>
