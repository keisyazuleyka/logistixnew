<x-app-layout title="Laporan Mutasi Harian">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Laporan Mutasi Harian</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Lihat, cetak laporan mutasi stok masuk/keluar harian, atau unduh CSV</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('staff.daily-report.export', request()->query()) }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Unduh CSV</a>
        <button type="button" onclick="window.print()" class="lx-btn-primary !py-2 !px-3.5 !text-xs">Cetak Laporan</button>
    </x-slot>

    <div class="space-y-6">
        {{-- Kop Laporan Saat Dicetak (Print-Only) --}}
        <div class="print-only border-b-2 border-slate-800 pb-4 mb-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logistix-logo.png') }}" alt="LOGISTIX" class="h-9 w-auto">
                    <div>
                        <h1 class="text-lg font-extrabold text-slate-900 uppercase">Laporan Mutasi Harian Gudang</h1>
                        <p class="text-xs text-slate-600">{{ $warehouseName }}</p>
                    </div>
                </div>
                <div class="text-right text-xs text-slate-700">
                    <p><strong>Periode:</strong>
                        @if($dateFilter['start_date'] || $dateFilter['end_date'])
                            {{ $dateFilter['start_date'] ?? 'Awal' }} s/d {{ $dateFilter['end_date'] ?? 'Sekarang' }}
                        @else
                            Semua Tanggal
                        @endif
                    </p>
                    <p><strong>Dicetak:</strong> {{ now()->format('d/m/Y H:i') }} oleh {{ Auth::user()->full_name }}</p>
                </div>
            </div>
        </div>

        {{-- Pilihan Cepat Periode & Filter (No-Print) --}}
        <div x-data="{
            startDate: @js($dateFilter['start_date'] ?? ''),
            endDate: @js($dateFilter['end_date'] ?? ''),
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
        }" class="lx-card p-5 space-y-4 no-print">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-orange-100">
                <div class="inline-flex p-1 rounded-xl bg-[#FFF7ED] border border-orange-100">
                    <a href="{{ route('staff.daily-report', ['period' => 'today']) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $period === 'today' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#64748B] hover:text-[#EA580C]' }}">
                        Hari Ini ({{ now()->format('d/m/Y') }})
                    </a>
                    <a href="{{ route('staff.daily-report', ['period' => '7days']) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $period === '7days' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#64748B] hover:text-[#EA580C]' }}">
                        7 Hari Terakhir
                    </a>
                    <a href="{{ route('staff.daily-report', ['period' => 'all']) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $period === 'all' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#64748B] hover:text-[#EA580C]' }}">
                        Semua Tanggal
                    </a>
                </div>

                <div class="flex sm:hidden items-center gap-2">
                    <button type="button" onclick="window.print()" class="lx-btn-primary !py-2 !px-3 !text-xs">Cetak Laporan</button>
                    <a href="{{ route('staff.daily-report.export', request()->query()) }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Unduh CSV</a>
                </div>
            </div>

            <x-date-range-error :dateFilter="$dateFilter" />

            <form action="{{ route('staff.daily-report') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                <input type="hidden" name="period" value="custom">
                <div>
                    <label for="dr_q" class="lx-label">Cari Kode / Barang</label>
                    <input id="dr_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="IN-... / OUT-...">
                </div>
                <div>
                    <label for="dr_start" class="lx-label">Dari Tanggal</label>
                    <input id="dr_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="dr_end" class="lx-label">Sampai Tanggal</label>
                    <input id="dr_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="dr_jenis" class="lx-label">Jenis Mutasi</label>
                    <select id="dr_jenis" name="jenis" class="lx-input">
                        <option value="">Semua Mutasi</option>
                        <option value="masuk" {{ request('jenis') === 'masuk' ? 'selected' : '' }}>Stok Masuk (IN)</option>
                        <option value="keluar" {{ request('jenis') === 'keluar' ? 'selected' : '' }}>Stok Keluar (OUT)</option>
                    </select>
                </div>
                <div>
                    <label for="dr_item" class="lx-label">Barang</label>
                    <select id="dr_item" name="item_id" class="lx-input">
                        <option value="all">Semua Barang</option>
                        @foreach($items as $it)
                            <option value="{{ $it->id }}" {{ request('item_id') == $it->id ? 'selected' : '' }}>{{ $it->nama_barang }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('staff.daily-report') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        {{-- Ringkasan Angka Mutasi --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="lx-card p-4 border-l-4 border-l-[#EA580C]">
                <span class="text-xs font-semibold text-[#64748B]">Jumlah Transaksi</span>
                <div class="text-2xl font-extrabold text-[#1E293B] mt-1">{{ number_format($totalTransaksi) }}</div>
            </div>
            <div class="lx-card p-4 border-l-4 border-l-[#16A34A]">
                <span class="text-xs font-semibold text-[#64748B]">Total Stok Masuk</span>
                <div class="text-2xl font-extrabold text-[#16A34A] mt-1">+{{ number_format($totalMasuk) }} <span class="text-xs font-medium">unit</span></div>
            </div>
            <div class="lx-card p-4 border-l-4 border-l-[#DC2626]">
                <span class="text-xs font-semibold text-[#64748B]">Total Stok Keluar</span>
                <div class="text-2xl font-extrabold text-[#DC2626] mt-1">-{{ number_format($totalKeluar) }} <span class="text-xs font-medium">unit</span></div>
            </div>
            <div class="lx-card p-4 border-l-4 border-l-slate-700">
                <span class="text-xs font-semibold text-[#64748B]">Selisih Mutasi Bersih</span>
                <div class="text-2xl font-extrabold {{ $selisihBersih >= 0 ? 'text-[#16A34A]' : 'text-[#DC2626]' }} mt-1">
                    {{ $selisihBersih >= 0 ? '+' : '' }}{{ number_format($selisihBersih) }} <span class="text-xs font-medium">unit</span>
                </div>
            </div>
        </div>

        {{-- Tabel Laporan Mutasi Harian --}}
        <div class="lx-card overflow-hidden">
            <div class="p-5 border-b border-orange-100 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-[#1E293B]">Daftar Mutasi Stok ({{ $transactions->total() }} Transaksi)</h2>
                <span class="text-xs text-[#64748B]">Format kode: IN-YYYYMMDD-XXX (Masuk) • OUT-YYYYMMDD-XXX (Keluar)</span>
            </div>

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
                            <th class="lx-table-th">Supplier / Tujuan</th>
                            <th class="lx-table-th">Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-[#FFF7ED]/50">
                                <td class="lx-table-td font-mono text-xs font-bold text-[#EA580C] whitespace-nowrap">
                                    <a href="{{ route('staff.transactions.show', $tx) }}" class="hover:underline">
                                        {{ $tx->transaction_code ?? ('TX-' . $tx->id) }}
                                    </a>
                                </td>
                                <td class="lx-table-td text-xs text-[#64748B] whitespace-nowrap">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                                <td class="lx-table-td">
                                    <div class="font-semibold text-[#1E293B]">{{ $tx->item->nama_barang ?? '-' }}</div>
                                    <div class="text-[11px] font-mono text-[#64748B]">{{ $tx->item->kode_barang ?? '-' }}</div>
                                </td>
                                <td class="lx-table-td text-center">
                                    <span class="lx-badge {{ $tx->jenis === 'masuk' ? 'bg-emerald-50 text-[#16A34A] border border-emerald-200' : 'bg-red-50 text-[#DC2626] border border-red-200' }}">
                                        {{ $tx->jenis === 'masuk' ? 'MASUK' : 'KELUAR' }}
                                    </span>
                                </td>
                                <td class="lx-table-td text-right font-bold {{ $tx->jenis === 'masuk' ? 'text-[#16A34A]' : 'text-[#DC2626]' }}">
                                    {{ $tx->jenis === 'masuk' ? '+' : '-' }}{{ number_format($tx->jumlah) }}
                                </td>
                                <td class="lx-table-td text-center text-xs font-semibold">
                                    @if($tx->history)
                                        {{ $tx->history->previous_stock }} → {{ $tx->history->new_stock }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="lx-table-td text-xs">
                                    @if($tx->jenis === 'masuk')
                                        {{ $tx->supplier->nama_supplier ?? '-' }}
                                    @else
                                        {{ $tx->destination ?: '-' }}
                                    @endif
                                </td>
                                <td class="lx-table-td text-xs">{{ $tx->user->full_name ?? 'Sistem' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-sm text-[#64748B]">
                                    Belum ada mutasi stok pada periode tanggal ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($transactions->hasPages())
                <div class="p-4 border-t border-orange-100 no-print">{{ $transactions->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
