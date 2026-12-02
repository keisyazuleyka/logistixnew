<x-app-layout title="Detail Pengiriman">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#64748B] mb-0.5">
                <a href="{{ route('admin.deliveries.index') }}" class="hover:text-[#2563EB]">Monitoring Pengiriman</a>
                <span>/</span>
                <span class="font-semibold text-[#172033]">{{ $transaction->shipment_reference ?? ('TX-' . $transaction->id) }}</span>
            </div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Detail &amp; Riwayat Pengiriman</h1>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Info Card --}}
            <div class="lx-card p-6 lg:col-span-2 space-y-5">
                <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-4">
                    <div>
                        <p class="text-xs font-mono text-[#64748B]">{{ $transaction->shipment_reference ?? ('TX-' . $transaction->id) }}</p>
                        <h2 class="text-lg font-bold text-[#172033]">{{ $transaction->item->nama_barang ?? '-' }} ({{ $transaction->jumlah }} unit)</h2>
                    </div>
                    <x-delivery-status-badge :status="$transaction->delivery_status" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="lx-label">Disiapkan / Dicatat Oleh</p>
                        <p class="font-semibold text-[#172033]">{{ $transaction->user->full_name ?? 'Sistem' }}</p>
                    </div>
                    <div>
                        <p class="lx-label">Staff Logistic Penanggung Jawab</p>
                        <p class="font-semibold text-[#172033]">{{ $transaction->staffLogistic->full_name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="lx-label">Picker</p>
                        <p class="font-semibold text-[#172033]">{{ $transaction->picker->full_name ?? 'Belum di-pick' }} {{ $transaction->picked_at ? '(' . $transaction->picked_at->format('d/m H:i') . ')' : '' }}</p>
                    </div>
                    <div>
                        <p class="lx-label">Packer</p>
                        <p class="font-semibold text-[#172033]">{{ $transaction->packer->full_name ?? 'Belum di-pack' }} {{ $transaction->packed_at ? '(' . $transaction->packed_at->format('d/m H:i') . ')' : '' }}</p>
                    </div>
                    <div>
                        <p class="lx-label">Nama Petugas Pengirim (Kurir)</p>
                        <p class="font-semibold text-[#172033]">{{ $transaction->delivery_personnel_name ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="lx-label">Tujuan &amp; Tanggal Kirim</p>
                        <p class="font-semibold text-[#172033]">{{ $transaction->destination ?: '-' }} ({{ $transaction->delivery_date ? $transaction->delivery_date->format('d/m/Y') : '-' }})</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="lx-label">Catatan &amp; Bukti Pengiriman</p>
                        <p class="text-xs text-[#172033]">{{ $transaction->delivery_notes ?: '-' }}</p>
                        @if($transaction->proof_of_delivery)
                            <p class="text-xs font-semibold text-[#2563EB] mt-1">Bukti Pengiriman: {{ $transaction->proof_of_delivery }}</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Admin Update Form --}}
            <div class="lx-card p-6">
                <h3 class="text-base font-bold text-[#172033] mb-4">Perbarui Status Pengiriman</h3>
                <form action="{{ route('admin.deliveries.update', $transaction) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="lx-label">Status Pengiriman</label>
                        <select name="delivery_status" class="lx-input" required>
                            @foreach($deliveryStatuses as $ds)
                                <option value="{{ $ds }}" {{ $transaction->delivery_status === $ds ? 'selected' : '' }}>{{ $ds }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="lx-label">Nama Petugas Pengirim</label>
                        <input type="text" name="delivery_personnel_name" class="lx-input" value="{{ $transaction->delivery_personnel_name }}">
                    </div>
                    <div>
                        <label class="lx-label">Catatan</label>
                        <textarea name="delivery_notes" rows="2" class="lx-input">{{ $transaction->delivery_notes }}</textarea>
                    </div>
                    <button type="submit" class="lx-btn-primary w-full">Update Status</button>
                </form>
            </div>
        </div>

        {{-- Chronological Delivery History --}}
        <div class="lx-card p-6">
            <h3 class="text-base font-bold text-[#172033] mb-4">Riwayat Perjalanan Pengiriman</h3>
            <div class="space-y-4">
                @forelse($transaction->deliveryHistories as $h)
                    <div class="flex items-start gap-4 pb-4 border-b border-[#E2E8F0] last:border-0 last:pb-0">
                        <div class="w-2.5 h-2.5 rounded-full bg-[#2563EB] mt-1.5 shrink-0"></div>
                        <div class="flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-delivery-status-badge :status="$h->status" />
                                <span class="text-xs text-[#64748B]">{{ $h->created_at->format('d M Y, H:i') }}</span>
                            </div>
                            <p class="text-sm text-[#172033] mt-1">{{ $h->notes ?: '-' }}</p>
                            <p class="text-xs text-[#64748B] mt-0.5">
                                Diperbarui oleh: {{ $h->updater->full_name ?? 'Sistem' }}
                                @if($h->delivery_personnel_name) • Kurir: {{ $h->delivery_personnel_name }} @endif
                            </p>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-[#64748B]">Belum ada riwayat status pengiriman.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>

