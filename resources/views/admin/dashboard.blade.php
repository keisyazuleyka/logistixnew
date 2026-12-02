<x-app-layout title="Admin Dashboard">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-base sm:text-lg font-bold text-[#172033]">Dashboard Analitik Admin</h1>
                <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#142B4A] text-[#38BDF8]">ADMIN</span>
            </div>
            <p class="text-xs text-[#64748B] hidden sm:block">Pemantauan inventaris, transaksi inbound/outbound, penyesuaian stok, dan notifikasi sistem</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('laporan.export', 'stok') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Export CSV</a>
        <a href="{{ route('stok.index') }}" class="lx-btn-primary !py-2 !px-3.5 !text-xs">+ Transaksi Stok</a>
    </x-slot>

    <div class="space-y-6">
        {{-- Date-Range Filter Card --}}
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
                    this.dateError = 'Invalid date range. End date cannot be earlier than start date.';
                    this.invalidStart = true; this.invalidEnd = true;
                }
            }
        }" class="lx-card p-5">
            <x-date-range-error :dateFilter="$dateFilter" />

            <form action="{{ route('dashboard') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-end gap-4">
                <div class="sm:min-w-[180px]">
                    <label for="dash_start_date" class="lx-label">Start Date</label>
                    <input id="dash_start_date" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div class="sm:min-w-[180px]">
                    <label for="dash_end_date" class="lx-label">End Date</label>
                    <input id="dash_end_date" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Filter Grafik</button>
                    <a href="{{ route('dashboard') }}" class="lx-btn-secondary">Reset Filter</a>
                </div>
            </form>
        </div>

        {{-- 8 Required Summary Cards --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Total Products</span>
                <div class="text-2xl font-extrabold text-[#172033] mt-2">{{ number_format($total_items) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">SKU aktif</p>
            </div>
            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Total Inventory</span>
                <div class="text-2xl font-extrabold text-[#142B4A] mt-2">{{ number_format($total_stock) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Total unit di gudang</p>
            </div>
            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Low Stock Products</span>
                <div class="text-2xl font-extrabold text-[#F59E0B] mt-2">{{ number_format($levelCounts[\App\Models\Item::LEVEL_LOW_STOCK]) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Perlu restock</p>
            </div>
            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Out of Stock Products</span>
                <div class="text-2xl font-extrabold text-[#DC2626] mt-2">{{ number_format($levelCounts[\App\Models\Item::LEVEL_OUT_OF_STOCK]) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Stok habis (0)</p>
            </div>
            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Inbound Transactions</span>
                <div class="text-2xl font-extrabold text-[#16A34A] mt-2">{{ number_format($totalInboundCount) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">+{{ number_format($totalMasuk) }} unit</p>
            </div>
            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Outbound Transactions</span>
                <div class="text-2xl font-extrabold text-[#2563EB] mt-2">{{ number_format($totalOutboundCount) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">-{{ number_format($totalKeluar) }} unit</p>
            </div>
            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Pending Adjustments</span>
                <div class="text-2xl font-extrabold text-[#F59E0B] mt-2">{{ number_format($pending_adjustments) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Menunggu approval</p>
            </div>
            <div class="lx-card lx-card-hover p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Total Suppliers</span>
                <div class="text-2xl font-extrabold text-[#172033] mt-2">{{ number_format($total_suppliers) }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Mitra pemasok</p>
            </div>
        </div>

        {{-- Pending User Approvals --}}
        @if($pending_users->count() > 0)
            <div class="lx-card border-amber-300 bg-amber-50/80 p-5">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-bold text-[#172033]">{{ $pending_users->count() }} Pendaftar Menunggu Persetujuan</h3>
                    <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Kelola Pengguna →</a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($pending_users as $pending)
                        <div class="flex items-center justify-between gap-3 bg-white p-3 rounded-xl border border-amber-200">
                            <div>
                                <p class="text-sm font-bold text-[#172033]">{{ $pending->full_name }}</p>
                                <p class="text-xs text-[#64748B]">{{ $pending->email }}</p>
                            </div>
                            <a href="{{ route('admin.approve', $pending->id) }}" class="lx-btn-primary !bg-[#16A34A] hover:!bg-green-700 !py-1.5 !px-3 !text-xs">ACC</a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Charts Row 1: Stock Overview + Inventory Status --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lx-card p-6 lg:col-span-2">
                <h2 class="text-base font-bold text-[#172033]">Stock Overview</h2>
                <p class="text-xs text-[#64748B] mb-4">Kuantitas stok produk saat ini</p>
                <div class="relative h-72 w-full"><canvas id="inventoryOverviewChart"></canvas></div>
            </div>

            <div class="lx-card p-6 flex flex-col justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#172033]">Inventory Status Chart</h2>
                    <p class="text-xs text-[#64748B] mb-4">Distribusi In Stock, Low Stock, Out of Stock</p>
                </div>
                <div class="relative h-56 w-full"><canvas id="stockDistributionChart"></canvas></div>
                <div class="grid grid-cols-3 gap-2 mt-4 text-xs">
                    <div class="p-2 rounded-lg bg-emerald-50 text-[#16A34A] font-semibold text-center">In Stock: {{ $levelCounts[\App\Models\Item::LEVEL_IN_STOCK] }}</div>
                    <div class="p-2 rounded-lg bg-amber-50 text-amber-700 font-semibold text-center">Low Stock: {{ $levelCounts[\App\Models\Item::LEVEL_LOW_STOCK] }}</div>
                    <div class="p-2 rounded-lg bg-red-50 text-[#DC2626] font-semibold text-center">Out: {{ $levelCounts[\App\Models\Item::LEVEL_OUT_OF_STOCK] }}</div>
                </div>
            </div>
        </div>

        {{-- Charts Row 2: Inbound & Outbound Chart + Stock Movement Chart --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="lx-card p-6">
                <h2 class="text-base font-bold text-[#172033]">Inbound and Outbound Chart</h2>
                <p class="text-xs text-[#64748B] mb-4">Perbandingan volume barang masuk &amp; keluar harian</p>
                <div class="relative h-64 w-full"><canvas id="inboundOutboundChart"></canvas></div>
            </div>

            <div class="lx-card p-6">
                <h2 class="text-base font-bold text-[#172033]">Stock Movement Chart</h2>
                <p class="text-xs text-[#64748B] mb-4">Tren pergerakan stok pada rentang tanggal terpilih</p>
                <div class="relative h-64 w-full"><canvas id="movementHistoryChart"></canvas></div>
            </div>
        </div>

        {{-- Operational Widgets: Low Stock, Out of Stock, Pending Adjustments, Notification Summary --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="lx-card p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#172033]">Low Stock &amp; Out of Stock Products</h3>
                    <a href="{{ route('barang.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Kelola Produk →</a>
                </div>

                @if($outOfStockItems->count() === 0 && $lowStockItems->count() === 0)
                    <p class="text-xs text-[#16A34A] font-medium">Seluruh stok produk dalam kondisi aman (In Stock).</p>
                @else
                    <div class="space-y-2 max-h-60 overflow-y-auto">
                        @foreach($outOfStockItems->take(5) as $item)
                            <div class="flex items-center justify-between p-3 rounded-xl bg-red-50/50 border border-red-200">
                                <div>
                                    <p class="text-xs font-bold text-[#172033]">{{ $item->nama_barang }}</p>
                                    <p class="text-[11px] text-[#64748B]">{{ $item->kode_barang }} • Stok: 0</p>
                                </div>
                                <x-stock-level-badge :level="\App\Models\Item::LEVEL_OUT_OF_STOCK" />
                            </div>
                        @endforeach
                        @foreach($lowStockItems->take(5) as $item)
                            <div class="flex items-center justify-between p-3 rounded-xl bg-amber-50/50 border border-amber-200">
                                <div>
                                    <p class="text-xs font-bold text-[#172033]">{{ $item->nama_barang }}</p>
                                    <p class="text-[11px] text-[#64748B]">{{ $item->kode_barang }} • Stok: {{ $item->stok }} (Min: {{ $item->effectiveMinStock($globalMin) }})</p>
                                </div>
                                <x-stock-level-badge :level="\App\Models\Item::LEVEL_LOW_STOCK" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="lx-card p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#172033]">Notification Summary ({{ $unreadNotificationsCount }} Unread)</h3>
                    <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Notification Center →</a>
                </div>
                <div class="divide-y divide-[#E2E8F0]">
                    @forelse($recentNotifications as $notif)
                        <div class="py-2.5 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[#172033]">{{ $notif->title }}</p>
                                <p class="text-xs text-[#64748B] truncate">{{ $notif->message }}</p>
                            </div>
                            <span class="text-[10px] text-[#64748B] whitespace-nowrap">{{ $notif->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-[#64748B] py-4">Belum ada notifikasi terbaru.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Recent Transactions, Pending Adjustments, & Warehouse Activities --}}
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            <div class="lx-card overflow-hidden">
                <div class="p-5 border-b border-[#E2E8F0] flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#172033]">Recent Transactions</h3>
                    <a href="{{ route('admin.transactions.history') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Semua →</a>
                </div>
                <div class="divide-y divide-[#E2E8F0]">
                    @forelse($aktivitas as $tx)
                        <div class="px-5 py-3 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono text-[11px] font-bold text-[#142B4A]">{{ $tx->transaction_code ?? ('TX-' . $tx->id) }}</p>
                                <p class="text-xs font-semibold text-[#172033] truncate">{{ $tx->item->nama_barang ?? '-' }}</p>
                            </div>
                            <span class="lx-badge {{ $tx->jenis === 'masuk' ? 'bg-emerald-50 text-[#16A34A]' : 'bg-red-50 text-[#DC2626]' }}">
                                {{ $tx->jenis === 'masuk' ? '+' : '-' }}{{ $tx->jumlah }}
                            </span>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-[#64748B]">Belum ada transaksi.</div>
                    @endforelse
                </div>
            </div>

            <div class="lx-card overflow-hidden">
                <div class="p-5 border-b border-[#E2E8F0] flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#172033]">Pending Stock Adjustments</h3>
                    <a href="{{ route('admin.adjustments.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Tinjau →</a>
                </div>
                <div class="divide-y divide-[#E2E8F0]">
                    @forelse($pendingAdjustmentsList as $adj)
                        <div class="px-5 py-3">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-[#172033]">{{ $adj->item->nama_barang ?? '-' }}</p>
                                <span class="text-xs font-bold text-[#F59E0B]">{{ $adj->stok_sistem }} → {{ $adj->stok_fisik }}</span>
                            </div>
                            <p class="text-[11px] text-[#64748B] mt-0.5">Oleh {{ $adj->requester->full_name ?? 'Staff' }} • {{ $adj->alasan }}</p>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-[#64748B]">Tidak ada pengajuan pending.</div>
                    @endforelse
                </div>
            </div>

            <div class="lx-card overflow-hidden">
                <div class="p-5 border-b border-[#E2E8F0] flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#172033]">Recent Warehouse Activities</h3>
                    <a href="{{ route('admin.activity-logs.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Semua Log →</a>
                </div>
                <div class="divide-y divide-[#E2E8F0]">
                    @forelse($recentLogs as $log)
                        <div class="px-5 py-3">
                            <p class="text-xs font-semibold text-[#172033]">{{ $log->description }}</p>
                            <p class="text-[11px] text-[#64748B] mt-0.5">{{ $log->user->full_name ?? 'Sistem' }} • {{ $log->created_at->diffForHumans() }}</p>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-[#64748B]">Belum ada aktivitas.</div>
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

            new window.Chart(document.getElementById('inventoryOverviewChart'), {
                type: 'bar',
                data: {
                    labels: overviewLabels,
                    datasets: [{ label: 'Current Stock', data: overviewQty, backgroundColor: '#142B4A', borderRadius: 6, maxBarThickness: 28 }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });

            new window.Chart(document.getElementById('stockDistributionChart'), {
                type: 'doughnut',
                data: {
                    labels: ['In Stock', 'Low Stock', 'Out of Stock'],
                    datasets: [{ data: distValues, backgroundColor: ['#16A34A', '#F59E0B', '#DC2626'], borderWidth: 2, borderColor: '#FFFFFF' }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
            });

            new window.Chart(document.getElementById('inboundOutboundChart'), {
                type: 'bar',
                data: {
                    labels: movementLabels,
                    datasets: [
                        { label: 'Inbound', data: inboundSeries, backgroundColor: '#16A34A', borderRadius: 5 },
                        { label: 'Outbound', data: outboundSeries, backgroundColor: '#DC2626', borderRadius: 5 }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });

            new window.Chart(document.getElementById('movementHistoryChart'), {
                type: 'line',
                data: {
                    labels: movementLabels,
                    datasets: [
                        { label: 'Inbound', data: inboundSeries, borderColor: '#2563EB', backgroundColor: 'rgba(37, 99, 235, 0.12)', tension: 0.3, fill: true },
                        { label: 'Outbound', data: outboundSeries, borderColor: '#DC2626', backgroundColor: 'rgba(220, 38, 38, 0.08)', tension: 0.3, fill: true }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        });
    </script>
    @endpush
</x-app-layout>
