<x-app-layout title="Staff Logistic Dashboard">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-base sm:text-lg font-bold text-[#172033]">Workspace Operasional Gudang</h1>
                <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#2563EB] text-white">STAFF LOGISTIC</span>
            </div>
            <p class="text-xs text-[#64748B] hidden sm:block">Penerimaan barang, pengeluaran, picking &amp; packing, pengiriman, dan cek stok fisik</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('staff.incoming') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">+ Record Inbound</a>
        <a href="{{ route('staff.outgoing') }}" class="lx-btn-primary !py-2 !px-3.5 !text-xs">+ Record Outbound</a>
    </x-slot>

    <div class="space-y-6">
        {{-- Quick Actions Bar --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            <a href="{{ route('staff.incoming') }}" class="lx-card lx-card-hover p-3.5 text-center">
                <p class="text-xs font-bold text-[#16A34A]">Record Inbound</p>
                <p class="text-[11px] text-[#64748B] mt-0.5">Terima barang</p>
            </a>
            <a href="{{ route('staff.outgoing') }}" class="lx-card lx-card-hover p-3.5 text-center">
                <p class="text-xs font-bold text-[#2563EB]">Record Outbound</p>
                <p class="text-[11px] text-[#64748B] mt-0.5">Kirim barang</p>
            </a>
            <a href="#staff-inventory" class="lx-card lx-card-hover p-3.5 text-center">
                <p class="text-xs font-bold text-[#142B4A]">View Inventory</p>
                <p class="text-[11px] text-[#64748B] mt-0.5">Cek stok gudang</p>
            </a>
            <a href="{{ route('staff.stock-checks') }}" class="lx-card lx-card-hover p-3.5 text-center">
                <p class="text-xs font-bold text-[#F59E0B]">Stock Adjustment</p>
                <p class="text-[11px] text-[#64748B] mt-0.5">Ajukan koreksi</p>
            </a>
            <a href="{{ route('staff.history') }}" class="lx-card lx-card-hover p-3.5 text-center col-span-2 sm:col-span-1">
                <p class="text-xs font-bold text-[#172033]">Transaction History</p>
                <p class="text-[11px] text-[#64748B] mt-0.5">Riwayat saya</p>
            </a>
        </div>

        {{-- Operational KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="lx-card p-4 border-l-4 border-l-[#16A34A]">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">My Inbound</span>
                <div class="text-2xl font-extrabold text-[#16A34A] mt-2">{{ $myInboundCount }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Hari ini: +{{ $myInboundToday }} unit</p>
            </div>
            <div class="lx-card p-4 border-l-4 border-l-[#2563EB]">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">My Outbound</span>
                <div class="text-2xl font-extrabold text-[#2563EB] mt-2">{{ $myOutboundCount }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Hari ini: -{{ $myOutboundToday }} unit</p>
            </div>
            <a href="{{ route('staff.picking') }}" class="lx-card lx-card-hover p-4 border-l-4 border-l-[#F59E0B]">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Picking / Packing</span>
                <div class="text-2xl font-extrabold text-[#172033] mt-2">{{ $pendingPicking }}</div>
                <p class="text-[11px] text-[#2563EB] font-semibold mt-1">Buka Antrean →</p>
            </a>
            <a href="{{ route('staff.deliveries') }}" class="lx-card lx-card-hover p-4 border-l-4 border-l-[#142B4A]">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Delivery Status</span>
                <div class="text-2xl font-extrabold text-[#142B4A] mt-2">{{ $activeDeliveries }}</div>
                <p class="text-[11px] text-[#2563EB] font-semibold mt-1">Aktif dikirim →</p>
            </a>
            <a href="{{ route('staff.stock-checks') }}" class="lx-card lx-card-hover p-4 border-l-4 border-l-[#DC2626] col-span-2 lg:col-span-1">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Pending Adjustments</span>
                <div class="text-2xl font-extrabold text-[#172033] mt-2">{{ $myPendingAdjustments }}</div>
                <p class="text-[11px] text-[#2563EB] font-semibold mt-1">Menunggu Admin →</p>
            </a>
        </div>

        {{-- Stock Alerts (Low Stock & Out of Stock) --}}
        @if($outOfStockAlerts->count() > 0 || $lowStockAlerts->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="lx-card border-red-200 bg-red-50/50 p-4">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#DC2626]">Out of Stock Alerts ({{ $outOfStockAlerts->count() }})</h3>
                        <a href="{{ route('staff.dashboard', ['stock_level' => 'Out of Stock']) }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Filter →</a>
                    </div>
                    <div class="space-y-1.5">
                        @forelse($outOfStockAlerts->take(3) as $item)
                            <div class="flex items-center justify-between bg-white px-3 py-2 rounded-lg border border-red-100 text-xs">
                                <span class="font-semibold">{{ $item->nama_barang }}</span>
                                <x-stock-level-badge :level="\App\Models\Item::LEVEL_OUT_OF_STOCK" />
                            </div>
                        @empty
                            <p class="text-xs text-[#64748B]">Tidak ada produk habis.</p>
                        @endforelse
                    </div>
                </div>

                <div class="lx-card border-amber-200 bg-amber-50/50 p-4">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-amber-800">Low Stock Alerts ({{ $lowStockAlerts->count() }})</h3>
                        <a href="{{ route('staff.dashboard', ['stock_level' => 'Low Stock']) }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Filter →</a>
                    </div>
                    <div class="space-y-1.5">
                        @forelse($lowStockAlerts->take(3) as $item)
                            <div class="flex items-center justify-between bg-white px-3 py-2 rounded-lg border border-amber-100 text-xs">
                                <span class="font-semibold">{{ $item->nama_barang }} ({{ $item->stok }})</span>
                                <x-stock-level-badge :level="\App\Models\Item::LEVEL_LOW_STOCK" />
                            </div>
                        @empty
                            <p class="text-xs text-[#64748B]">Tidak ada stok menipis.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif

        {{-- Operational Chart + My Recent Notifications --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lx-card p-6 lg:col-span-2">
                <h2 class="text-base font-bold text-[#172033]">Aktivitas Inbound &amp; Outbound Saya (7 Hari Terakhir)</h2>
                <p class="text-xs text-[#64748B] mb-4">Statistik unit barang yang Anda proses</p>
                <div class="relative h-60 w-full"><canvas id="staffActivityChart"></canvas></div>
            </div>

            <div class="lx-card overflow-hidden flex flex-col">
                <div class="p-5 border-b border-[#E2E8F0] flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#172033]">My Recent Notifications</h2>
                    <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Semua →</a>
                </div>
                <div class="divide-y divide-[#E2E8F0] flex-1">
                    @forelse($myRecentNotifications as $notif)
                        <div class="px-5 py-3 {{ $notif->is_read ? '' : 'bg-blue-50/40' }}">
                            <p class="text-xs font-bold text-[#172033]">{{ $notif->title }}</p>
                            <p class="text-xs text-[#64748B] mt-0.5 line-clamp-2">{{ $notif->message }}</p>
                            <p class="text-[10px] text-[#64748B] mt-1">{{ $notif->created_at->diffForHumans() }}</p>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-[#64748B]">Belum ada notifikasi terbaru.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- My Recent Transactions & My Pending Stock Adjustments --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="lx-card overflow-hidden">
                <div class="p-5 border-b border-[#E2E8F0] flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#172033]">My Recent Transactions</h3>
                    <a href="{{ route('staff.history') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Semua Riwayat →</a>
                </div>
                <div class="divide-y divide-[#E2E8F0]">
                    @forelse($myRecentTransactions as $h)
                        <div class="px-5 py-3 flex items-center justify-between gap-2">
                            <div>
                                <p class="font-mono text-xs font-bold text-[#142B4A]">{{ $h->transaction_code }}</p>
                                <p class="text-xs font-semibold text-[#172033]">{{ $h->product_name }} ({{ $h->previous_stock }} → {{ $h->new_stock }})</p>
                            </div>
                            <span class="lx-badge {{ $h->transaction_type === 'inbound' ? 'bg-emerald-50 text-[#16A34A]' : 'bg-red-50 text-[#DC2626]' }}">
                                {{ strtoupper($h->transaction_type) }} ({{ $h->quantity }})
                            </span>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-[#64748B]">Belum ada transaksi pribadi.</div>
                    @endforelse
                </div>
            </div>

            <div class="lx-card overflow-hidden">
                <div class="p-5 border-b border-[#E2E8F0] flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#172033]">My Pending Stock Adjustment Requests</h3>
                    <a href="{{ route('staff.stock-checks') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Ajukan Baru →</a>
                </div>
                <div class="divide-y divide-[#E2E8F0]">
                    @forelse($myPendingAdjustmentsList as $adj)
                        <div class="px-5 py-3 flex items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold text-[#172033]">{{ $adj->item->nama_barang ?? '-' }}</p>
                                <p class="text-[11px] text-[#64748B]">Sistem: {{ $adj->stok_sistem }} → Diajukan: {{ $adj->stok_fisik }}</p>
                            </div>
                            <span class="lx-badge bg-amber-50 text-amber-700 border border-amber-200">PENDING</span>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-[#64748B]">Tidak ada pengajuan pending.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Inventory Overview Table (Read-Only) --}}
        <div id="staff-inventory" class="lx-card overflow-hidden">
            <div class="p-5 border-b border-[#E2E8F0]">
                <h2 class="text-base font-bold text-[#172033] mb-3">Inventory Overview</h2>
                <form action="{{ route('staff.dashboard') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                    <div>
                        <label for="staff_q" class="lx-label">Cari Produk</label>
                        <input id="staff_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="Kode, nama, atau kategori...">
                    </div>
                    <div>
                        <label for="staff_stock_level" class="lx-label">Stock Status</label>
                        <select id="staff_stock_level" name="stock_level" class="lx-input">
                            <option value="all">Semua Status</option>
                            @foreach(\App\Models\Item::STOCK_LEVELS as $lvl)
                                <option value="{{ $lvl }}" {{ $selectedStockLevel === $lvl ? 'selected' : '' }}>{{ $lvl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="lx-btn-primary">Filter</button>
                        <a href="{{ route('staff.dashboard') }}" class="lx-btn-secondary">Reset Filter</a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode</th>
                            <th class="lx-table-th">Nama Produk</th>
                            <th class="lx-table-th">Kategori</th>
                            <th class="lx-table-th text-center">Stok Aktual</th>
                            <th class="lx-table-th text-center">Stock Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr class="hover:bg-[#F5F7FB]/70">
                                <td class="lx-table-td font-mono text-xs font-bold">{{ $item->kode_barang }}</td>
                                <td class="lx-table-td font-semibold text-[#172033]">{{ $item->nama_barang }}</td>
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $item->kategori ?? '-' }}</td>
                                <td class="lx-table-td text-center font-bold">{{ $item->stok }}</td>
                                <td class="lx-table-td text-center"><x-stock-level-badge :level="$item->getStockLevel($globalMin, $globalMax)" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-[#64748B]">Produk tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
                <div class="p-4 border-t border-[#E2E8F0]">{{ $items->links() }}</div>
            @endif
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const el = document.getElementById('staffActivityChart');
            if (!el || typeof window.Chart === 'undefined') return;

            new window.Chart(el, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($labels) !!},
                    datasets: [
                        { label: 'Inbound (Unit)', data: {!! json_encode($inboundData) !!}, backgroundColor: '#16A34A', borderRadius: 6 },
                        { label: 'Outbound (Unit)', data: {!! json_encode($outboundData) !!}, backgroundColor: '#2563EB', borderRadius: 6 }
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
