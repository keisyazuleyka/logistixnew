<x-app-layout title="Beranda Admin">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Beranda Admin Gudang</h1>
                <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-orange-100 text-[#C2410C]">ADMIN</span>
            </div>
            <p class="text-xs text-[#64748B] hidden sm:block">Ringkasan kondisi stok, arus barang, dan persetujuan gudang</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('laporan.export', 'stok') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Unduh Data (CSV)</a>
        <a href="{{ route('stok.index') }}" class="lx-btn-primary !py-2 !px-3.5 !text-xs">+ Catat Barang</a>
    </x-slot>

    <div class="space-y-6">
        {{-- Filter Periode --}}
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
        }" class="lx-card p-4 sm:p-5">
            <x-date-range-error :dateFilter="$dateFilter" />

            <form action="{{ route('dashboard') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-end gap-4">
                <div class="sm:min-w-[180px]">
                    <label for="dash_start_date" class="lx-label">Dari Tanggal</label>
                    <input id="dash_start_date" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div class="sm:min-w-[180px]">
                    <label for="dash_end_date" class="lx-label">Sampai Tanggal</label>
                    <input id="dash_end_date" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('dashboard') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        {{-- 4 Kartu Ringkasan Utama (Bersih & Lega) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="lx-card lx-card-hover p-5 border-l-4 border-l-[#EA580C]">
                <span class="text-xs font-semibold text-[#64748B]">Total Jenis Barang</span>
                <div class="text-2xl font-extrabold text-[#1E293B] mt-1.5">{{ number_format($total_items) }} <span class="text-sm font-medium text-[#64748B]">jenis</span></div>
                <p class="text-xs text-[#64748B] mt-1">{{ number_format($total_stock) }} total unit tersedia</p>
            </div>

            <div class="lx-card lx-card-hover p-5 border-l-4 border-l-[#F59E0B]">
                <span class="text-xs font-semibold text-[#64748B]">Stok Menipis &amp; Habis</span>
                <div class="text-2xl font-extrabold text-[#EA580C] mt-1.5">
                    {{ number_format($levelCounts[\App\Models\Item::LEVEL_LOW_STOCK] + $levelCounts[\App\Models\Item::LEVEL_OUT_OF_STOCK]) }}
                </div>
                <p class="text-xs text-[#64748B] mt-1">
                    Menipis: {{ number_format($levelCounts[\App\Models\Item::LEVEL_LOW_STOCK]) }} • Habis: {{ number_format($levelCounts[\App\Models\Item::LEVEL_OUT_OF_STOCK]) }}
                </p>
            </div>

            <div class="lx-card lx-card-hover p-5 border-l-4 border-l-[#16A34A]">
                <span class="text-xs font-semibold text-[#64748B]">Arus Transaksi Barang</span>
                <div class="text-2xl font-extrabold text-[#1E293B] mt-1.5">{{ number_format($totalInboundCount + $totalOutboundCount) }} <span class="text-sm font-medium text-[#64748B]">transaksi</span></div>
                <p class="text-xs text-[#64748B] mt-1">
                    Masuk: <span class="text-[#16A34A] font-semibold">+{{ number_format($totalMasuk) }}</span> ({{ $totalInboundCount }}) • Keluar: <span class="text-[#DC2626] font-semibold">-{{ number_format($totalKeluar) }}</span> ({{ $totalOutboundCount }})
                </p>
            </div>

            <div class="lx-card lx-card-hover p-5 border-l-4 border-l-slate-700">
                <span class="text-xs font-semibold text-[#64748B]">Menunggu Persetujuan</span>
                <div class="text-2xl font-extrabold text-[#1E293B] mt-1.5">{{ number_format($pending_adjustments) }} <span class="text-sm font-medium text-[#64748B]">pengajuan</span></div>
                <p class="text-xs text-[#64748B] mt-1">Total mitra supplier: {{ number_format($total_suppliers) }}</p>
            </div>
        </div>

        {{-- Pendaftar Menunggu Persetujuan --}}
        @if($pending_users->count() > 0)
            <div class="lx-card border-orange-300 bg-orange-50/70 p-5">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-bold text-[#1E293B]">{{ $pending_users->count() }} Akun Baru Menunggu Persetujuan</h3>
                    <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Kelola Pengguna →</a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($pending_users as $pending)
                        <div class="flex items-center justify-between gap-3 bg-white p-3 rounded-xl border border-orange-200">
                            <div>
                                <p class="text-sm font-bold text-[#1E293B]">{{ $pending->full_name }}</p>
                                <p class="text-xs text-[#64748B]">{{ $pending->email }}</p>
                            </div>
                            <a href="{{ route('admin.approve', $pending->id) }}" class="lx-btn-primary !bg-[#16A34A] hover:!bg-green-700 !py-1.5 !px-3 !text-xs">Setujui</a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- 2 Grafik Utama Berdampingan (Dengan Pilihan Tab agar Tidak Padat) --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div x-data="{ chartTab: 'movement' }" class="lx-card p-6 lg:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-[#1E293B]">Grafik Aktivitas Gudang</h2>
                        <p class="text-xs text-[#64748B]">Pantau barang masuk, keluar, dan jumlah stok per barang</p>
                    </div>
                    <div class="inline-flex p-1 rounded-xl bg-[#FFF7ED] border border-orange-100">
                        <button type="button" @click="chartTab = 'movement'"
                                :class="chartTab === 'movement' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#64748B] hover:text-[#EA580C]'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                            Masuk &amp; Keluar
                        </button>
                        <button type="button" @click="chartTab = 'overview'"
                                :class="chartTab === 'overview' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#64748B] hover:text-[#EA580C]'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                            Stok per Barang
                        </button>
                    </div>
                </div>

                <div x-show="chartTab === 'movement'" class="relative h-72 w-full">
                    <canvas id="inboundOutboundChart"></canvas>
                </div>
                <div x-show="chartTab === 'overview'" x-cloak class="relative h-72 w-full">
                    <canvas id="inventoryOverviewChart"></canvas>
                </div>
            </div>

            <div class="lx-card p-6 flex flex-col justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#1E293B]">Kondisi Stok Gudang</h2>
                    <p class="text-xs text-[#64748B] mb-4">Perbandingan stok tersedia, menipis, dan habis</p>
                </div>
                <div class="relative h-56 w-full"><canvas id="stockDistributionChart"></canvas></div>
                <div class="grid grid-cols-3 gap-2 mt-4 text-xs">
                    <div class="p-2 rounded-lg bg-emerald-50 text-[#16A34A] font-semibold text-center">Tersedia: {{ $levelCounts[\App\Models\Item::LEVEL_IN_STOCK] }}</div>
                    <div class="p-2 rounded-lg bg-orange-50 text-[#EA580C] font-semibold text-center">Menipis: {{ $levelCounts[\App\Models\Item::LEVEL_LOW_STOCK] }}</div>
                    <div class="p-2 rounded-lg bg-red-50 text-[#DC2626] font-semibold text-center">Habis: {{ $levelCounts[\App\Models\Item::LEVEL_OUT_OF_STOCK] }}</div>
                </div>
            </div>
        </div>

        {{-- 2 Panel Ringkas Bawah (Menggunakan Tab agar Tidak Penuh) --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Panel Kiri: Perlu Perhatian --}}
            <div x-data="{ leftTab: 'stock' }" class="lx-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-orange-100 pb-3">
                    <h3 class="text-base font-bold text-[#1E293B]">Perlu Perhatian</h3>
                    <div class="inline-flex p-1 rounded-xl bg-[#FFF7ED] border border-orange-100">
                        <button type="button" @click="leftTab = 'stock'"
                                :class="leftTab === 'stock' ? 'bg-[#EA580C] text-white' : 'text-[#64748B]'"
                                class="px-3 py-1 rounded-lg text-xs font-semibold transition">
                            Stok Menipis ({{ $outOfStockItems->count() + $lowStockItems->count() }})
                        </button>
                        <button type="button" @click="leftTab = 'adjustments'"
                                :class="leftTab === 'adjustments' ? 'bg-[#EA580C] text-white' : 'text-[#64748B]'"
                                class="px-3 py-1 rounded-lg text-xs font-semibold transition">
                            Pengajuan Stok ({{ $pending_adjustments }})
                        </button>
                    </div>
                </div>

                <div x-show="leftTab === 'stock'" class="space-y-2.5 max-h-64 overflow-y-auto">
                    @if($outOfStockItems->count() === 0 && $lowStockItems->count() === 0)
                        <p class="text-xs text-[#16A34A] font-medium py-4">Semua stok barang dalam kondisi aman.</p>
                    @else
                        @foreach($outOfStockItems->take(5) as $item)
                            <div class="flex items-center justify-between p-3 rounded-xl bg-red-50/50 border border-red-200">
                                <div>
                                    <p class="text-xs font-bold text-[#1E293B]">{{ $item->nama_barang }}</p>
                                    <p class="text-[11px] text-[#64748B]">{{ $item->kode_barang }} • Stok: 0</p>
                                </div>
                                <x-stock-level-badge :level="\App\Models\Item::LEVEL_OUT_OF_STOCK" />
                            </div>
                        @endforeach
                        @foreach($lowStockItems->take(5) as $item)
                            <div class="flex items-center justify-between p-3 rounded-xl bg-orange-50/70 border border-orange-200">
                                <div>
                                    <p class="text-xs font-bold text-[#1E293B]">{{ $item->nama_barang }}</p>
                                    <p class="text-[11px] text-[#64748B]">{{ $item->kode_barang }} • Stok: {{ $item->stok }} (Min: {{ $item->effectiveMinStock($globalMin) }})</p>
                                </div>
                                <x-stock-level-badge :level="\App\Models\Item::LEVEL_LOW_STOCK" />
                            </div>
                        @endforeach
                    @endif
                    <div class="pt-1 text-right">
                        <a href="{{ route('barang.index') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Kelola Data Barang →</a>
                    </div>
                </div>

                <div x-show="leftTab === 'adjustments'" x-cloak class="space-y-2.5 max-h-64 overflow-y-auto">
                    @forelse($pendingAdjustmentsList as $adj)
                        <div class="p-3 rounded-xl bg-orange-50/40 border border-orange-100">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-[#1E293B]">{{ $adj->item->nama_barang ?? '-' }}</p>
                                <span class="text-xs font-bold text-[#EA580C]">{{ $adj->stok_sistem }} → {{ $adj->stok_fisik }}</span>
                            </div>
                            <p class="text-[11px] text-[#64748B] mt-0.5">Oleh {{ $adj->requester->full_name ?? 'Staff' }} • {{ $adj->alasan }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-[#64748B] py-4">Tidak ada pengajuan penyesuaian stok yang menunggu.</p>
                    @endforelse
                    <div class="pt-1 text-right">
                        <a href="{{ route('admin.adjustments.index') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Tinjau Semua Pengajuan →</a>
                    </div>
                </div>
            </div>

            {{-- Panel Kanan: Transaksi & Notifikasi --}}
            <div x-data="{ rightTab: 'tx' }" class="lx-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-orange-100 pb-3">
                    <h3 class="text-base font-bold text-[#1E293B]">Aktivitas Terbaru</h3>
                    <div class="inline-flex p-1 rounded-xl bg-[#FFF7ED] border border-orange-100">
                        <button type="button" @click="rightTab = 'tx'"
                                :class="rightTab === 'tx' ? 'bg-[#EA580C] text-white' : 'text-[#64748B]'"
                                class="px-3 py-1 rounded-lg text-xs font-semibold transition">
                            Transaksi
                        </button>
                        <button type="button" @click="rightTab = 'notif'"
                                :class="rightTab === 'notif' ? 'bg-[#EA580C] text-white' : 'text-[#64748B]'"
                                class="px-3 py-1 rounded-lg text-xs font-semibold transition">
                            Notifikasi ({{ $unreadNotificationsCount }})
                        </button>
                        <button type="button" @click="rightTab = 'logs'"
                                :class="rightTab === 'logs' ? 'bg-[#EA580C] text-white' : 'text-[#64748B]'"
                                class="px-3 py-1 rounded-lg text-xs font-semibold transition">
                            Log
                        </button>
                    </div>
                </div>

                <div x-show="rightTab === 'tx'" class="divide-y divide-slate-100 max-h-64 overflow-y-auto">
                    @forelse($aktivitas as $tx)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono text-[11px] font-bold text-[#EA580C]">{{ $tx->transaction_code ?? ('TX-' . $tx->id) }}</p>
                                <p class="text-xs font-semibold text-[#1E293B] truncate">{{ $tx->item->nama_barang ?? '-' }}</p>
                            </div>
                            <span class="lx-badge {{ $tx->jenis === 'masuk' ? 'bg-emerald-50 text-[#16A34A]' : 'bg-red-50 text-[#DC2626]' }}">
                                {{ $tx->jenis === 'masuk' ? '+' : '-' }}{{ $tx->jumlah }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-[#64748B] py-4">Belum ada transaksi.</p>
                    @endforelse
                    <div class="pt-2 text-right">
                        <a href="{{ route('admin.transactions.history') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Lihat Riwayat Transaksi →</a>
                    </div>
                </div>

                <div x-show="rightTab === 'notif'" x-cloak class="divide-y divide-slate-100 max-h-64 overflow-y-auto">
                    @forelse($recentNotifications as $notif)
                        <div class="py-2.5 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[#1E293B]">{{ $notif->title }}</p>
                                <p class="text-xs text-[#64748B] truncate">{{ $notif->message }}</p>
                            </div>
                            <span class="text-[10px] text-[#64748B] whitespace-nowrap">{{ $notif->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-[#64748B] py-4">Belum ada notifikasi terbaru.</p>
                    @endforelse
                    <div class="pt-2 text-right">
                        <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Buka Pusat Notifikasi →</a>
                    </div>
                </div>

                <div x-show="rightTab === 'logs'" x-cloak class="divide-y divide-slate-100 max-h-64 overflow-y-auto">
                    @forelse($recentLogs as $log)
                        <div class="py-2.5">
                            <p class="text-xs font-semibold text-[#1E293B]">{{ $log->description }}</p>
                            <p class="text-[11px] text-[#64748B] mt-0.5">{{ $log->user->full_name ?? 'Sistem' }} • {{ $log->created_at->diffForHumans() }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-[#64748B] py-4">Belum ada catatan aktivitas.</p>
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
                        { label: 'Barang Keluar', data: outboundSeries, backgroundColor: '#1E293B', borderRadius: 5 }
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
                    datasets: [{ label: 'Stok Saat Ini', data: overviewQty, backgroundColor: '#F97316', borderRadius: 6, maxBarThickness: 28 }]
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
                    datasets: [{ data: distValues, backgroundColor: ['#16A34A', '#F97316', '#DC2626'], borderWidth: 2, borderColor: '#FFFFFF' }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
            });
        });
    </script>
    @endpush
</x-app-layout>
