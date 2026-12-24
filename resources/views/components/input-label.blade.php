@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-sm font-medium text-ink']) }}>
    {{ isset($value) ? __($value) : $slot }}
</label>
