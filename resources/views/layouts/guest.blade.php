<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="Sign in to Dayflow to manage tasks, projects, personal finances, notes, and subscriptions.">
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
    <body class="min-h-screen bg-canvas font-sans text-ink antialiased">
        <div class="min-h-screen lg:grid lg:grid-cols-2">
            <!-- Brand panel -->
            <aside class="auth-brand-panel relative hidden overflow-hidden border-r border-white/10 p-12 text-white lg:flex lg:flex-col lg:justify-between">
                <div class="df-rise flex items-center gap-3">
                    <x-application-logo class="h-10 w-10 text-white/25" />
                    <span class="text-lg font-semibold tracking-tight">Dayflow</span>
                </div>

                <div class="df-rise max-w-md" style="animation-delay: 80ms">
                    <p class="text-sm font-medium uppercase tracking-[0.2em] text-brand-200">{{ __('Your Life, In Better Flow.') }}</p>
                    <h1 class="mt-4 text-balance text-4xl font-semibold leading-tight tracking-tight">
                        {{ __('One calm place for your day, money, notes, and plans.') }}
                    </h1>
                    <p class="mt-4 text-base leading-relaxed text-brand-100">
                        Track what matters, skip the noise, and keep everything in one clear view.
                    </p>
                </div>

                <p class="df-rise text-sm text-brand-200" style="animation-delay: 140ms">&copy; {{ date('Y') }} Dayflow | Ilham Hilmi Hilmawan</p>
            </aside>

            <!-- Form panel -->
            <main class="relative flex min-h-screen items-center justify-center px-4 py-10 sm:px-8">
                <div class="absolute end-4 top-4 sm:end-6 sm:top-6">
                    <x-theme-toggle />
                </div>

                <div class="w-full max-w-md">
                    <div class="mb-8 flex items-center justify-center gap-3 lg:hidden">
                        <x-application-logo class="h-10 w-10 text-accent" />
                        <span class="text-lg font-semibold tracking-tight">Dayflow</span>
                    </div>

                    <div class="card df-rise p-6 sm:p-8">
                        {{ $slot }}
                    </div>

                    <p class="mt-6 text-center text-xs text-ink-muted">{{ __('Your Life, In Better Flow.') }}</p>
                    <div class="mt-2 flex justify-center lg:hidden">
                        <p class="text-sm text-ink-muted">&copy; {{ date('Y') }} Dayflow | Ilham Hilmi Hilmawan</p>
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>
