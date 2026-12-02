<x-app-layout title="Admin Dashboard">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-base sm:text-lg font-bold text-[#172033]">Dashboard Analitik Admin</h1>
                <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#142B4A] text-[#38BDF8]">
                    ADMIN
                </span>
            </div>
            <p class="text-xs text-[#64748B] hidden sm:block">Pemantauan inventaris, arus barang masuk/keluar, pengiriman, dan aktivitas staf</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('laporan.export', 'stok') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">
            Export CSV
        </a>
        <a href="{{ route('stok.index') }}" class="lx-btn-primary !py-2 !px-3.5 !text-xs">
            + Transaksi Stok
        </a>
    </x-slot>

    <div class="space-y-6">
        {{-- Date-Range Filter Card for Dashboard & Charts --}}
        <div x-data="{
            startDate: @js(request('start_date', '')),
            endDate: @js(request('end_date', '')),
            dateError: @js($dateFilter['error'] ?? ''),
            invalidStart: {{ in_array('start_date', $dateFilter['invalid_fields'] ?? [], true) ? 'true' : 'false' }},
            invalidEnd: {{ in_array('end_date', $dateFilter['invalid_fields'] ?? [], true) ? 'true' : 'false' }},
            validateSubmit(e) {
                this.dateError = '';
                this.invalidStart = false;
                this.invalidEnd = false;
                if (this.startDate && this.endDate && this.endDate < this.startDate) {
                    e.preventDefault();
                    this.dateError = 'Invalid date range. End date cannot be earlier than start date.';
                    this.invalidStart = true;
                    this.invalidEnd = true;
                }
            }
        }" class="lx-card p-5">
            <x-date-range-error :dateFilter="$dateFilter" />

            <form action="{{ route('dashboard') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-end gap-4">
                <div class="sm:min-w-[180px]">
                    <label for="dash_start_date" class="lx-label">Start Date</label>
                    <input id="dash_start_date" type="date" name="start_date" x-model="startDate"
                           :class="invalidStart ? '!border-[#DC2626] !ring-2 !ring-[#DC2626]/20 !bg-red-50/40' : ''"
                           class="lx-input">
                </div>

                <div class="sm:min-w-[180px]">
                    <label for="dash_end_date" class="lx-label">End Date</label>
                    <input id="dash_end_date" type="date" name="end_date" x-model="endDate"
                           :class="invalidEnd ? '!border-[#DC2626] !ring-2 !ring-[#DC2626]/20 !bg-red-50/40' : ''"
                           class="lx-input">
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">
                        Filter Grafik
                    </button>
                    <a href="{{ route('dashboard') }}" class="lx-btn-secondary">
                        Reset Filter
                    </a>
                </div>
            </form>
        </div>

        {{-- Alerts: Pending Approvals & Low Stock --}}
        @if($pending_users->count() > 0)
            <div class="lx-card border-amber-300 bg-amber-50/80 p-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                    <div>
                        <h3 class="text-sm font-bold text-[#172033]">
                            {{ $pending_users->count() }} Pendaftar Menunggu Persetujuan Admin
                        </h3>
                        <p class="text-xs text-[#64748B]">Tinjau dan setujui akun Staff Logistic baru agar dapat mengakses sistem.</p>
                    </div>
                    <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Kelola Semua Pengguna →</a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($pending_users as $pending)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-3.5 rounded-xl border border-amber-200">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-[#172033] truncate">{{ $pending->full_name }}</p>
                                <p class="text-xs text-[#64748B] truncate">{{ $pending->email }} • {{ $pending->phone ?? '-' }}</p>
                            </div>
                            <a href="{{ route('admin.approve', $pending->id) }}" class="lx-btn-primary !bg-[#16A34A] hover:!bg-green-700 !py-1.5 !px-3 !text-xs shrink-0">
                                ACC Sekarang
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($lowStockItems->count() > 0)
            <div class="lx-card border-red-200 bg-red-50/50 p-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#DC2626] animate-pulse"></span>
                        <h3 class="text-sm font-bold text-[#172033]">Notifikasi Stok Menipis &amp; Habis ({{ $lowStockItems->count() }} SKU)</h3>
                    </div>
                    <a href="{{ route('barang.index', ['stock_level' => 'LOW STOCK']) }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Lihat Data Barang →</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                    @foreach($lowStockItems as $low)
                        <div class="bg-white rounded-xl border border-[#E2E8F0] p-3 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[#172033] truncate">{{ $low->nama_barang }}</p>
                                <p class="text-[11px] text-[#64748B]">{{ $low->kode_barang }} • Stok: {{ $low->stok }}</p>
                            </div>
                            <x-stock-level-badge :level="$low->getStockLevel($globalMin, $globalMax)" />
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-6 gap-4">
            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Total Barang</span>
                <div class="text-2xl font-extrabold text-[#172033] mt-2">{{ number_format($total_items) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Total unit: {{ number_format($total_stock) }}</p>
            </div>

            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Inbound (Periode)</span>
                <div class="text-2xl font-extrabold text-[#16A34A] mt-2">+{{ number_format($totalMasuk) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Unit barang masuk</p>
            </div>

            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Outbound (Periode)</span>
                <div class="text-2xl font-extrabold text-[#DC2626] mt-2">-{{ number_format($totalKeluar) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Unit barang keluar</p>
            </div>

            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Supplier</span>
                <div class="text-2xl font-extrabold text-[#172033] mt-2">{{ number_format($total_suppliers) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Mitra pemasok</p>
            </div>

            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Pengiriman Aktif</span>
                <div class="text-2xl font-extrabold text-[#2563EB] mt-2">{{ number_format($active_deliveries) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Dalam proses/kirim</p>
            </div>

            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Penyesuaian</span>
                <div class="text-2xl font-extrabold text-[#F59E0B] mt-2">{{ number_format($pending_adjustments) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Menunggu approval</p>
            </div>
        </div>

        {{-- Charts Row 1: Inventory Stock Overview + Stock Level Distribution --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lx-card p-6 lg:col-span-2">
                <div class="mb-4">
                    <h2 class="text-base font-bold text-[#172033]">Inventory Stock Overview</h2>
                    <p class="text-xs text-[#64748B]">Kuantitas stok saat ini per produk (10 SKU teratas)</p>
                </div>
                <div class="relative h-72 w-full">
                    <canvas id="inventoryOverviewChart"></canvas>
                </div>
            </div>

            <div class="lx-card p-6 flex flex-col justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#172033]">Stock Level Distribution</h2>
                    <p class="text-xs text-[#64748B] mb-4">Klasifikasi otomatis berdasarkan ambang Min ({{ $globalMin }}) &amp; Max ({{ $globalMax }})</p>
                </div>
                <div class="relative h-56 w-full">
                    <canvas id="stockDistributionChart"></canvas>
                </div>
                <div class="grid grid-cols-2 gap-2 mt-4 text-xs">
                    <div class="flex items-center justify-between p-2 rounded-lg bg-red-50 text-[#DC2626] font-semibold">
                        <span>Out of Stock</span>
                        <span>{{ $levelCounts[\App\Models\Item::LEVEL_OUT_OF_STOCK] }}</span>
                    </div>
                    <div class="flex items-center justify-between p-2 rounded-lg bg-amber-50 text-amber-700 font-semibold">
                        <span>Low Stock</span>
                        <span>{{ $levelCounts[\App\Models\Item::LEVEL_LOW_STOCK] }}</span>
                    </div>
                    <div class="flex items-center justify-between p-2 rounded-lg bg-emerald-50 text-[#16A34A] font-semibold">
                        <span>Normal Stock</span>
                        <span>{{ $levelCounts[\App\Models\Item::LEVEL_NORMAL_STOCK] }}</span>
                    </div>
                    <div class="flex items-center justify-between p-2 rounded-lg bg-sky-50 text-[#0284C7] font-semibold">
                        <span>Overstock</span>
                        <span>{{ $levelCounts[\App\Models\Item::LEVEL_OVERSTOCK] }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Charts Row 2: Inbound Transactions + Outbound Transactions --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="lx-card p-6">
                <div class="mb-4">
                    <h2 class="text-base font-bold text-[#172033]">Inbound Transactions</h2>
                    <p class="text-xs text-[#64748B]">Volume barang masuk harian berdasarkan rentang tanggal</p>
                </div>
                <div class="relative h-64 w-full">
                    <canvas id="inboundChart"></canvas>
                </div>
            </div>

            <div class="lx-card p-6">
                <div class="mb-4">
                    <h2 class="text-base font-bold text-[#172033]">Outbound Transactions</h2>
                    <p class="text-xs text-[#64748B]">Volume barang keluar harian berdasarkan rentang tanggal</p>
                </div>
                <div class="relative h-64 w-full">
                    <canvas id="outboundChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Chart Row 3: Inventory Movement History --}}
        <div class="lx-card p-6">
            <div class="mb-4">
                <h2 class="text-base font-bold text-[#172033]">Inventory Movement History</h2>
                <p class="text-xs text-[#64748B]">Perbandingan tren pergerakan barang masuk dan keluar</p>
            </div>
            <div class="relative h-72 w-full">
                <canvas id="movementHistoryChart"></canvas>
            </div>
        </div>

        {{-- Recent Transactions & Activity Logs --}}
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="lx-card overflow-hidden">
                <div class="p-5 border-b border-[#E2E8F0] flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-[#172033]">Transaksi Terkini</h3>
                        <p class="text-xs text-[#64748B]">6 mutasi stok terbaru</p>
                    </div>
                    <a href="{{ route('laporan.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Lihat Laporan →</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr>
                                <th class="lx-table-th">Waktu</th>
                                <th class="lx-table-th">Barang</th>
                                <th class="lx-table-th">Petugas</th>
                                <th class="lx-table-th text-center">Jenis</th>
                                <th class="lx-table-th text-right">Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($aktivitas as $tx)
                                <tr class="hover:bg-[#F5F7FB]/70">
                                    <td class="lx-table-td text-xs text-[#64748B] whitespace-nowrap">{{ $tx->created_at->format('d M H:i') }}</td>
                                    <td class="lx-table-td font-semibold text-xs">{{ $tx->item->nama_barang ?? '-' }}</td>
                                    <td class="lx-table-td text-xs text-[#64748B]">{{ $tx->user->full_name ?? 'Sistem' }}</td>
                                    <td class="lx-table-td text-center">
                                        <span class="lx-badge {{ $tx->jenis === 'masuk' ? 'bg-emerald-50 text-[#16A34A]' : 'bg-red-50 text-[#DC2626]' }}">
                                            {{ strtoupper($tx->jenis) }}
                                        </span>
                                    </td>
                                    <td class="lx-table-td text-right font-bold">{{ $tx->jumlah }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-8 text-center text-xs text-[#64748B]">Belum ada transaksi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lx-card overflow-hidden">
                <div class="p-5 border-b border-[#E2E8F0] flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-[#172033]">Aktivitas Sistem &amp; Staff Logistic</h3>
                        <p class="text-xs text-[#64748B]">Audit trail terkini</p>
                    </div>
                    <a href="{{ route('admin.activity-logs.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Semua Log →</a>
                </div>
                <div class="divide-y divide-[#E2E8F0]/70">
                    @forelse($recentLogs as $log)
                        <div class="px-5 py-3.5 flex items-start justify-between gap-3 hover:bg-[#F5F7FB]/60">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-[#172033]">{{ $log->description }}</p>
                                <p class="text-[11px] text-[#64748B] mt-0.5">
                                    {{ $log->user->full_name ?? 'Sistem' }} ({{ strtoupper($log->role ?? 'system') }}) • {{ $log->module }}
                                </p>
                            </div>
                            <span class="text-[11px] text-[#64748B] whitespace-nowrap">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-[#64748B]">Belum ada log aktivitas.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.Chart === 'undefined') return;

            const overviewLabels = {!! json_encode($stockOverviewLabels) !!};
            const overviewQty = {!! json_encode($stockOverviewQty) !!};
            const movementLabels = {!! json_encode($movementLabels) !!};
            const inboundSeries = {!! json_encode($inboundSeries) !!};
            const outboundSeries = {!! json_encode($outboundSeries) !!};
            const distValues = {!! json_encode(array_values($levelCounts)) !!};

            // 1. Inventory Stock Overview
            new window.Chart(document.getElementById('inventoryOverviewChart'), {
                type: 'bar',
                data: {
                    labels: overviewLabels,
                    datasets: [{
                        label: 'Stok Tersedia (Unit)',
                        data: overviewQty,
                        backgroundColor: '#142B4A',
                        borderRadius: 6,
                        maxBarThickness: 28
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: true, position: 'top' } },
                    scales: {
                        x: { title: { display: true, text: 'Produk' }, grid: { display: false } },
                        y: { beginAtZero: true, title: { display: true, text: 'Jumlah Unit' }, ticks: { precision: 0 } }
                    }
                }
            });

            // 2. Stock Level Distribution
            new window.Chart(document.getElementById('stockDistributionChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Out of Stock', 'Low Stock', 'Normal Stock', 'Overstock'],
                    datasets: [{
                        data: distValues,
                        backgroundColor: ['#DC2626', '#F59E0B', '#16A34A', '#38BDF8'],
                        borderWidth: 2,
                        borderColor: '#FFFFFF'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } }
                }
            });

            // 3. Inbound Transactions
            new window.Chart(document.getElementById('inboundChart'), {
                type: 'bar',
                data: {
                    labels: movementLabels,
                    datasets: [{
                        label: 'Barang Masuk (Unit)',
                        data: inboundSeries,
                        backgroundColor: '#16A34A',
                        borderRadius: 6,
                        maxBarThickness: 22
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: true } },
                    scales: {
                        x: { title: { display: true, text: 'Tanggal' }, grid: { display: false } },
                        y: { beginAtZero: true, title: { display: true, text: 'Jumlah Unit' }, ticks: { precision: 0 } }
                    }
                }
            });

            // 4. Outbound Transactions
            new window.Chart(document.getElementById('outboundChart'), {
                type: 'bar',
                data: {
                    labels: movementLabels,
                    datasets: [{
                        label: 'Barang Keluar (Unit)',
                        data: outboundSeries,
                        backgroundColor: '#DC2626',
                        borderRadius: 6,
                        maxBarThickness: 22
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: true } },
                    scales: {
                        x: { title: { display: true, text: 'Tanggal' }, grid: { display: false } },
                        y: { beginAtZero: true, title: { display: true, text: 'Jumlah Unit' }, ticks: { precision: 0 } }
                    }
                }
            });

            // 5. Inventory Movement History
            new window.Chart(document.getElementById('movementHistoryChart'), {
                type: 'line',
                data: {
                    labels: movementLabels,
                    datasets: [
                        {
                            label: 'Barang Masuk',
                            data: inboundSeries,
                            borderColor: '#2563EB',
                            backgroundColor: 'rgba(37, 99, 235, 0.12)',
                            borderWidth: 2.5,
                            tension: 0.3,
                            fill: true
                        },
                        {
                            label: 'Barang Keluar',
                            data: outboundSeries,
                            borderColor: '#DC2626',
                            backgroundColor: 'rgba(220, 38, 38, 0.08)',
                            borderWidth: 2.5,
                            tension: 0.3,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: true, position: 'top' } },
                    scales: {
                        x: { title: { display: true, text: 'Tanggal' }, grid: { display: false } },
                        y: { beginAtZero: true, title: { display: true, text: 'Total Unit Mutasi' }, ticks: { precision: 0 } }
                    }
                }
            });
        });
    </script>
    @endpush
</x-app-layout>
