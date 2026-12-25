@props(['href', 'variant' => 'primary', 'icon' => null, 'size' => 'default'])

@php
    $variants = [
        'primary' => 'btn-primary bg-primary text-white shadow-sm hover:bg-primary-hover active:bg-primary-active',
        'secondary' => 'border border-line bg-surface-muted text-ink shadow-sm hover:border-line-strong hover:bg-surface-subtle',
        'ghost' => 'bg-surface-muted text-ink-muted hover:bg-surface-subtle hover:text-ink',
        'danger' => 'border border-danger-line bg-danger-soft text-danger-soft-ink hover:bg-danger-line',
    ];

    $sizes = [
        'default' => 'min-h-8 gap-1 px-2 py-0 text-sm',
        'compact' => 'min-h-7 gap-1 px-1.5 py-0 text-xs',
    ];
@endphp

<a
    href="{{ $href }}"
    {{ $attributes->merge([
        'class' => 'tap-link inline-flex items-center justify-center rounded-md font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface '.($sizes[$size] ?? $sizes['default']).' '.($variants[$variant] ?? $variants['primary']),
    ]) }}
>
    @if ($icon)
        <x-icon :name="$icon" @class(['h-3.5 w-3.5' => $size === 'default', 'h-3 w-3' => $size === 'compact']) />
    @endif
    {{ $slot }}
</a>
