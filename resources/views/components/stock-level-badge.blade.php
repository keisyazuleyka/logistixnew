@props(['level'])

@php
    $styles = match($level) {
        \App\Models\Item::LEVEL_OUT_OF_STOCK => 'bg-red-50 text-[#DC2626] border-red-200',
        \App\Models\Item::LEVEL_LOW_STOCK => 'bg-amber-50 text-amber-700 border-amber-200',
        default => 'bg-emerald-50 text-[#16A34A] border-emerald-200',
    };
    $dot = match($level) {
        \App\Models\Item::LEVEL_OUT_OF_STOCK => 'bg-[#DC2626]',
        \App\Models\Item::LEVEL_LOW_STOCK => 'bg-[#F59E0B]',
        default => 'bg-[#16A34A]',
    };
@endphp

<span {{ $attributes->merge(['class' => "lx-badge border {$styles}"]) }}>
    <span class="w-1.5 h-1.5 rounded-full {{ $dot }}"></span>
    {{ $level }}
</span>
