<x-app-layout title="Input Stok Keluar">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#142B4A]">Input Stok Keluar</h1>
            <p class="text-xs text-slate-500 hidden sm:block">Catat pengeluaran barang keluar. Kode OUT-YYYYMMDD-XXX dan riwayat dibuat otomatis.</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('staff.items') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Cek Stok Barang</a>
        <a href="{{ route('staff.daily-report') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Laporan Harian</a>
    </x-slot>

    <div class="space-y-5">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <ul class="list-disc list-inside text-xs">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div x-data="{ showExtra: false }" class="lx-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5 pb-4 border-b border-slate-200">
                <div>
                    <h2 class="text-base font-bold text-[#142B4A]">Formulir Barang Keluar</h2>
                    <p class="text-xs text-slate-500">Kode transaksi otomatis: <span class="font-mono font-semibold text-[#142B4A]">{{ $nextOutboundCode }}</span></p>
                </div>
                <button type="button" @click="showExtra = !showExtra" class="text-xs font-semibold text-[#EA580C] hover:underline">
                    <span x-text="showExtra ? 'Sembunyikan Detail Tambahan' : '+ Detail Ekspedisi &amp; Catatan (Opsional)'"></span>
                </button>
            </div>

            <form action="{{ route('staff.outgoing.store') }}" method="POST" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                    <div class="lg:col-span-2">
                        <label for="out_item" class="lx-label">Pilih Barang</label>
                        <select id="out_item" name="item_id" class="lx-input" required>
                            <option value="" disabled {{ old('item_id', $preselectedItemId) ? '' : 'selected' }}>Pilih Barang...</option>
                            @foreach($items as $item)
                                <option value="{{ $item->id }}" {{ (string) old('item_id', $preselectedItemId) === (string) $item->id ? 'selected' : '' }}>
                                    {{ $item->kode_barang }} — {{ $item->nama_barang }} (Stok: {{ $item->stok }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="out_qty" class="lx-label">Jumlah Keluar</label>
                        <input id="out_qty" type="number" name="jumlah" min="1" class="lx-input" value="{{ old('jumlah') }}" placeholder="0" required>
                    </div>

                    <div>
                        <label for="out_courier" class="lx-label">Pengambil / Kurir</label>
                        <input id="out_courier" type="text" name="delivery_personnel_name" class="lx-input" value="{{ old('delivery_personnel_name') }}" placeholder="Nama pengambil / kurir" required>
                    </div>

                    <div>
                        <label for="out_dest" class="lx-label">Tujuan</label>
                        <input id="out_dest" type="text" name="destination" class="lx-input" value="{{ old('destination') }}" placeholder="Cabang / Penerima" required>
                    </div>
                </div>

                <div x-show="showExtra" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-3 border-t border-slate-100">
                    <div>
                        <label for="out_date" class="lx-label">Tanggal Keluar / Kirim</label>
                        <input id="out_date" type="date" name="delivery_date" class="lx-input" value="{{ old('delivery_date', date('Y-m-d')) }}" required>
                    </div>
                    <div>
                        <label for="out_status" class="lx-label">Status Awal</label>
                        <select id="out_status" name="delivery_status" class="lx-input" required>
                            @foreach($deliveryStatuses as $ds)
                                <option value="{{ $ds }}" {{ old('delivery_status', 'Menunggu Picking') === $ds ? 'selected' : '' }}>{{ $ds === 'Menunggu Picking' ? 'Menunggu Disiapkan' : ($ds === 'Picking' ? 'Disiapkan' : ($ds === 'Packing' ? 'Dikemas' : $ds)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="out_company" class="lx-label">Unit / Ekspedisi</label>
                        <input id="out_company" type="text" name="delivery_company" class="lx-input" value="{{ old('delivery_company') }}" placeholder="Internal / Ekspedisi">
                    </div>
                    <div>
                        <label for="out_contact" class="lx-label">Kontak Pengambil / Kurir</label>
                        <input id="out_contact" type="text" name="delivery_contact" class="lx-input" value="{{ old('delivery_contact') }}" placeholder="0812xxxx">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4">
                        <label for="out_notes" class="lx-label">Catatan Pengambilan / Pengiriman</label>
                        <input id="out_notes" type="text" name="delivery_notes" class="lx-input" value="{{ old('delivery_notes') }}" placeholder="Catatan tambahan (opsional)">
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button type="submit" class="lx-btn-primary">Simpan Stok Keluar</button>
                </div>
            </form>
        </div>

        <div x-data="{
            startDate: @js(request('start_date', '')),
            endDate: @js(request('end_date', '')),
            dateError: @js($dateFilter['error'] ?? ''),
            invalidStart: {{ in_array('start_date', $dateFilter['invalid_fields'] ?? [], true) ? 'true' : 'false' }},
            invalidEnd: {{ in_array('end_date', $dateFilter['invalid_fields'] ?? [], true) ? 'true' : 'false' }},
            validateSubmit(e) {
                this.dateError = ''; this.invalidStart = false; this.invalidEnd = false;
                if (this.startDate && this.endDate && this.endDate < this.startDate) {
                    e.preventDefault();
                    this.dateError = '{{ \App\Support\DateRangeFilter::INVALID_RANGE_MESSAGE }}';
                    this.invalidStart = true; this.invalidEnd = true;
                }
            }
        }" class="lx-card p-5">
            <x-date-range-error :dateFilter="$dateFilter" />

            <form action="{{ route('staff.outgoing') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                <div>
                    <label for="fout_q" class="lx-label">Cari Kode</label>
                    <input id="fout_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="OUT-2026...">
                </div>
                <div>
                    <label for="fout_start" class="lx-label">Dari Tanggal</label>
                    <input id="fout_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="fout_end" class="lx-label">Sampai Tanggal</label>
                    <input id="fout_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="fout_item" class="lx-label">Barang</label>
                    <select id="fout_item" name="item_id" class="lx-input">
                        <option value="all">Semua Barang</option>
                        @foreach($items as $it)
                            <option value="{{ $it->id }}" {{ request('item_id') == $it->id ? 'selected' : '' }}>{{ $it->nama_barang }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="fout_status" class="lx-label">Status</label>
                    <select id="fout_status" name="delivery_status" class="lx-input">
                        <option value="all">Semua Status</option>
                        @foreach($deliveryStatuses as $ds)
                            <option value="{{ $ds }}" {{ request('delivery_status') === $ds ? 'selected' : '' }}>{{ $ds === 'Menunggu Picking' ? 'Menunggu Disiapkan' : ($ds === 'Picking' ? 'Disiapkan' : ($ds === 'Packing' ? 'Dikemas' : $ds)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('staff.outgoing') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="p-5 border-b border-slate-200">
                <h2 class="text-base font-bold text-[#142B4A]">Daftar Transaksi Stok Keluar ({{ $transactions->total() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode Transaksi</th>
                            <th class="lx-table-th">Barang</th>
                            <th class="lx-table-th text-right">Jumlah</th>
                            <th class="lx-table-th">Tujuan</th>
                            <th class="lx-table-th">Pengambil / Kurir</th>
                            <th class="lx-table-th text-center">Status</th>
                            <th class="lx-table-th text-right">Rincian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-slate-50/80">
                                <td class="lx-table-td font-mono text-xs font-bold text-[#142B4A]">{{ $tx->transaction_code ?? ('TX-' . $tx->id) }}</td>
                                <td class="lx-table-td font-semibold text-[#0F172A]">{{ $tx->item->nama_barang ?? '-' }}</td>
                                <td class="lx-table-td text-right font-bold text-[#DC2626]">-{{ $tx->jumlah }}</td>
                                <td class="lx-table-td text-xs text-slate-600">{{ $tx->destination ?: '-' }}</td>
                                <td class="lx-table-td text-xs text-slate-600">{{ $tx->delivery_personnel_name ?: '-' }}</td>
                                <td class="lx-table-td text-center"><x-delivery-status-badge :status="$tx->delivery_status" /></td>
                                <td class="lx-table-td text-right">
                                    <a href="{{ route('staff.deliveries.show', $tx) }}" class="lx-btn-secondary !py-1.5 !px-3 !text-xs">Lihat</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada transaksi stok keluar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())
                <div class="p-4 border-t border-slate-200">{{ $transactions->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
