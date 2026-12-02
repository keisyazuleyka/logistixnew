<x-app-layout title="Staff Logistic Dashboard">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-base sm:text-lg font-bold text-[#172033]">Workspace Operasional Gudang</h1>
                <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#2563EB] text-white">
                    STAFF LOGISTIC
                </span>
            </div>
            <p class="text-xs text-[#64748B] hidden sm:block">Penerimaan barang, picking &amp; packing, pengiriman, dan cek stok fisik harian</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('staff.incoming') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">
            + Barang Masuk
        </a>
        <a href="{{ route('staff.outgoing') }}" class="lx-btn-primary !py-2 !px-3.5 !text-xs">
            + Barang Keluar
        </a>
    </x-slot>

    <div class="space-y-6">
        {{-- Operational Task Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <a href="{{ route('staff.picking') }}" class="lx-card lx-card-hover p-4 border-l-4 border-l-[#F59E0B]">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Antrean Picking/Packing</span>
                <div class="text-2xl font-extrabold text-[#172033] mt-2">{{ $pendingPicking }}</div>
                <p class="text-[11px] text-[#2563EB] font-semibold mt-1">Buka Antrean →</p>
            </a>

            <a href="{{ route('staff.deliveries') }}" class="lx-card lx-card-hover p-4 border-l-4 border-l-[#2563EB]">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Pengiriman Aktif Saya</span>
                <div class="text-2xl font-extrabold text-[#2563EB] mt-2">{{ $activeDeliveries }}</div>
                <p class="text-[11px] text-[#2563EB] font-semibold mt-1">Kelola Pengiriman →</p>
            </a>

            <div class="lx-card p-4 border-l-4 border-l-[#16A34A]">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Inbound Hari Ini</span>
                <div class="text-2xl font-extrabold text-[#16A34A] mt-2">+{{ $myInboundToday }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Unit yang Anda terima</p>
            </div>

            <div class="lx-card p-4 border-l-4 border-l-[#DC2626]">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Outbound Hari Ini</span>
                <div class="text-2xl font-extrabold text-[#DC2626] mt-2">-{{ $myOutboundToday }}</div>
                <p class="text-[11px] text-[#64748B] mt-1">Unit yang Anda proses</p>
            </div>

            <a href="{{ route('staff.stock-checks') }}" class="lx-card lx-card-hover p-4 border-l-4 border-l-[#142B4A]">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Adjustment Pending</span>
                <div class="text-2xl font-extrabold text-[#172033] mt-2">{{ $myPendingAdjustments }}</div>
                <p class="text-[11px] text-[#2563EB] font-semibold mt-1">Cek Stok Fisik →</p>
            </a>
        </div>

        {{-- Low Stock Notification --}}
        @if($lowStockAlerts->count() > 0)
            <div class="lx-card border-amber-200 bg-amber-50/70 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B] animate-pulse shrink-0"></span>
                    <p class="text-xs sm:text-sm font-semibold text-[#172033]">
                        Perhatian Gudang: Terdapat {{ $lowStockAlerts->count() }} SKU berstatus <strong>LOW STOCK</strong> atau <strong>OUT OF STOCK</strong>.
                    </p>
                </div>
                <a href="{{ route('staff.dashboard', ['stock_level' => 'LOW STOCK']) }}" class="text-xs font-bold text-[#2563EB] hover:underline shrink-0">Filter Stok Menipis →</a>
            </div>
        @endif

        {{-- Operational Chart + Personal Activity Feed --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lx-card p-6 lg:col-span-2">
                <div class="mb-4">
                    <h2 class="text-base font-bold text-[#172033]">Statistik Operasional Saya (7 Hari Terakhir)</h2>
                    <p class="text-xs text-[#64748B]">Jumlah unit barang masuk &amp; keluar yang Anda tangani</p>
                </div>
                <div class="relative h-60 w-full">
                    <canvas id="staffActivityChart"></canvas>
                </div>
            </div>

            <div class="lx-card overflow-hidden flex flex-col">
                <div class="p-5 border-b border-[#E2E8F0] flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#172033]">Aktivitas Terakhir Saya</h2>
                    <a href="{{ route('staff.history') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Riwayat →</a>
                </div>
                <div class="divide-y divide-[#E2E8F0]/70 flex-1">
                    @forelse($myActivities as $act)
                        <div class="px-5 py-3">
                            <p class="text-xs font-semibold text-[#172033]">{{ $act->description }}</p>
                            <p class="text-[11px] text-[#64748B] mt-0.5">{{ $act->created_at->diffForHumans() }}</p>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-[#64748B]">Belum ada aktivitas tercatat.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Inventory Reference Table (Read-Only for Staff Logistic) --}}
        <div class="lx-card overflow-hidden">
            <div class="p-5 border-b border-[#E2E8F0]">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-[#172033]">Informasi Produk &amp; Inventaris Gudang</h2>
                        <p class="text-xs text-[#64748B]">Pantau ketersediaan barang real-time sebelum proses inbound, picking, atau outbound</p>
                    </div>
                </div>

                <form action="{{ route('staff.dashboard') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                    <div>
                        <label for="staff_q" class="lx-label">Cari Produk</label>
                        <input id="staff_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="Kode, nama, atau kategori...">
                    </div>
                    <div>
                        <label for="staff_stock_level" class="lx-label">Stock Level</label>
                        <select id="staff_stock_level" name="stock_level" class="lx-input">
                            <option value="all">Semua Level</option>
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
                            <th class="lx-table-th text-center">Stock Level</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr class="hover:bg-[#F5F7FB]/70">
                                <td class="lx-table-td font-mono text-xs font-bold">{{ $item->kode_barang }}</td>
                                <td class="lx-table-td font-semibold text-[#172033]">{{ $item->nama_barang }}</td>
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $item->kategori ?? '-' }}</td>
                                <td class="lx-table-td text-center font-bold">{{ $item->stok }}</td>
                                <td class="lx-table-td text-center">
                                    <x-stock-level-badge :level="$item->getStockLevel($globalMin, $globalMax)" />
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-[#64748B]">Produk tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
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
                        {
                            label: 'Inbound (Unit)',
                            data: {!! json_encode($inboundData) !!},
                            backgroundColor: '#16A34A',
                            borderRadius: 6
                        },
                        {
                            label: 'Outbound (Unit)',
                            data: {!! json_encode($outboundData) !!},
                            backgroundColor: '#2563EB',
                            borderRadius: 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { title: { display: true, text: 'Tanggal' }, grid: { display: false } },
                        y: { beginAtZero: true, title: { display: true, text: 'Unit' }, ticks: { precision: 0 } }
                    }
                }
            });
        });
    </script>
    @endpush
</x-app-layout>

