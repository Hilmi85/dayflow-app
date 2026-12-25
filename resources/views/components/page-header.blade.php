@props(['title', 'description' => null])

<div class="page-header df-rise flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="relative ps-4">
        <span class="page-header-accent absolute inset-y-0.5 start-0 w-1 rounded-full" aria-hidden="true"></span>
        <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ __($title) }}</h1>
        @if ($description)
            <p class="mt-1 text-sm text-ink-muted">{{ __($description) }}</p>
        @endif
    </div>

    @if (isset($actions))
        <div class="flex flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endif
</div>
