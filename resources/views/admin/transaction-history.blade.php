<x-app-layout title="Riwayat Transaksi Otomatis">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Riwayat Transaksi Otomatis Gudang</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Catatan mutasi stok otomatis yang tidak dapat diubah beserta kode IN/OUT, stok awal → akhir, dan petugas</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <button type="button" onclick="window.print()" class="lx-btn-secondary !py-2 !px-3.5 !text-xs">Cetak Riwayat</button>
    </x-slot>

    <div class="space-y-6">
        <div class="print-only border-b-2 border-slate-800 pb-4 mb-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logistix-logo.png') }}" alt="LOGISTIX" class="h-9 w-auto">
                    <div>
                        <h1 class="text-lg font-extrabold text-slate-900 uppercase">Riwayat Transaksi Otomatis Gudang</h1>
                        <p class="text-xs text-slate-600">Dicetak pada {{ now()->format('d/m/Y H:i') }} oleh {{ Auth::user()->full_name }}</p>
                    </div>
                </div>
            </div>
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
        }" class="lx-card p-5 no-print">
            <x-date-range-error :dateFilter="$dateFilter" />

            <form action="{{ route('admin.transactions.history') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="th_q" class="lx-label">Cari Kode / Barang / Kurir</label>
                    <input id="th_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="IN-2026... / OUT-2026...">
                </div>
                <div>
                    <label for="th_start" class="lx-label">Dari Tanggal</label>
                    <input id="th_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="th_end" class="lx-label">Sampai Tanggal</label>
                    <input id="th_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="th_type" class="lx-label">Jenis Transaksi</label>
                    <select id="th_type" name="transaction_type" class="lx-input">
                        <option value="all">Semua Jenis</option>
                        <option value="inbound" {{ request('transaction_type') === 'inbound' ? 'selected' : '' }}>Barang Masuk</option>
                        <option value="outbound" {{ request('transaction_type') === 'outbound' ? 'selected' : '' }}>Barang Keluar</option>
                        <option value="adjustment" {{ request('transaction_type') === 'adjustment' ? 'selected' : '' }}>Penyesuaian Stok</option>
                    </select>
                </div>
                <div>
                    <label for="th_item" class="lx-label">Barang</label>
                    <select id="th_item" name="item_id" class="lx-input">
                        <option value="all">Semua Barang</option>
                        @foreach($items as $it)
                            <option value="{{ $it->id }}" {{ request('item_id') == $it->id ? 'selected' : '' }}>{{ $it->nama_barang }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="th_sup" class="lx-label">Supplier</label>
                    <select id="th_sup" name="supplier_id" class="lx-input">
                        <option value="all">Semua Supplier</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->nama_supplier }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="th_user" class="lx-label">Petugas</label>
                    <select id="th_user" name="user_id" class="lx-input">
                        <option value="all">Semua Petugas</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('admin.transactions.history') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode Transaksi</th>
                            <th class="lx-table-th">Waktu</th>
                            <th class="lx-table-th">Barang</th>
                            <th class="lx-table-th text-center">Jenis</th>
                            <th class="lx-table-th text-right">Jumlah</th>
                            <th class="lx-table-th text-center">Stok (Awal → Akhir)</th>
                            <th class="lx-table-th">Petugas &amp; Kurir</th>
                            <th class="lx-table-th text-right">Rincian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($histories as $h)
                            @php
                                $typeLabel = match($h->transaction_type) {
                                    'inbound' => 'MASUK',
                                    'outbound' => 'KELUAR',
                                    default => 'PENYESUAIAN',
                                };
                            @endphp
                            <tr class="hover:bg-[#FFF7ED]/50">
                                <td class="lx-table-td font-mono text-xs font-bold text-[#EA580C] whitespace-nowrap">{{ $h->transaction_code }}</td>
                                <td class="lx-table-td text-xs text-[#64748B] whitespace-nowrap">{{ $h->created_at->format('d/m/Y H:i') }}</td>
                                <td class="lx-table-td">
                                    <div class="font-semibold text-[#1E293B]">{{ $h->product_name }}</div>
                                    <div class="text-[11px] font-mono text-[#64748B]">{{ $h->product_code }}</div>
                                </td>
                                <td class="lx-table-td text-center">
                                    <span class="lx-badge {{ $h->transaction_type === 'inbound' ? 'bg-emerald-50 text-[#16A34A]' : ($h->transaction_type === 'outbound' ? 'bg-red-50 text-[#DC2626]' : 'bg-orange-50 text-[#EA580C]') }}">
                                        {{ $typeLabel }}
                                    </span>
                                </td>
                                <td class="lx-table-td text-right font-bold">{{ $h->quantity }}</td>
                                <td class="lx-table-td text-center text-xs font-semibold">{{ $h->previous_stock }} → {{ $h->new_stock }}</td>
                                <td class="lx-table-td text-xs">
                                    <div class="font-semibold">{{ $h->user_name }}</div>
                                    @if($h->delivery_personnel_name)
                                        <div class="text-[#64748B]">Kurir: {{ $h->delivery_personnel_name }}</div>
                                    @endif
                                </td>
                                <td class="lx-table-td text-right">
                                    @if($h->transaction_id)
                                        <a href="{{ route('admin.transactions.show', $h->transaction_id) }}" class="lx-btn-secondary !py-1.5 !px-3 !text-xs">Lihat</a>
                                    @else
                                        <span class="text-xs text-[#64748B]">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-10 text-center text-sm text-[#64748B]">Tidak ada riwayat transaksi yang sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($histories->hasPages())
                <div class="p-4 border-t border-orange-100">{{ $histories->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
