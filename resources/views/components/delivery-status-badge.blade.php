@props(['status'])

@php
    $styles = match($status) {
        'Terkirim' => 'bg-emerald-50 text-[#16A34A] border-emerald-200',
        'Dalam Pengiriman' => 'bg-orange-50 text-[#EA580C] border-orange-200',
        'Siap Kirim' => 'bg-amber-50 text-amber-700 border-amber-200',
        'Picking', 'Packing' => 'bg-orange-50 text-[#C2410C] border-orange-200',
        'Gagal / Retur' => 'bg-red-50 text-[#DC2626] border-red-200',
        default => 'bg-slate-100 text-[#64748B] border-slate-200',
    };

    $label = match($status) {
        'Picking' => 'Disiapkan',
        'Packing' => 'Dikemas',
        null, '' => 'Menunggu Disiapkan',
        default => $status,
    };
@endphp

<span {{ $attributes->merge(['class' => "lx-badge border {$styles}"]) }}>
    {{ $label }}
</span>
