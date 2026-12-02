<x-app-layout title="Laporan Logistik">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Laporan &amp; Arsip Mutasi</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Filter riwayat transaksi berdasarkan rentang tanggal dan ekspor laporan ke CSV</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('laporan.export', 'stok') }}" class="lx-btn-navy !py-2 !px-3.5 !text-xs">
            <svg class="w-4 h-4 text-[#38BDF8]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            Export CSV
        </a>
    </x-slot>

    <div class="space-y-6">
        {{-- Filter & Export Toolbar --}}
        <div class="lx-card p-5 sm:p-6">
            <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4">
                <form action="{{ route('laporan.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 lg:flex lg:flex-wrap items-end gap-3 flex-1">
                    <div class="sm:min-w-[180px]">
                        <label for="start_date" class="lx-label">Tanggal Mulai</label>
                        <input id="start_date" type="date" name="start_date" class="lx-input" value="{{ request('start_date') }}">
                    </div>

                    <div class="sm:min-w-[180px]">
                        <label for="end_date" class="lx-label">Tanggal Selesai</label>
                        <input id="end_date" type="date" name="end_date" class="lx-input" value="{{ request('end_date') }}">
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="lx-btn-primary">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                            Filter
                        </button>

                        @if(request('start_date') || request('end_date'))
                            <a href="{{ route('laporan.index') }}" class="lx-btn-secondary">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                <div class="flex flex-wrap items-center gap-2 pt-2 xl:pt-0 border-t xl:border-t-0 border-[#E2E8F0]">
                    <a href="{{ route('laporan.export', 'masuk') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">
                        Unduh CSV Masuk
                    </a>
                    <a href="{{ route('laporan.export', 'keluar') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">
                        Unduh CSV Keluar
                    </a>
                </div>
            </div>
        </div>

        {{-- Summary KPI Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="lx-card lx-card-hover p-5">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Total Barang Masuk</span>
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-[#16A34A] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                        </svg>
                    </div>
                </div>
                <div class="text-3xl font-extrabold text-[#16A34A]">{{ number_format($totalMasuk, 0, ',', '.') }}</div>
                <p class="text-xs text-[#64748B] mt-1">Berdasarkan periode terpilih</p>
            </div>

            <div class="lx-card lx-card-hover p-5">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Total Barang Keluar</span>
                    <div class="w-9 h-9 rounded-xl bg-red-500/10 text-[#DC2626] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                        </svg>
                    </div>
                </div>
                <div class="text-3xl font-extrabold text-[#DC2626]">{{ number_format($totalKeluar, 0, ',', '.') }}</div>
                <p class="text-xs text-[#64748B] mt-1">Berdasarkan periode terpilih</p>
            </div>

            <div class="lx-card lx-card-hover p-5">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Stok Tersisa Saat Ini</span>
                    <div class="w-9 h-9 rounded-xl bg-[#2563EB]/10 text-[#2563EB] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                </div>
                <div class="text-3xl font-extrabold text-[#172033]">{{ number_format($stokTersisa, 0, ',', '.') }}</div>
                <p class="text-xs text-[#64748B] mt-1">Akumulasi stok gudang aktif</p>
            </div>
        </div>

        {{-- Report Table --}}
        <div class="lx-card overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-[#E2E8F0] flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#172033]">Tabel Laporan Pergerakan Stok</h2>
                    <p class="text-xs text-[#64748B] mt-0.5">Menampilkan {{ $transactions->count() }} baris transaksi</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Tanggal</th>
                            <th class="lx-table-th">Nama Barang</th>
                            <th class="lx-table-th">Kategori</th>
                            <th class="lx-table-th text-right">Masuk</th>
                            <th class="lx-table-th text-right">Keluar</th>
                            <th class="lx-table-th text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $t)
                            <tr class="hover:bg-[#F5F7FB]/70 transition-colors">
                                <td class="lx-table-td whitespace-nowrap text-xs font-medium text-[#64748B]">
                                    {{ $t->created_at->format('d/m/Y') }}
                                </td>
                                <td class="lx-table-td font-semibold text-[#172033]">
                                    {{ $t->item->nama_barang ?? 'Barang Terhapus' }}
                                </td>
                                <td class="lx-table-td whitespace-nowrap">
                                    <span class="lx-badge bg-slate-100 text-[#64748B] border border-slate-200">
                                        {{ $t->item->kategori ?? '-' }}
                                    </span>
                                </td>
                                @if($t->jenis === 'masuk')
                                    <td class="lx-table-td text-right font-bold text-[#16A34A]">
                                        +{{ number_format($t->jumlah, 0, ',', '.') }}
                                    </td>
                                    <td class="lx-table-td text-right text-[#64748B]">0</td>
                                    <td class="lx-table-td text-center whitespace-nowrap">
                                        <span class="lx-badge bg-emerald-50 text-[#16A34A] border border-emerald-200">Masuk</span>
                                    </td>
                                @else
                                    <td class="lx-table-td text-right text-[#64748B]">0</td>
                                    <td class="lx-table-td text-right font-bold text-[#DC2626]">
                                        -{{ number_format($t->jumlah, 0, ',', '.') }}
                                    </td>
                                    <td class="lx-table-td text-center whitespace-nowrap">
                                        <span class="lx-badge bg-red-50 text-[#DC2626] border border-red-200">Keluar</span>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-sm text-[#64748B]">
                                    Tidak ada data laporan untuk rentang tanggal ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
