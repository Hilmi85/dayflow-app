@props(['title', 'description' => null, 'icon' => 'inbox'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-xl border border-dashed border-line-strong bg-surface-muted/40 px-6 py-10 text-center']) }}>
    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-surface-subtle text-ink-muted">
        <x-icon :name="$icon" class="h-5 w-5" />
    </span>
    <p class="mt-3 text-sm font-medium text-ink">{{ __($title) }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-ink-muted">{{ __($description) }}</p>
    @endif
    @if (isset($action))
        <div class="mt-4">
            {{ $action }}
        </div>
    @endif
</div>
