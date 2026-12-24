@props(['color' => 'slate', 'size' => 'default'])

@php
    $classes = match ($color) {
        'green' => 'bg-success-soft text-success-soft-ink',
        'amber' => 'bg-warning-soft text-warning-soft-ink',
        'red' => 'bg-danger-soft text-danger-soft-ink',
        'brand' => 'bg-accent-soft text-accent-soft-ink',
        default => 'bg-surface-subtle text-ink-muted',
    };
    $sizeClasses = $size === 'compact'
        ? 'gap-0.5 px-1.5 py-0.5 text-[9px] sm:gap-1 sm:px-2.5 sm:text-xs'
        : 'gap-1 px-2.5 py-0.5 text-xs';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex max-w-full items-center rounded-full font-medium {$sizeClasses} {$classes}"]) }}>
    {{ $slot }}
</span>
