<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Dayflow brings tasks, projects, personal finances, notes, and subscriptions into one personal dashboard.">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        @include('layouts.pwa-head')

        <title>{{ config('app.name', 'Dayflow') }} — Your Life, In Better Flow.</title>

        @include('layouts.theme-init')

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
        <link rel="preload" as="style" href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link rel="stylesheet" href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap"></noscript>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-canvas font-sans text-ink antialiased">
        <div class="flex min-h-screen flex-col">
            <header class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-6 sm:px-6 lg:px-8">
                <a href="{{ url('/') }}" class="flex items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas">
                    <x-application-logo class="h-9 w-9 text-accent" />
                    <span class="text-lg font-semibold tracking-tight">Dayflow</span>
                </a>

                <nav class="flex items-center gap-2" aria-label="{{ __('Account') }}">
                    <x-theme-toggle />
                    @auth
                        <x-link-button variant="primary" href="{{ route('dashboard') }}" icon="layout-dashboard">{{ __('Open dashboard') }}</x-link-button>
                    @else
                        {{-- <x-link-button variant="ghost" href="{{ route('login') }}" icon="log-in">{{ __('Log in') }}</x-link-button>
                        @if (Route::has('register'))
                            <x-link-button variant="primary" href="{{ route('register') }}" icon="arrow-right">{{ __('Get started') }}</x-link-button>
                        @endif --}}
                    @endauth
                </nav>
            </header>

            <main class="mx-auto w-full max-w-6xl flex-1 px-4 pb-20 pt-10 sm:px-6 lg:px-8 lg:pt-16">
                <div class="max-w-2xl">
                    <p class="flex items-center gap-2 text-sm font-semibold uppercase tracking-[0.2em] text-accent">
                        <x-icon name="check-check" class="h-4 w-4" />
                        {{ __('Your Life, In Better Flow.') }}
                    </p>
                    <h1 class="mt-4 text-4xl font-bold leading-tight tracking-tight text-ink sm:text-5xl">
                        {{ __('One calm place for your day, money, notes, and plans.') }}
                    </h1>
                    <p class="mt-5 text-lg leading-relaxed text-ink-muted">
                        {{ __('Dayflow brings your daily activity, finances, notes, projects, and subscriptions into one simple, elegant personal dashboard.') }}
                    </p>

                    <div class="mt-8 flex flex-wrap gap-3">
                        @auth
                            <x-link-button variant="primary" href="{{ route('dashboard') }}">
                                <x-icon name="arrow-right" class="h-4 w-4" />
                                {{ __('Open dashboard') }}
                            </x-link-button>
                        @else
                            <x-link-button variant="primary" href="{{ route('register') }}">
                                <x-icon name="user-round" class="h-4 w-4" />
                                {{ __('Create your account') }}
                            </x-link-button>
                            <x-link-button variant="secondary" href="{{ route('login') }}" icon="log-in">{{ __('Log in') }}</x-link-button>
                        @endauth
                    </div>
                </div>

                <section
                    x-cloak
                    x-data="pwaInstallPrompt()"
                    x-show="installPrompt || showIOSHint || installed || isStandalone"
                    class="mt-8 flex max-w-2xl flex-col gap-4 rounded-2xl border border-line bg-surface p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-5"
                    aria-labelledby="install-dayflow-heading"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-accent-soft text-accent-soft-ink" aria-hidden="true">
                            <x-icon name="download" class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <h2 id="install-dayflow-heading" class="text-sm font-semibold text-ink" x-text="installed || isStandalone ? @js(__('Dayflow is installed on this device.')) : @js(__('Install Dayflow app'))"></h2>
                            <p x-cloak x-show="installPrompt" class="mt-1 text-xs leading-relaxed text-ink-muted">{{ __('Tip: install Dayflow to your Home Screen for a full-screen, app-like experience and more reliable phone notifications.') }}</p>
                            <p x-cloak x-show="showIOSHint" class="mt-1 text-xs leading-relaxed text-ink-muted">{{ __('On iPhone and iPad, open Safari, tap Share, then choose Add to Home Screen.') }}</p>
                            <p x-cloak x-show="installed || isStandalone" class="mt-1 flex items-center gap-1.5 text-xs font-medium text-success">
                                <x-icon name="circle-check" class="h-3.5 w-3.5" />
                                {{ __('Dayflow is installed on this device.') }}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        x-cloak
                        x-show="installPrompt"
                        @click="install()"
                        :disabled="installing"
                        class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-accent px-4 text-xs font-semibold text-white transition hover:bg-accent-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:cursor-wait disabled:opacity-60"
                    >
                        <x-icon name="download" class="h-4 w-4" />
                        {{ __('Install Dayflow app') }}
                    </button>
                </section>

                <section aria-label="{{ __('Dayflow modules') }}" class="mt-16 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach ([
                        ['title' => 'Dashboard', 'icon' => 'layout-dashboard', 'copy' => 'A concise overview of today and what is coming next.'],
                        ['title' => 'Finance', 'icon' => 'wallet', 'copy' => 'Income, expenses, budgets, and clear IDR summaries.'],
                        ['title' => 'Notes', 'icon' => 'book-open', 'copy' => 'Notes with categories, tags, search, and pinned ideas.'],
                        ['title' => 'Projects', 'icon' => 'folder-kanban', 'copy' => 'Projects and a simple To Do, In Progress, and Done board.'],
                        ['title' => 'Subscriptions', 'icon' => 'repeat', 'copy' => 'Recurring services, monthly cost, and due-soon reminders.'],
                    ] as $module)
                        <div class="card p-5">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-accent-soft text-accent-soft-ink" aria-hidden="true">
                                <x-icon :name="$module['icon']" class="h-[18px] w-[18px]" />
                            </span>
                            <h2 class="mt-3 text-sm font-semibold text-ink">{{ __($module['title']) }}</h2>
                            <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ __($module['copy']) }}</p>
                        </div>
                    @endforeach
                </section>
            </main>

            <footer class="mx-auto w-full max-w-6xl px-4 py-5 text-center text-xs text-ink-muted sm:px-6 lg:px-8">
                <p class="text-sm text-brand-200">&copy; {{ date('Y') }} Dayflow | Ilham Hilmi Hilmawan</p>
            </footer>
        </div>
    </body>
</html>
