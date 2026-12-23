@props(['icon' => null])

<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-8 items-center justify-center gap-1 rounded-md border border-danger-line bg-danger-soft px-2 py-0 text-sm font-semibold text-danger-soft-ink transition hover:bg-danger-line focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:cursor-not-allowed disabled:opacity-60']) }}>
    @if ($icon)
        <x-icon :name="$icon" class="h-3.5 w-3.5" x-show="typeof submitting === 'undefined' || !submitting" />
    @endif
    <x-icon name="loader-circle" class="h-3.5 w-3.5 animate-spin" x-show="typeof submitting !== 'undefined' && submitting" x-cloak />
    {{ $slot }}
</button>
