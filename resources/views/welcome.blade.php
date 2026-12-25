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
        <div class="flex min-h-screen flex-col" x-data="pwaInstallPrompt()">
            <header class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-6 sm:px-6 lg:px-8">
                <a href="{{ url('/') }}" class="flex items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas">
                    <x-application-logo class="h-9 w-9 text-accent" />
                    <span class="text-lg font-semibold tracking-tight">Dayflow</span>
                </a>

                <nav class="flex items-center gap-2" aria-label="{{ __('Account') }}">
                    <x-theme-toggle />
                    <div
                        class="relative"
                        @click.outside="iosHelpOpen = false"
                        @keydown.escape.window="iosHelpOpen = false"
                    >
                        <button
                            type="button"
                            x-cloak
                            x-show="installPrompt || showIOSHint"
                            @click="installPrompt ? install() : iosHelpOpen = !iosHelpOpen"
                            :disabled="installing"
                            aria-label="DOWNLOAD DAYFLOW"
                            aria-controls="ios-install-help"
                            :aria-expanded="(showIOSHint && iosHelpOpen).toString()"
                            title="DOWNLOAD DAYFLOW"
                            class="btn-primary inline-flex h-8 items-center justify-center gap-2 whitespace-nowrap rounded-md bg-primary px-2.5 text-[9px] font-bold tracking-wide text-white shadow-sm transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas disabled:cursor-wait disabled:opacity-60 sm:px-3 sm:text-[10px]"
                        >
                            <x-icon name="download" class="h-4 w-4" />
                            DOWNLOAD DAYFLOW
                        </button>
                        <div
                            id="ios-install-help"
                            x-cloak
                            x-show="showIOSHint && iosHelpOpen"
                            role="status"
                            class="absolute right-0 top-full z-40 mt-2 w-[min(18rem,calc(100vw-2rem))] rounded-xl border border-line bg-surface p-3 text-xs leading-relaxed text-ink-muted shadow-xl"
                        >
                            {{ __('On iPhone and iPad, open Safari, tap Share, then choose Add to Home Screen.') }}
                        </div>
                    </div>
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
                <div class="df-rise max-w-2xl">
                    <p class="inline-flex items-center gap-2 rounded-full border border-accent/20 bg-accent-soft px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-accent-soft-ink shadow-sm">
                        <x-icon name="check-check" class="h-4 w-4" />
                        {{ __('Your Life, In Better Flow.') }}
                    </p>
                    <h1 class="mt-4 text-balance text-4xl font-bold leading-tight tracking-tight text-ink sm:text-5xl">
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

                <section aria-label="{{ __('Dayflow modules') }}" class="df-stagger mt-16 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach ([
                        ['title' => 'Dashboard', 'icon' => 'layout-dashboard', 'copy' => 'A concise overview of today and what is coming next.', 'tone' => 'bg-accent-soft text-accent-soft-ink'],
                        ['title' => 'Finance', 'icon' => 'wallet', 'copy' => 'Income, expenses, budgets, and clear IDR summaries.', 'tone' => 'bg-success-soft text-success-soft-ink'],
                        ['title' => 'Notes', 'icon' => 'book-open', 'copy' => 'Notes with categories, tags, search, and pinned ideas.', 'tone' => 'bg-warning-soft text-warning-soft-ink'],
                        ['title' => 'Projects', 'icon' => 'folder-kanban', 'copy' => 'Projects and a simple To Do, In Progress, and Done board.', 'tone' => 'bg-info-soft text-info-soft-ink'],
                        ['title' => 'Subscriptions', 'icon' => 'repeat', 'copy' => 'Recurring services, monthly cost, and due-soon reminders.', 'tone' => 'bg-violet-soft text-violet-soft-ink'],
                    ] as $module)
                        <div class="card group p-5">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $module['tone'] }} transition-transform duration-200 ease-out group-hover:-translate-y-0.5 group-hover:scale-105" aria-hidden="true">
                                <x-icon :name="$module['icon']" class="h-[18px] w-[18px]" />
                            </span>
                            <h2 class="mt-3 text-sm font-semibold text-ink">{{ __($module['title']) }}</h2>
                            <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ __($module['copy']) }}</p>
                        </div>
                    @endforeach
                </section>
            </main>

            <footer class="mx-auto w-full max-w-6xl px-4 py-5 text-center text-xs text-ink-muted sm:px-6 lg:px-8">
                <p class="text-sm text-ink-muted">&copy; {{ date('Y') }} Dayflow | Ilham Hilmi Hilmawan</p>
            </footer>
        </div>
    </body>
</html>
