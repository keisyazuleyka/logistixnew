<x-app-layout title="Beranda Admin">
    <x-slot name="header">
        <div class="flex items-center gap-2.5">
            <h1 class="text-base sm:text-lg font-bold text-[#142B4A]">Beranda Admin Gudang</h1>
            <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#142B4A] text-white">ADMIN</span>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('laporan.index') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Laporan</a>
        <a href="{{ route('stok.index') }}" class="lx-btn-primary !py-2 !px-3.5 !text-xs">+ Catat Stok</a>
    </x-slot>

    <div class="space-y-5">
        {{-- 4 Kartu Ringkasan Minimalis (Putih + Aksen Oren & Navy) --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="lx-card p-5">
                <span class="text-xs font-medium text-slate-500">Total Barang</span>
                <div class="text-2xl font-extrabold text-[#142B4A] mt-1">{{ number_format($total_items) }} <span class="text-xs font-normal text-slate-400">jenis</span></div>
                <p class="text-xs text-slate-500 mt-1">{{ number_format($total_stock) }} unit tersedia</p>
            </div>

            <div class="lx-card p-5">
                <span class="text-xs font-medium text-slate-500">Stok Menipis / Habis</span>
                <div class="text-2xl font-extrabold text-[#EA580C] mt-1">
                    {{ number_format($levelCounts[\App\Models\Item::LEVEL_LOW_STOCK] + $levelCounts[\App\Models\Item::LEVEL_OUT_OF_STOCK]) }}
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Menipis: {{ number_format($levelCounts[\App\Models\Item::LEVEL_LOW_STOCK]) }} • Habis: {{ number_format($levelCounts[\App\Models\Item::LEVEL_OUT_OF_STOCK]) }}
                </p>
            </div>

            <div class="lx-card p-5">
                <span class="text-xs font-medium text-slate-500">Transaksi Periode</span>
                <div class="text-2xl font-extrabold text-[#142B4A] mt-1">{{ number_format($totalInboundCount + $totalOutboundCount) }}</div>
                <p class="text-xs text-slate-500 mt-1">
                    Masuk +{{ number_format($totalMasuk) }} • Keluar -{{ number_format($totalKeluar) }}
                </p>
            </div>

            <div class="lx-card p-5">
                <span class="text-xs font-medium text-slate-500">Menunggu Persetujuan</span>
                <div class="text-2xl font-extrabold text-[#142B4A] mt-1">{{ number_format($pending_adjustments) }}</div>
                <p class="text-xs text-slate-500 mt-1">{{ number_format($total_suppliers) }} supplier terdaftar</p>
            </div>
        </div>

        {{-- Pendaftar Menunggu Persetujuan --}}
        @if($pending_users->count() > 0)
            <div class="lx-card border-orange-200 bg-orange-50/40 p-4 sm:p-5">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-bold text-[#142B4A]">{{ $pending_users->count() }} Akun Baru Menunggu Persetujuan</h3>
                    <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Kelola Pengguna →</a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($pending_users as $pending)
                        <div class="flex items-center justify-between gap-3 bg-white p-3 rounded-xl border border-slate-200">
                            <div>
                                <p class="text-sm font-bold text-[#0F172A]">{{ $pending->full_name }}</p>
                                <p class="text-xs text-slate-500">{{ $pending->email }}</p>
                            </div>
                            <a href="{{ route('admin.approve', $pending->id) }}" class="lx-btn-primary !py-1.5 !px-3 !text-xs">Setujui</a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Filter Tanggal Ringkas + 2 Grafik Bersih --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div x-data="{
                chartTab: 'movement',
                startDate: @js(request('start_date', '')),
                endDate: @js(request('end_date', '')),
                dateError: @js($dateFilter['error'] ?? ''),
                validateSubmit(e) {
                    this.dateError = '';
                    if (this.startDate && this.endDate && this.endDate < this.startDate) {
                        e.preventDefault();
                        this.dateError = '{{ \App\Support\DateRangeFilter::INVALID_RANGE_MESSAGE }}';
                    }
                }
            }" class="lx-card p-5 sm:p-6 lg:col-span-2 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-[#142B4A]">Grafik Aktivitas Gudang</h2>
                        <p class="text-xs text-slate-500">Barang masuk, keluar, dan posisi stok</p>
                    </div>
                    <div class="inline-flex p-1 rounded-xl bg-slate-100">
                        <button type="button" @click="chartTab = 'movement'"
                                :class="chartTab === 'movement' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-slate-600 hover:text-[#142B4A]'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                            Masuk &amp; Keluar
                        </button>
                        <button type="button" @click="chartTab = 'overview'"
                                :class="chartTab === 'overview' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-slate-600 hover:text-[#142B4A]'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                            Stok per Barang
                        </button>
                    </div>
                </div>

                <x-date-range-error :dateFilter="$dateFilter" />

                <form action="{{ route('dashboard') }}" method="GET" @submit="validateSubmit($event)" class="flex flex-wrap items-center gap-2 pt-1 pb-2 border-b border-slate-100">
                    <input type="date" name="start_date" x-model="startDate" aria-label="Dari Tanggal" class="lx-input !w-auto !py-1.5 !text-xs">
                    <span class="text-xs text-slate-400">s/d</span>
                    <input type="date" name="end_date" x-model="endDate" aria-label="Sampai Tanggal" class="lx-input !w-auto !py-1.5 !text-xs">
                    <button type="submit" class="lx-btn-navy !py-1.5 !px-3 !text-xs">Terapkan</button>
                    @if(request()->filled('start_date') || request()->filled('end_date'))
                        <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-[#EA580C] hover:underline px-2">Reset</a>
                    @endif
                </form>

                <div x-show="chartTab === 'movement'" class="relative h-64 w-full">
                    <canvas id="inboundOutboundChart"></canvas>
                </div>
                <div x-show="chartTab === 'overview'" x-cloak class="relative h-64 w-full">
                    <canvas id="inventoryOverviewChart"></canvas>
                </div>
            </div>

            <div class="lx-card p-5 sm:p-6 flex flex-col justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#142B4A]">Kondisi Stok Gudang</h2>
                    <p class="text-xs text-slate-500 mb-4">Ringkasan status ketersediaan barang</p>
                </div>
                <div class="relative h-52 w-full"><canvas id="stockDistributionChart"></canvas></div>
                <div class="grid grid-cols-3 gap-2 mt-4 text-xs">
                    <div class="p-2 rounded-lg bg-slate-50 text-[#16A34A] font-semibold text-center border border-slate-200/70">Tersedia: {{ $levelCounts[\App\Models\Item::LEVEL_IN_STOCK] }}</div>
                    <div class="p-2 rounded-lg bg-slate-50 text-[#EA580C] font-semibold text-center border border-slate-200/70">Menipis: {{ $levelCounts[\App\Models\Item::LEVEL_LOW_STOCK] }}</div>
                    <div class="p-2 rounded-lg bg-slate-50 text-[#DC2626] font-semibold text-center border border-slate-200/70">Habis: {{ $levelCounts[\App\Models\Item::LEVEL_OUT_OF_STOCK] }}</div>
                </div>
            </div>
        </div>

        {{-- 2 Panel Ringkas Bawah --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div x-data="{ leftTab: 'stock' }" class="lx-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                    <h3 class="text-sm font-bold text-[#142B4A]">Perlu Perhatian</h3>
                    <div class="inline-flex p-1 rounded-xl bg-slate-100">
                        <button type="button" @click="leftTab = 'stock'"
                                :class="leftTab === 'stock' ? 'bg-[#EA580C] text-white' : 'text-slate-600'"
                                class="px-3 py-1 rounded-lg text-xs font-semibold transition">
                            Stok Menipis ({{ $outOfStockItems->count() + $lowStockItems->count() }})
                        </button>
                        <button type="button" @click="leftTab = 'adjustments'"
                                :class="leftTab === 'adjustments' ? 'bg-[#EA580C] text-white' : 'text-slate-600'"
                                class="px-3 py-1 rounded-lg text-xs font-semibold transition">
                            Pengajuan ({{ $pending_adjustments }})
                        </button>
                    </div>
                </div>

                <div x-show="leftTab === 'stock'" class="space-y-2 max-h-60 overflow-y-auto">
                    @if($outOfStockItems->count() === 0 && $lowStockItems->count() === 0)
                        <p class="text-xs text-[#16A34A] font-medium py-4">Semua stok barang dalam kondisi aman.</p>
                    @else
                        @foreach($outOfStockItems->take(4) as $item)
                            <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                                <div>
                                    <p class="text-xs font-bold text-[#0F172A]">{{ $item->nama_barang }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $item->kode_barang }} • Stok: 0</p>
                                </div>
                                <x-stock-level-badge :level="\App\Models\Item::LEVEL_OUT_OF_STOCK" />
                            </div>
                        @endforeach
                        @foreach($lowStockItems->take(4) as $item)
                            <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                                <div>
                                    <p class="text-xs font-bold text-[#0F172A]">{{ $item->nama_barang }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $item->kode_barang }} • Stok: {{ $item->stok }} (Min: {{ $item->effectiveMinStock($globalMin) }})</p>
                                </div>
                                <x-stock-level-badge :level="\App\Models\Item::LEVEL_LOW_STOCK" />
                            </div>
                        @endforeach
                    @endif
                    <div class="pt-1 text-right">
                        <a href="{{ route('barang.index') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Kelola Data Barang →</a>
                    </div>
                </div>

                <div x-show="leftTab === 'adjustments'" x-cloak class="space-y-2 max-h-60 overflow-y-auto">
                    @forelse($pendingAdjustmentsList as $adj)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-[#0F172A]">{{ $adj->item->nama_barang ?? '-' }}</p>
                                <span class="text-xs font-bold text-[#EA580C]">{{ $adj->stok_sistem }} → {{ $adj->stok_fisik }}</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">Oleh {{ $adj->requester->full_name ?? 'Staff' }} • {{ $adj->alasan }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 py-4">Tidak ada pengajuan penyesuaian stok yang menunggu.</p>
                    @endforelse
                    <div class="pt-1 text-right">
                        <a href="{{ route('admin.adjustments.index') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Tinjau Semua Pengajuan →</a>
                    </div>
                </div>
            </div>

            <div x-data="{ rightTab: 'tx' }" class="lx-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                    <h3 class="text-sm font-bold text-[#142B4A]">Aktivitas Terbaru</h3>
                    <div class="inline-flex p-1 rounded-xl bg-slate-100">
                        <button type="button" @click="rightTab = 'tx'"
                                :class="rightTab === 'tx' ? 'bg-[#EA580C] text-white' : 'text-slate-600'"
                                class="px-3 py-1 rounded-lg text-xs font-semibold transition">
                            Transaksi
                        </button>
                        <button type="button" @click="rightTab = 'notif'"
                                :class="rightTab === 'notif' ? 'bg-[#EA580C] text-white' : 'text-slate-600'"
                                class="px-3 py-1 rounded-lg text-xs font-semibold transition">
                            Notifikasi ({{ $unreadNotificationsCount }})
                        </button>
                        <button type="button" @click="rightTab = 'logs'"
                                :class="rightTab === 'logs' ? 'bg-[#EA580C] text-white' : 'text-slate-600'"
                                class="px-3 py-1 rounded-lg text-xs font-semibold transition">
                            Log
                        </button>
                    </div>
                </div>

                <div x-show="rightTab === 'tx'" class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
                    @forelse($aktivitas as $tx)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono text-[11px] font-bold text-[#142B4A]">{{ $tx->transaction_code ?? ('TX-' . $tx->id) }}</p>
                                <p class="text-xs font-semibold text-[#0F172A] truncate">{{ $tx->item->nama_barang ?? '-' }}</p>
                            </div>
                            <span class="lx-badge {{ $tx->jenis === 'masuk' ? 'bg-emerald-50 text-[#16A34A]' : 'bg-red-50 text-[#DC2626]' }}">
                                {{ $tx->jenis === 'masuk' ? '+' : '-' }}{{ $tx->jumlah }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 py-4">Belum ada transaksi.</p>
                    @endforelse
                    <div class="pt-2 text-right">
                        <a href="{{ route('admin.transactions.history') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Lihat Riwayat Transaksi →</a>
                    </div>
                </div>

                <div x-show="rightTab === 'notif'" x-cloak class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
                    @forelse($recentNotifications as $notif)
                        <div class="py-2.5 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[#0F172A]">{{ $notif->title }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ $notif->message }}</p>
                            </div>
                            <span class="text-[10px] text-slate-400 whitespace-nowrap">{{ $notif->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 py-4">Belum ada notifikasi terbaru.</p>
                    @endforelse
                    <div class="pt-2 text-right">
                        <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Buka Pusat Notifikasi →</a>
                    </div>
                </div>

                <div x-show="rightTab === 'logs'" x-cloak class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
                    @forelse($recentLogs as $log)
                        <div class="py-2.5">
                            <p class="text-xs font-semibold text-[#0F172A]">{{ $log->description }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $log->user->full_name ?? 'Sistem' }} • {{ $log->created_at->diffForHumans() }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 py-4">Belum ada catatan aktivitas.</p>
                    @endforelse
                    <div class="pt-2 text-right">
                        <a href="{{ route('admin.activity-logs.index') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Lihat Semua Log →</a>
                    </div>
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

            new window.Chart(document.getElementById('inboundOutboundChart'), {
                type: 'bar',
                data: {
                    labels: movementLabels,
                    datasets: [
                        { label: 'Barang Masuk', data: inboundSeries, backgroundColor: '#EA580C', borderRadius: 5 },
                        { label: 'Barang Keluar', data: outboundSeries, backgroundColor: '#142B4A', borderRadius: 5 }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });

            new window.Chart(document.getElementById('inventoryOverviewChart'), {
                type: 'bar',
                data: {
                    labels: overviewLabels,
                    datasets: [{ label: 'Stok Saat Ini', data: overviewQty, backgroundColor: '#142B4A', borderRadius: 6, maxBarThickness: 28 }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });

            new window.Chart(document.getElementById('stockDistributionChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Stok Tersedia', 'Stok Menipis', 'Stok Habis'],
                    datasets: [{ data: distValues, backgroundColor: ['#16A34A', '#EA580C', '#DC2626'], borderWidth: 2, borderColor: '#FFFFFF' }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
            });
        });
    </script>
    @endpush
</x-app-layout>
