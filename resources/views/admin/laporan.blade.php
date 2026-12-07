<x-app-layout title="Laporan & Unduh Data">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Laporan &amp; Unduh Data</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Saring data transaksi gudang dan unduh dalam format tabel CSV</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <button type="button" onclick="window.print()" class="lx-btn-secondary !py-2 !px-3.5 !text-xs">Cetak Laporan</button>
        <a href="{{ route('laporan.export', array_merge(['type' => 'stok'], request()->query())) }}" class="lx-btn-primary !py-2 !px-3.5 !text-xs">Unduh CSV</a>
    </x-slot>

    @php
        $hasAdvancedFilter = request()->filled('status_transaksi')
            || request()->filled('supplier_id')
            || request()->filled('supplier_class_id')
            || request()->filled('item_id')
            || request()->filled('category_name')
            || request()->filled('user_id')
            || request()->filled('delivery_status');
    @endphp

    <div class="space-y-6">
        {{-- Kop Cetak Laporan --}}
        <div class="print-only border-b-2 border-slate-800 pb-4 mb-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logistix-logo.png') }}" alt="LOGISTIX" class="h-9 w-auto">
                    <div>
                        <h1 class="text-lg font-extrabold text-slate-900 uppercase">Laporan Mutasi Stok Gudang</h1>
                        <p class="text-xs text-slate-600">Dicetak pada {{ now()->format('d/m/Y H:i') }} oleh {{ Auth::user()->full_name }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div x-data="{
            showAdvanced: {{ $hasAdvancedFilter ? 'true' : 'false' }},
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
        }" class="lx-card p-5 sm:p-6 no-print">
            <x-date-range-error :dateFilter="$dateFilter" />

            <form action="{{ route('laporan.index') }}" method="GET" @submit="validateSubmit($event)" class="space-y-4">
                {{-- Filter Utama (Ringkas) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                    <div>
                        <label for="lap_q" class="lx-label">Cari Kode / Barang</label>
                        <input id="lap_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="IN-2026... / OUT-2026...">
                    </div>

                    <div>
                        <label for="lap_start_date" class="lx-label">Dari Tanggal</label>
                        <input id="lap_start_date" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                    </div>

                    <div>
                        <label for="lap_end_date" class="lx-label">Sampai Tanggal</label>
                        <input id="lap_end_date" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                    </div>

                    <div>
                        <label for="lap_jenis" class="lx-label">Jenis Transaksi</label>
                        <select id="lap_jenis" name="jenis" class="lx-input">
                            <option value="">Semua Jenis</option>
                            <option value="masuk" {{ request('jenis') === 'masuk' ? 'selected' : '' }}>Barang Masuk</option>
                            <option value="keluar" {{ request('jenis') === 'keluar' ? 'selected' : '' }}>Barang Keluar</option>
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" class="lx-btn-primary">Terapkan</button>
                        <a href="{{ route('laporan.index') }}" class="lx-btn-secondary">Reset</a>
                        <button type="button" @click="showAdvanced = !showAdvanced" class="text-xs font-semibold text-[#EA580C] hover:underline px-2 py-2">
                            <span x-text="showAdvanced ? 'Tutup Filter Lanjutan' : 'Filter Lanjutan'"></span>
                        </button>
                    </div>
                </div>

                {{-- Filter Lanjutan (Tersembunyi agar tidak membingungkan) --}}
                <div x-show="showAdvanced" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-4 border-t border-orange-100">
                    <div>
                        <label for="lap_status_transaksi" class="lx-label">Status Transaksi</label>
                        <select id="lap_status_transaksi" name="status_transaksi" class="lx-input">
                            <option value="all">Semua Status</option>
                            @foreach($transactionStatuses as $ts)
                                <option value="{{ $ts }}" {{ request('status_transaksi') === $ts ? 'selected' : '' }}>{{ ucfirst($ts) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="lap_supplier" class="lx-label">Supplier</label>
                        <select id="lap_supplier" name="supplier_id" class="lx-input">
                            <option value="all">Semua Supplier</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->nama_supplier }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="lap_sup_class" class="lx-label">Kelas Supplier</label>
                        <select id="lap_sup_class" name="supplier_class_id" class="lx-input">
                            <option value="all">Semua Kelas</option>
                            @foreach($supplierClasses as $sc)
                                <option value="{{ $sc->id }}" {{ request('supplier_class_id') == $sc->id ? 'selected' : '' }}>{{ $sc->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="lap_item" class="lx-label">Barang</label>
                        <select id="lap_item" name="item_id" class="lx-input">
                            <option value="all">Semua Barang</option>
                            @foreach($items as $it)
                                <option value="{{ $it->id }}" {{ request('item_id') == $it->id ? 'selected' : '' }}>{{ $it->nama_barang }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="lap_cat" class="lx-label">Kategori</label>
                        <select id="lap_cat" name="category_name" class="lx-input">
                            <option value="all">Semua Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->name }}" {{ request('category_name') === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="lap_staff" class="lx-label">Petugas</label>
                        <select id="lap_staff" name="user_id" class="lx-input">
                            <option value="all">Semua Petugas</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->full_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="lap_delivery_status" class="lx-label">Status Pengiriman</label>
                        <select id="lap_delivery_status" name="delivery_status" class="lx-input">
                            <option value="all">Semua Status Pengiriman</option>
                            @foreach($deliveryStatuses as $ds)
                                <option value="{{ $ds }}" {{ request('delivery_status') === $ds ? 'selected' : '' }}>{{ $ds === 'Menunggu Picking' ? 'Menunggu Disiapkan' : ($ds === 'Picking' ? 'Disiapkan' : ($ds === 'Packing' ? 'Dikemas' : $ds)) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>

            <div class="flex flex-wrap items-center gap-2 mt-4 pt-4 border-t border-orange-100">
                <span class="text-xs font-semibold text-[#64748B] mr-1">Unduh Cepat:</span>
                <a href="{{ route('laporan.export', array_merge(['type' => 'stok'], request()->query())) }}" class="lx-btn-secondary !py-1.5 !px-3 !text-xs">Semua Data (CSV)</a>
                <a href="{{ route('laporan.export', array_merge(['type' => 'masuk'], request()->query())) }}" class="lx-btn-secondary !py-1.5 !px-3 !text-xs">Barang Masuk (CSV)</a>
                <a href="{{ route('laporan.export', array_merge(['type' => 'keluar'], request()->query())) }}" class="lx-btn-secondary !py-1.5 !px-3 !text-xs">Barang Keluar (CSV)</a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="lx-card p-5 border-l-4 border-l-[#16A34A]">
                <span class="text-xs font-semibold text-[#64748B]">Total Barang Masuk</span>
                <div class="text-3xl font-extrabold text-[#16A34A] mt-1.5">{{ number_format($totalMasuk, 0, ',', '.') }}</div>
            </div>
            <div class="lx-card p-5 border-l-4 border-l-[#DC2626]">
                <span class="text-xs font-semibold text-[#64748B]">Total Barang Keluar</span>
                <div class="text-3xl font-extrabold text-[#DC2626] mt-1.5">{{ number_format($totalKeluar, 0, ',', '.') }}</div>
            </div>
            <div class="lx-card p-5 border-l-4 border-l-[#EA580C]">
                <span class="text-xs font-semibold text-[#64748B]">Total Stok Gudang Saat Ini</span>
                <div class="text-3xl font-extrabold text-[#1E293B] mt-1.5">{{ number_format($stokTersisa, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-orange-100">
                <h2 class="text-base font-bold text-[#1E293B]">Tabel Laporan Pergerakan Stok ({{ $transactions->total() }})</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode Transaksi</th>
                            <th class="lx-table-th">Tanggal</th>
                            <th class="lx-table-th">Nama Barang</th>
                            <th class="lx-table-th">Supplier</th>
                            <th class="lx-table-th text-right">Masuk</th>
                            <th class="lx-table-th text-right">Keluar</th>
                            <th class="lx-table-th text-center">Status</th>
                            <th class="lx-table-th text-center">Status Pengiriman</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $t)
                            <tr class="hover:bg-[#FFF7ED]/50">
                                <td class="lx-table-td font-mono text-xs font-bold whitespace-nowrap">
                                    <a href="{{ route('admin.transactions.show', $t) }}" class="hover:underline text-[#EA580C]">
                                        {{ $t->transaction_code ?? ('TX-' . $t->id) }}
                                    </a>
                                </td>
                                <td class="lx-table-td whitespace-nowrap text-xs text-[#64748B]">{{ $t->created_at->format('d/m/Y') }}</td>
                                <td class="lx-table-td font-semibold text-[#1E293B]">
                                    <div>{{ $t->item->nama_barang ?? 'Barang Terhapus' }}</div>
                                    <div class="text-[11px] text-[#64748B] font-normal">{{ $t->item->kategori ?? '-' }}</div>
                                </td>
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $t->supplier->nama_supplier ?? '-' }}</td>
                                @if($t->jenis === 'masuk')
                                    <td class="lx-table-td text-right font-bold text-[#16A34A]">+{{ number_format($t->jumlah, 0, ',', '.') }}</td>
                                    <td class="lx-table-td text-right text-[#64748B]">0</td>
                                @else
                                    <td class="lx-table-td text-right text-[#64748B]">0</td>
                                    <td class="lx-table-td text-right font-bold text-[#DC2626]">-{{ number_format($t->jumlah, 0, ',', '.') }}</td>
                                @endif
                                <td class="lx-table-td text-center">
                                    <span class="lx-badge bg-slate-100 text-[#1E293B]">{{ ucfirst($t->status_transaksi ?? 'selesai') }}</span>
                                </td>
                                <td class="lx-table-td text-center">
                                    @if($t->jenis === 'keluar' && $t->delivery_status)
                                        <x-delivery-status-badge :status="$t->delivery_status" />
                                    @else
                                        <span class="text-xs text-[#64748B]">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-12 text-center text-sm text-[#64748B]">Tidak ada data laporan yang sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())
                <div class="p-4 border-t border-orange-100">{{ $transactions->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
