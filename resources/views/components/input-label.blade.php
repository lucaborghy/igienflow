@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-sm font-medium text-night-700']) }}>
    {{ $value ?? $slot }}
</label>
