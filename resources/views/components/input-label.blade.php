@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-semibold text-xs uppercase tracking-wider text-[#64748B]']) }}>
    {{ $value ?? $slot }}
</label>
