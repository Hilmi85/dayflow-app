<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="Manage tasks, projects, personal finances, notes, and subscriptions in your Dayflow dashboard.">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        @include('layouts.pwa-head')

            <title>{{ $title ?? config('app.name', 'Dayflow') }}</title>

        @include('layouts.theme-init')

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
        <link rel="preload" as="style" href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link rel="stylesheet" href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap"></noscript>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="min-h-screen bg-canvas font-sans text-ink antialiased"
        x-data="{ sidebarOpen: false }"
        @keydown.escape.window="sidebarOpen = false"
        @dayflow:sidebar-open.window="sidebarOpen = true"
        @dayflow:sidebar-close.window="sidebarOpen = false"
    >
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[70] focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-accent focus:shadow-lg">
            Skip to content
        </a>

        <!-- Mobile sidebar overlay -->
        <div
            x-cloak
            x-show="sidebarOpen"
            x-transition.opacity
            class="fixed inset-0 z-50 bg-slate-950/50 backdrop-blur-sm lg:hidden"
            @click="sidebarOpen = false"
            aria-hidden="true"
        ></div>

        <!-- Sidebar -->
        @include('layouts.navigation')

        <div class="lg:pl-64">
            <!-- Topbar -->
            <header class="app-topbar sticky top-0 z-40 flex min-h-16 items-center gap-3 border-b border-line bg-surface/80 px-4 py-2 backdrop-blur-xl sm:px-6 lg:px-8">
                <button
                    type="button"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-muted text-ink-muted transition hover:bg-surface-subtle hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface lg:hidden"
                    @click="sidebarOpen = true"
            aria-label="{{ __('Open navigation') }}"
                    aria-controls="sidebar"
                    aria-expanded="false"
                    x-bind:aria-expanded="sidebarOpen.toString()"
                >
                    <x-icon name="menu" class="h-5 w-5" />
                </button>

                @php($navbarNow = now('Asia/Jakarta'))
                <div class="flex min-w-0 flex-1 flex-wrap items-center gap-1.5">
                    <p class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-accent-soft px-2.5 py-0.5 text-[10px] font-semibold text-accent-soft-ink sm:text-[11px]">
                        <x-icon name="calendar" class="h-3 w-3" />
                        <time class="sm:hidden" datetime="{{ $navbarNow->toDateString() }}">{{ $navbarNow->locale(app()->getLocale())->translatedFormat('D, j M') }}</time>
                        <time class="hidden sm:inline" datetime="{{ $navbarNow->toDateString() }}">{{ $navbarNow->locale(app()->getLocale())->translatedFormat('l, j F Y') }}</time>
                    </p>
                    <p class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border border-line bg-surface-muted px-2.5 py-0.5 text-[10px] font-semibold text-ink-muted sm:text-[11px]">
                        <x-icon name="clock" class="h-3 w-3" />
                        <time
                            datetime="{{ $navbarNow->toIso8601String() }}"
                            aria-label="{{ __('Current time in Jakarta') }}"
                            x-data="{
                                time: @js($navbarNow->format('H:i')),
                                init() {
                                    this.updateTime();
                                    setInterval(() => this.updateTime(), 30000);
                                },
                                updateTime() {
                                    this.time = new Date().toLocaleTimeString('en-GB', {
                                        timeZone: 'Asia/Jakarta',
                                        hour: '2-digit',
                                        minute: '2-digit',
                                        hourCycle: 'h23',
                                    });
                                },
                            }"
                            x-text="time + ' WIB'"
                        >{{ $navbarNow->format('H:i') }} WIB</time>
                    </p>
                </div>

                <x-notification-center />

                <span class="hidden sm:inline-flex">
                    <x-theme-toggle />
                </span>

                <x-dropdown align="right" width="64" contentClasses="py-1">
                    <x-slot name="trigger">
                        <button
                            type="button"
                            class="group flex items-center gap-2.5 text-start transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
                            aria-label="{{ __('Account menu') }}"
                            aria-haspopup="menu"
                            :aria-expanded="open"
                        >
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-accent-soft text-sm font-semibold text-accent-soft-ink ring-1 ring-accent/25 transition-transform duration-200 group-hover:scale-105">
                                {{ Auth::user()->initials() }}
                            </span>
                            <span class="hidden min-w-0 flex-col sm:flex">
                                <span class="truncate text-sm font-medium leading-tight text-ink">{{ Auth::user()->name }}</span>
                                <span class="truncate text-xs leading-tight text-ink-muted">{{ Auth::user()->email }}</span>
                            </span>
                            <x-icon name="chevron-down" class="h-4 w-4 text-ink-muted" />
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')" class="gap-2.5">
                            <x-icon name="user-round" class="h-4 w-4" />
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <x-dropdown-link :href="route('settings.edit')" class="gap-2.5">
                            <x-icon name="settings" class="h-4 w-4" />
                            {{ __('Settings') }}
                        </x-dropdown-link>

                        <!-- Mobile theme toggle, grouped here to keep the topbar uncluttered. -->
                        <button
                            type="button"
                            x-data="themeToggle"
                            @click="toggle()"
                            class="flex min-h-10 w-full items-center gap-2.5 px-4 py-2 text-start text-sm leading-5 text-ink transition hover:bg-surface-muted focus:bg-surface-muted focus:outline-none sm:hidden"
                            aria-label="{{ __('Toggle color theme') }}"
                            :title="dark ? @js(__('Switch to light mode')) : @js(__('Switch to dark mode'))"
                        >
                            <span class="relative flex h-4 w-4 items-center justify-center" aria-hidden="true">
                                <x-icon name="sun" class="absolute h-4 w-4 rotate-0 scale-100 opacity-100 transition-all duration-300 ease-out dark:-rotate-90 dark:scale-0 dark:opacity-0" />
                                <x-icon name="moon" class="absolute h-4 w-4 rotate-90 scale-0 opacity-0 transition-all duration-300 ease-out dark:rotate-0 dark:scale-100 dark:opacity-100" />
                            </span>
                            <span x-text="dark ? @js(__('Switch to light mode')) : @js(__('Switch to dark mode'))">{{ __('Switch theme') }}</span>
                        </button>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    class="gap-2.5"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                <x-icon name="log-out" class="h-4 w-4" />
                                {{ __('Log out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </header>

            <!-- Page Content -->
            <main id="main-content" class="app-main mx-auto w-full max-w-7xl px-4 pb-24 pt-5 sm:px-6 sm:pb-24 sm:pt-6 lg:px-8 lg:py-8">
                {{ $slot }}
            </main>

            <footer class="mx-auto w-full max-w-7xl px-4 pb-24 text-center text-xs text-ink-muted sm:px-6 sm:pb-24 lg:px-8 lg:pb-6">
                <p class="text-sm text-ink-muted">&copy; {{ date('Y') }} Dayflow | Ilham Hilmi Hilmawan</p>
            </footer>
        </div>

        <!-- Primary mobile navigation -->
        <nav class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-surface/95 px-1 pt-1.5 shadow-[0_-6px_20px_rgb(15_23_42_/_0.06)] backdrop-blur-lg lg:hidden" style="padding-bottom: max(0.5rem, env(safe-area-inset-bottom))" aria-label="{{ __('Primary mobile navigation') }}">
            <div class="mx-auto flex max-w-lg items-stretch justify-around gap-1">
                @foreach ([
                    ['label' => __('Home'), 'route' => 'dashboard', 'icon' => 'layout-dashboard', 'active' => request()->routeIs('dashboard')],
                    ['label' => __('Finance'), 'route' => 'finance.transactions.index', 'icon' => 'wallet', 'active' => request()->routeIs('finance.*')],
                    ['label' => __('Projects'), 'route' => 'projects.index', 'icon' => 'folder-kanban', 'active' => request()->routeIs('projects.*')],
                    ['label' => __('Notes'), 'route' => 'knowledge.notes.index', 'icon' => 'book-open', 'active' => request()->routeIs('knowledge.*')],
                    ['label' => __('Subscriptions short'), 'route' => 'subscriptions.index', 'icon' => 'repeat', 'active' => request()->routeIs('subscriptions.*')],
                ] as $item)
                    @if (Route::has($item['route']))
                        <a
                            href="{{ route($item['route']) }}"
                            @class([
                                'mobile-nav-item group flex min-h-12 min-w-0 flex-1 flex-col items-center justify-center gap-0.5 rounded-xl px-0.5 text-[9px] font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 sm:text-[10px]',
                                'mobile-nav-active' => $item['active'],
                                'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! $item['active'],
                            ])
                            @if ($item['active']) aria-current="page" @endif
                        >
                            <x-icon :name="$item['icon']" class="h-[18px] w-[18px] transition-transform duration-200 group-hover:-translate-y-0.5" />
                            <span class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </nav>

        <x-flash />
    </body>
</html>
