@php
    // Only routes that exist are listed so every visible link works.
    $navGroups = [
        [
            'label' => __('Overview'),
            'items' => [
                [
                    'label' => __('Dashboard'),
                    'route' => 'dashboard',
                    'active' => request()->routeIs('dashboard'),
                    'icon' => 'layout-dashboard',
                ],
            ],
        ],
        [
            'label' => __('Workspace'),
            'items' => [
                [
                    'label' => __('Finance'),
                    'route' => 'finance.transactions.index',
                    'active' => request()->routeIs('finance.*'),
                    'icon' => 'wallet',
                ],
                [
                    'label' => __('Projects'),
                    'route' => 'projects.index',
                    'active' => request()->routeIs('projects.*'),
                    'icon' => 'folder-kanban',
                ],
                [
                    'label' => __('Knowledge'),
                    'route' => 'knowledge.notes.index',
                    'active' => request()->routeIs('knowledge.*'),
                    'icon' => 'book-open',
                ],
                [
                    'label' => __('Subscriptions'),
                    'route' => 'subscriptions.index',
                    'active' => request()->routeIs('subscriptions.*'),
                    'icon' => 'repeat',
                ],
            ],
        ],
        [
            'label' => __('Account'),
            'items' => [
                [
                    'label' => __('Profile'),
                    'route' => 'profile.edit',
                    'active' => request()->routeIs('profile.*'),
                    'icon' => 'user-round',
                ],
                [
                    'label' => __('Settings'),
                    'route' => 'settings.edit',
                    'active' => request()->routeIs('settings.*'),
                    'icon' => 'settings',
                ],
            ],
        ],
    ];

    $navGroups = array_values(array_filter(array_map(function (array $group) {
        $group['items'] = array_values(array_filter($group['items'], fn (array $item) => Route::has($item['route'])));

        return $group;
    }, $navGroups), fn (array $group) => $group['items'] !== []));
@endphp

<aside
    id="sidebar"
    class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-line bg-surface transition-transform duration-200 ease-out lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0 shadow-xl' : '-translate-x-full lg:translate-x-0'"
    aria-label="{{ __('Main navigation') }}"
>
    <div class="flex h-16 items-center justify-between border-b border-line px-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface">
            <x-application-logo class="h-9 w-9 text-accent" />
            <span class="text-lg font-semibold tracking-tight text-ink">Dayflow</span>
        </a>

        <button
            type="button"
            class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-surface-muted text-ink-muted transition hover:bg-surface-subtle hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 lg:hidden"
            @click="sidebarOpen = false"
            aria-label="{{ __('Close navigation') }}"
        >
            <x-icon name="x" class="h-5 w-5" />
        </button>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
        @foreach ($navGroups as $group)
            <div>
                <p class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">{{ $group['label'] }}</p>
                <div class="space-y-0.5">
                    @foreach ($group['items'] as $item)
                        @php
                            $tourTarget = match ($item['route']) {
                                'dashboard' => 'nav-dashboard',
                                'finance.transactions.index' => 'nav-finance',
                                'projects.index' => 'nav-projects',
                                'knowledge.notes.index' => 'nav-notes',
                                'subscriptions.index' => 'nav-subscriptions',
                                'profile.edit' => 'nav-profile',
                                default => null,
                            };
                        @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            @click="sidebarOpen = false"
                            @if ($tourTarget) data-tour="{{ $tourTarget }}" @endif
                            @class([
                                'flex min-h-10 items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                                'bg-accent-soft text-accent-soft-ink' => $item['active'],
                                'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! $item['active'],
                            ])
                            @if ($item['active']) aria-current="page" @endif
                        >
                            <x-icon :name="$item['icon']" class="h-[18px] w-[18px]" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <div class="border-t border-line px-5 py-4">
        <p class="flex items-center gap-2 text-xs font-medium text-ink-muted">
            <x-icon name="check-check" class="h-4 w-4" />
            {{ __('Your Life, In Better Flow.') }}
        </p>
    </div>
</aside>
