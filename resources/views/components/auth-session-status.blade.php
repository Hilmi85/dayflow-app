@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'flex items-start gap-2 text-sm font-medium text-success']) }}>
        <x-icon name="circle-check" class="mt-0.5 h-4 w-4" />
        <span>{{ __($status) }}</span>
    </div>
@endif
