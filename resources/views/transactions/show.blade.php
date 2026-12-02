<x-app-layout title="Detail Transaksi">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#64748B] mb-0.5">
                <a href="{{ Auth::user()->isAdmin() ? route('admin.transactions.history') : route('staff.history') }}" class="hover:text-[#2563EB]">Riwayat Transaksi</a>
                <span>/</span>
                <span class="font-semibold text-[#172033]">{{ $transaction->transaction_code }}</span>
            </div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Detail Transaksi {{ $transaction->transaction_code }}</h1>
        </div>
    </x-slot>

    <div class="max-w-4xl space-y-6">
        <div class="lx-card p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
                <div>
                    <span class="font-mono text-sm font-extrabold px-3 py-1 rounded-xl bg-[#142B4A] text-[#38BDF8]">
                        {{ $transaction->transaction_code }}
                    </span>
                    <h2 class="text-xl font-bold text-[#172033] mt-2">{{ $transaction->item->nama_barang ?? 'Produk Terhapus' }}</h2>
                    <p class="text-xs text-[#64748B]">Kode Produk: {{ $transaction->item->kode_barang ?? '-' }} • {{ $transaction->created_at->format('d M Y, H:i:s') }}</p>
                </div>

                <div class="flex items-center gap-2">
                    <span class="lx-badge {{ $transaction->jenis === 'masuk' ? 'bg-emerald-50 text-[#16A34A] border border-emerald-200' : 'bg-red-50 text-[#DC2626] border border-red-200' }}">
                        {{ $transaction->jenis === 'masuk' ? 'INBOUND' : 'OUTBOUND' }}
                    </span>
                    @if($transaction->delivery_status)
                        <x-delivery-status-badge :status="$transaction->delivery_status" />
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                <div>
                    <p class="lx-label">Kuantitas Transaksi</p>
                    <p class="font-extrabold text-lg {{ $transaction->jenis === 'masuk' ? 'text-[#16A34A]' : 'text-[#DC2626]' }}">
                        {{ $transaction->jenis === 'masuk' ? '+' : '-' }}{{ number_format($transaction->jumlah) }} unit
                    </p>
                </div>
                <div>
                    <p class="lx-label">Perubahan Stok</p>
                    @if($transaction->history)
                        <p class="font-bold text-[#172033]">{{ $transaction->history->previous_stock }} → {{ $transaction->history->new_stock }} unit</p>
                    @else
                        <p class="text-[#64748B]">-</p>
                    @endif
                </div>
                <div>
                    <p class="lx-label">Dicatat Oleh</p>
                    <p class="font-semibold text-[#172033]">{{ $transaction->user->full_name ?? 'Sistem' }}</p>
                    <p class="text-xs text-[#64748B] uppercase">{{ $transaction->user->role ?? '-' }}</p>
                </div>

                @if($transaction->supplier)
                    <div>
                        <p class="lx-label">Supplier &amp; Class</p>
                        <p class="font-semibold text-[#172033]">{{ $transaction->supplier->nama_supplier }}</p>
                        <p class="text-xs text-[#2563EB] font-semibold">{{ $transaction->supplier->class_name }}</p>
                    </div>
                @endif

                @if($transaction->kondisi_barang)
                    <div>
                        <p class="lx-label">Kondisi Barang Diterima</p>
                        <p class="font-semibold text-[#172033]">{{ $transaction->kondisi_barang }}</p>
                    </div>
                @endif

                <div>
                    <p class="lx-label">Nama Petugas Pengirim</p>
                    <p class="font-semibold text-[#172033]">{{ $transaction->delivery_personnel_name ?: '-' }}</p>
                </div>

                <div>
                    <p class="lx-label">Perusahaan Kurir / Ekspedisi</p>
                    <p class="font-semibold text-[#172033]">{{ $transaction->delivery_company ?: '-' }}</p>
                </div>

                <div>
                    <p class="lx-label">Kontak Kurir</p>
                    <p class="font-semibold text-[#172033]">{{ $transaction->delivery_contact ?: '-' }}</p>
                </div>

                <div>
                    <p class="lx-label">Referensi Pengiriman</p>
                    <p class="font-mono text-xs font-semibold text-[#172033]">{{ $transaction->shipment_reference ?: '-' }}</p>
                </div>

                @if($transaction->destination)
                    <div>
                        <p class="lx-label">Tujuan Pengiriman</p>
                        <p class="font-semibold text-[#172033]">{{ $transaction->destination }}</p>
                    </div>
                @endif

                <div class="sm:col-span-2 lg:col-span-3">
                    <p class="lx-label">Catatan Transaksi &amp; Pengiriman</p>
                    <p class="text-xs text-[#172033]">{{ $transaction->delivery_notes ?: ($transaction->keterangan ?: '-') }}</p>
                </div>
            </div>
        </div>

        @if($transaction->deliveryHistories->count() > 0)
            <div class="lx-card p-6">
                <h3 class="text-base font-bold text-[#172033] mb-4">Riwayat Status Pengiriman</h3>
                <div class="space-y-4">
                    @foreach($transaction->deliveryHistories as $dh)
                        <div class="flex items-start gap-4 pb-4 border-b border-[#E2E8F0] last:border-0 last:pb-0">
                            <div class="w-2.5 h-2.5 rounded-full bg-[#2563EB] mt-1.5 shrink-0"></div>
                            <div class="flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <x-delivery-status-badge :status="$dh->status" />
                                    <span class="text-xs text-[#64748B]">{{ $dh->created_at->format('d M Y, H:i') }}</span>
                                </div>
                                <p class="text-sm text-[#172033] mt-1">{{ $dh->notes ?: '-' }}</p>
                                <p class="text-xs text-[#64748B] mt-0.5">Oleh: {{ $dh->updater->full_name ?? 'Sistem' }} • Kurir: {{ $dh->delivery_personnel_name ?: '-' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-app-layout>

