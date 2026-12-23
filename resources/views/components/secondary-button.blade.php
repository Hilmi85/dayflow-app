@props(['icon' => null])

<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex min-h-8 items-center justify-center gap-1 rounded-md border border-line bg-surface-muted px-2 py-0 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:cursor-not-allowed disabled:opacity-60']) }}>
    @if ($icon)
        <x-icon :name="$icon" class="h-3.5 w-3.5" />
    @endif
    {{ $slot }}
</button>
