@props(['color' => 'slate'])

@php
    $classes = match ($color) {
        'green' => 'bg-success-soft text-success-soft-ink',
        'amber' => 'bg-warning-soft text-warning-soft-ink',
        'red' => 'bg-danger-soft text-danger-soft-ink',
        'brand' => 'bg-accent-soft text-accent-soft-ink',
        default => 'bg-surface-subtle text-ink-muted',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium {$classes}"]) }}>
    {{ $slot }}
</span>
