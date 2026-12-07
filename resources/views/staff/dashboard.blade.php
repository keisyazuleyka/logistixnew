<x-app-layout title="Beranda Staff Gudang">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Beranda Staff Gudang</h1>
                <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#EA580C] text-white">STAFF GUDANG</span>
            </div>
            <p class="text-xs text-[#64748B] hidden sm:block">Catat barang masuk, barang keluar, pengemasan, pengiriman, dan cek stok fisik</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('staff.daily-report') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Laporan Harian</a>
        <a href="{{ route('staff.incoming') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">+ Stok Masuk</a>
        <a href="{{ route('staff.outgoing') }}" class="lx-btn-primary !py-2 !px-3.5 !text-xs">- Stok Keluar</a>
    </x-slot>

    <div class="space-y-6">
        {{-- 4 Kartu Tugas Utama Staff Gudang --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('staff.incoming') }}" class="lx-card lx-card-hover p-5 border-l-4 border-l-[#16A34A] block">
                <span class="text-xs font-semibold text-[#64748B]">Input Stok Masuk</span>
                <div class="text-2xl font-extrabold text-[#16A34A] mt-1.5">{{ $myInboundCount }} <span class="text-sm font-medium text-[#64748B]">transaksi</span></div>
                <p class="text-xs text-[#64748B] mt-1">Hari ini: +{{ $myInboundToday }} unit dari supplier →</p>
            </a>

            <a href="{{ route('staff.outgoing') }}" class="lx-card lx-card-hover p-5 border-l-4 border-l-[#EA580C] block">
                <span class="text-xs font-semibold text-[#64748B]">Input Stok Keluar</span>
                <div class="text-2xl font-extrabold text-[#EA580C] mt-1.5">{{ $myOutboundCount }} <span class="text-sm font-medium text-[#64748B]">transaksi</span></div>
                <p class="text-xs text-[#64748B] mt-1">Hari ini: -{{ $myOutboundToday }} unit diambil/dikirim →</p>
            </a>

            <a href="{{ route('staff.items') }}" class="lx-card lx-card-hover p-5 border-l-4 border-l-[#F59E0B] block">
                <span class="text-xs font-semibold text-[#64748B]">Daftar Barang (Cek Stok)</span>
                <div class="text-2xl font-extrabold text-[#1E293B] mt-1.5">{{ $items->total() }} <span class="text-sm font-medium text-[#64748B]">jenis</span></div>
                <p class="text-xs text-[#EA580C] font-semibold mt-1">Mode hanya baca / cek stok →</p>
            </a>

            <a href="{{ route('staff.daily-report') }}" class="lx-card lx-card-hover p-5 border-l-4 border-l-slate-700 block">
                <span class="text-xs font-semibold text-[#64748B]">Laporan Mutasi Harian</span>
                <div class="text-lg font-extrabold text-[#1E293B] mt-2">Lihat &amp; Cetak</div>
                <p class="text-xs text-[#64748B] mt-1">{{ $pendingPicking }} kemas • {{ $activeDeliveries }} dikirim →</p>
            </a>
        </div>

        {{-- Peringatan Stok Menipis & Habis --}}
        @if($outOfStockAlerts->count() > 0 || $lowStockAlerts->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="lx-card border-red-200 bg-red-50/50 p-4">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#DC2626]">Barang Stok Habis ({{ $outOfStockAlerts->count() }})</h3>
                        <a href="{{ route('staff.dashboard', ['stock_level' => \App\Models\Item::LEVEL_OUT_OF_STOCK]) }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Lihat →</a>
                    </div>
                    <div class="space-y-1.5">
                        @forelse($outOfStockAlerts->take(3) as $item)
                            <div class="flex items-center justify-between bg-white px-3 py-2 rounded-lg border border-red-100 text-xs">
                                <span class="font-semibold">{{ $item->nama_barang }}</span>
                                <x-stock-level-badge :level="\App\Models\Item::LEVEL_OUT_OF_STOCK" />
                            </div>
                        @empty
                            <p class="text-xs text-[#64748B]">Tidak ada barang habis.</p>
                        @endforelse
                    </div>
                </div>

                <div class="lx-card border-orange-200 bg-orange-50/60 p-4">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#C2410C]">Barang Stok Menipis ({{ $lowStockAlerts->count() }})</h3>
                        <a href="{{ route('staff.dashboard', ['stock_level' => \App\Models\Item::LEVEL_LOW_STOCK]) }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Lihat →</a>
                    </div>
                    <div class="space-y-1.5">
                        @forelse($lowStockAlerts->take(3) as $item)
                            <div class="flex items-center justify-between bg-white px-3 py-2 rounded-lg border border-orange-100 text-xs">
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

        {{-- Grafik Aktivitas + Tab Ringkas (Notifikasi / Riwayat / Cek Stok) --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lx-card p-6 lg:col-span-2">
                <h2 class="text-base font-bold text-[#1E293B]">Aktivitas Saya (7 Hari Terakhir)</h2>
                <p class="text-xs text-[#64748B] mb-4">Jumlah barang masuk dan barang keluar yang Anda proses</p>
                <div class="relative h-64 w-full"><canvas id="staffActivityChart"></canvas></div>
            </div>

            <div x-data="{ tab: 'notif' }" class="lx-card p-5 flex flex-col justify-between space-y-4">
                <div>
                    <div class="inline-flex w-full p-1 rounded-xl bg-[#FFF7ED] border border-orange-100 mb-3">
                        <button type="button" @click="tab = 'notif'" :class="tab === 'notif' ? 'bg-[#EA580C] text-white' : 'text-[#64748B]'" class="flex-1 py-1.5 rounded-lg text-xs font-semibold transition">Notifikasi</button>
                        <button type="button" @click="tab = 'tx'" :class="tab === 'tx' ? 'bg-[#EA580C] text-white' : 'text-[#64748B]'" class="flex-1 py-1.5 rounded-lg text-xs font-semibold transition">Riwayat</button>
                        <button type="button" @click="tab = 'adj'" :class="tab === 'adj' ? 'bg-[#EA580C] text-white' : 'text-[#64748B]'" class="flex-1 py-1.5 rounded-lg text-xs font-semibold transition">Cek Stok</button>
                    </div>

                    <div x-show="tab === 'notif'" class="divide-y divide-slate-100 max-h-52 overflow-y-auto">
                        @forelse($myRecentNotifications as $notif)
                            <div class="py-2.5">
                                <p class="text-xs font-bold text-[#1E293B]">{{ $notif->title }}</p>
                                <p class="text-xs text-[#64748B] mt-0.5 line-clamp-2">{{ $notif->message }}</p>
                                <p class="text-[10px] text-[#64748B] mt-0.5">{{ $notif->created_at->diffForHumans() }}</p>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-[#64748B]">Belum ada notifikasi.</p>
                        @endforelse
                    </div>

                    <div x-show="tab === 'tx'" x-cloak class="divide-y divide-slate-100 max-h-52 overflow-y-auto">
                        @forelse($myRecentTransactions as $h)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-mono text-xs font-bold text-[#EA580C]">{{ $h->transaction_code }}</p>
                                    <p class="text-xs font-semibold text-[#1E293B] truncate">{{ $h->product_name }}</p>
                                </div>
                                <span class="lx-badge {{ $h->transaction_type === 'inbound' ? 'bg-emerald-50 text-[#16A34A]' : 'bg-red-50 text-[#DC2626]' }}">
                                    {{ $h->transaction_type === 'inbound' ? '+' : '-' }}{{ $h->quantity }}
                                </span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-[#64748B]">Belum ada riwayat transaksi.</p>
                        @endforelse
                    </div>

                    <div x-show="tab === 'adj'" x-cloak class="divide-y divide-slate-100 max-h-52 overflow-y-auto">
                        @forelse($myPendingAdjustmentsList as $adj)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold text-[#1E293B]">{{ $adj->item->nama_barang ?? '-' }}</p>
                                    <p class="text-[11px] text-[#64748B]">Sistem: {{ $adj->stok_sistem }} → Fisik: {{ $adj->stok_fisik }}</p>
                                </div>
                                <span class="lx-badge bg-orange-50 text-[#EA580C] border border-orange-200">MENUNGGU</span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-[#64748B]">Tidak ada pengajuan pending.</p>
                        @endforelse
                    </div>
                </div>

                <div class="pt-2 border-t border-orange-100 flex justify-between text-xs font-semibold">
                    <a href="{{ route('staff.stock-checks') }}" class="text-[#64748B] hover:text-[#EA580C]">Ajukan Cek Stok</a>
                    <a href="{{ route('staff.history') }}" class="text-[#EA580C] hover:underline">Lihat Riwayat →</a>
                </div>
            </div>
        </div>

        {{-- Daftar Stok Barang Gudang --}}
        <div id="staff-inventory" class="lx-card overflow-hidden">
            <div class="p-5 border-b border-orange-100">
                <h2 class="text-base font-bold text-[#1E293B] mb-3">Daftar Stok Barang Gudang</h2>
                <form action="{{ route('staff.dashboard') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                    <div>
                        <label for="staff_q" class="lx-label">Cari Barang</label>
                        <input id="staff_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="Kode, nama, atau kategori...">
                    </div>
                    <div>
                        <label for="staff_stock_level" class="lx-label">Status Stok</label>
                        <select id="staff_stock_level" name="stock_level" class="lx-input">
                            <option value="all">Semua Status</option>
                            @foreach(\App\Models\Item::STOCK_LEVELS as $lvl)
                                <option value="{{ $lvl }}" {{ $selectedStockLevel === $lvl ? 'selected' : '' }}>{{ $lvl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="lx-btn-primary">Terapkan</button>
                        <a href="{{ route('staff.dashboard') }}" class="lx-btn-secondary">Reset</a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode</th>
                            <th class="lx-table-th">Nama Barang</th>
                            <th class="lx-table-th">Kategori</th>
                            <th class="lx-table-th text-center">Stok Saat Ini</th>
                            <th class="lx-table-th text-center">Status Stok</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr class="hover:bg-[#FFF7ED]/50">
                                <td class="lx-table-td font-mono text-xs font-bold text-[#EA580C]">{{ $item->kode_barang }}</td>
                                <td class="lx-table-td font-semibold text-[#1E293B]">{{ $item->nama_barang }}</td>
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $item->kategori ?? '-' }}</td>
                                <td class="lx-table-td text-center font-bold">{{ $item->stok }}</td>
                                <td class="lx-table-td text-center"><x-stock-level-badge :level="$item->getStockLevel($globalMin, $globalMax)" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-[#64748B]">Barang tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
                <div class="p-4 border-t border-orange-100">{{ $items->links() }}</div>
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
                        { label: 'Barang Masuk (Unit)', data: {!! json_encode($inboundData) !!}, backgroundColor: '#EA580C', borderRadius: 6 },
                        { label: 'Barang Keluar (Unit)', data: {!! json_encode($outboundData) !!}, backgroundColor: '#1E293B', borderRadius: 6 }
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
