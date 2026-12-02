@props(['status'])

@php
    $styles = match($status) {
        'Terkirim' => 'bg-emerald-50 text-[#16A34A] border-emerald-200',
        'Dalam Pengiriman' => 'bg-blue-50 text-[#2563EB] border-blue-200',
        'Siap Kirim' => 'bg-sky-50 text-[#0284C7] border-sky-200',
        'Picking', 'Packing' => 'bg-amber-50 text-amber-700 border-amber-200',
        'Gagal / Retur' => 'bg-red-50 text-[#DC2626] border-red-200',
        default => 'bg-slate-100 text-[#64748B] border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "lx-badge border {$styles}"]) }}>
    {{ $status ?? 'Menunggu Picking' }}
</span>

