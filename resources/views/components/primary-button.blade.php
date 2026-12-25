@props(['icon' => null])

<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn-primary inline-flex min-h-8 items-center justify-center gap-1 rounded-md bg-primary px-2 py-0 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-hover active:bg-primary-active focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:cursor-not-allowed disabled:opacity-60']) }}>
    @if ($icon)
        <x-icon :name="$icon" class="h-3.5 w-3.5" x-show="typeof submitting === 'undefined' || !submitting" />
    @endif
    <x-icon name="loader-circle" class="h-3.5 w-3.5 animate-spin" x-show="typeof submitting !== 'undefined' && submitting" x-cloak />
    {{ $slot }}
</button>
