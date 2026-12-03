<x-app-layout title="Perbarui Pengiriman">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#64748B] mb-0.5">
                <a href="{{ route('staff.deliveries') }}" class="hover:text-[#EA580C]">Daftar Pengiriman</a>
                <span>/</span>
                <span class="font-semibold text-[#1E293B]">{{ $transaction->shipment_reference ?? ('TX-' . $transaction->id) }}</span>
            </div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Perbarui Pengiriman &amp; Bukti Serah Terima</h1>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lx-card p-6 lg:col-span-2 space-y-4">
                <div class="flex items-center justify-between border-b border-orange-100 pb-4">
                    <div>
                        <p class="font-mono text-xs font-bold text-[#EA580C]">{{ $transaction->shipment_reference ?? ('TX-' . $transaction->id) }}</p>
                        <h2 class="text-lg font-bold text-[#1E293B]">{{ $transaction->item->nama_barang ?? '-' }} ({{ $transaction->jumlah }} unit)</h2>
                    </div>
                    <x-delivery-status-badge :status="$transaction->delivery_status" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="lx-label">Tujuan Pengiriman</p>
                        <p class="font-semibold">{{ $transaction->destination ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="lx-label">Tanggal Kirim</p>
                        <p class="font-semibold">{{ $transaction->delivery_date ? $transaction->delivery_date->format('d/m/Y') : '-' }}</p>
                    </div>
                    <div>
                        <p class="lx-label">Dicatat Oleh</p>
                        <p class="font-semibold">{{ $transaction->user->full_name ?? 'Sistem' }}</p>
                    </div>
                    <div>
                        <p class="lx-label">Penyiapan &amp; Pengemasan</p>
                        <p class="text-xs text-[#1E293B]">
                            Disiapkan: {{ $transaction->picker->full_name ?? 'Belum' }} •
                            Dikemas: {{ $transaction->packer->full_name ?? 'Belum' }}
                        </p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="lx-label">Bukti Serah Terima</p>
                        <p class="text-xs font-semibold text-[#EA580C]">{{ $transaction->proof_of_delivery ?: 'Belum diunggah' }}</p>
                    </div>
                </div>
            </div>

            <div class="lx-card p-6">
                <h3 class="text-base font-bold text-[#1E293B] mb-4">Ubah Status Pengiriman</h3>
                <form action="{{ route('staff.deliveries.update', $transaction) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label class="lx-label">Nama Kurir Pengirim</label>
                        <input type="text" name="delivery_personnel_name" class="lx-input" value="{{ old('delivery_personnel_name', $transaction->delivery_personnel_name) }}" required>
                    </div>

                    <div>
                        <label class="lx-label">Status Pengiriman</label>
                        <select name="delivery_status" class="lx-input" required>
                            @foreach($deliveryStatuses as $ds)
                                <option value="{{ $ds }}" {{ $transaction->delivery_status === $ds ? 'selected' : '' }}>{{ $ds === 'Menunggu Picking' ? 'Menunggu Disiapkan' : ($ds === 'Picking' ? 'Disiapkan' : ($ds === 'Packing' ? 'Dikemas' : $ds)) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="lx-label">Catatan Pengiriman</label>
                        <textarea name="delivery_notes" rows="2" class="lx-input">{{ old('delivery_notes', $transaction->delivery_notes) }}</textarea>
                    </div>

                    <div>
                        <label class="lx-label">Keterangan / Nama Penerima</label>
                        <input type="text" name="proof_of_delivery" class="lx-input" value="{{ old('proof_of_delivery', $transaction->proof_of_delivery) }}" placeholder="Contoh: Diterima oleh Budi / Resi #123">
                    </div>

                    <div>
                        <label class="lx-label">Unggah Berkas Bukti (Opsional: JPG/PNG/PDF)</label>
                        <input type="file" name="proof_file" class="text-xs text-[#64748B] w-full">
                    </div>

                    <button type="submit" class="lx-btn-primary w-full">Simpan Perubahan</button>
                </form>
            </div>
        </div>

        <div class="lx-card p-6">
            <h3 class="text-base font-bold text-[#1E293B] mb-4">Riwayat Status Pengiriman</h3>
            <div class="space-y-4">
                @forelse($transaction->deliveryHistories as $h)
                    <div class="flex items-start gap-4 pb-4 border-b border-slate-100 last:border-0 last:pb-0">
                        <div class="w-2.5 h-2.5 rounded-full bg-[#EA580C] mt-1.5 shrink-0"></div>
                        <div class="flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <x-delivery-status-badge :status="$h->status" />
                                <span class="text-xs text-[#64748B]">{{ $h->created_at->translatedFormat('d M Y, H:i') }}</span>
                            </div>
                            <p class="text-sm text-[#1E293B] mt-1">{{ $h->notes ?: '-' }}</p>
                            <p class="text-xs text-[#64748B] mt-0.5">Oleh: {{ $h->updater->full_name ?? 'Sistem' }} • Kurir: {{ $h->delivery_personnel_name ?: '-' }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-[#64748B]">Belum ada riwayat pengiriman.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
