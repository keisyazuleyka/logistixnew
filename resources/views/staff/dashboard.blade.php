<x-app-layout title="Beranda Staff Gudang">
    <x-slot name="header">
        <div class="flex items-center gap-2.5">
            <h1 class="text-base sm:text-lg font-bold text-[#142B4A]">Beranda Staff Gudang</h1>
            <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-orange-50 text-[#EA580C] border border-orange-200">STAFF GUDANG</span>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('staff.daily-report') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Laporan Harian</a>
        <a href="{{ route('staff.incoming') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">+ Stok Masuk</a>
        <a href="{{ route('staff.outgoing') }}" class="lx-btn-primary !py-2 !px-3.5 !text-xs">- Stok Keluar</a>
    </x-slot>

    <div class="space-y-5">
        {{-- 4 Kartu Tugas Utama (Putih Bersih + Aksen Oren & Navy) --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('staff.incoming') }}" class="lx-card lx-card-hover p-5 block">
                <span class="text-xs font-medium text-slate-500">Input Stok Masuk</span>
                <div class="text-2xl font-extrabold text-[#142B4A] mt-1">{{ $myInboundCount }} <span class="text-xs font-normal text-slate-400">transaksi</span></div>
                <p class="text-xs text-[#16A34A] font-medium mt-1">Hari ini +{{ $myInboundToday }} unit →</p>
            </a>

            <a href="{{ route('staff.outgoing') }}" class="lx-card lx-card-hover p-5 block">
                <span class="text-xs font-medium text-slate-500">Input Stok Keluar</span>
                <div class="text-2xl font-extrabold text-[#142B4A] mt-1">{{ $myOutboundCount }} <span class="text-xs font-normal text-slate-400">transaksi</span></div>
                <p class="text-xs text-[#EA580C] font-medium mt-1">Hari ini -{{ $myOutboundToday }} unit →</p>
            </a>

            <a href="{{ route('staff.items') }}" class="lx-card lx-card-hover p-5 block">
                <span class="text-xs font-medium text-slate-500">Daftar Barang (Cek Stok)</span>
                <div class="text-2xl font-extrabold text-[#142B4A] mt-1">{{ $items->total() }} <span class="text-xs font-normal text-slate-400">jenis</span></div>
                <p class="text-xs text-slate-500 mt-1">Mode hanya baca →</p>
            </a>

            <a href="{{ route('staff.daily-report') }}" class="lx-card lx-card-hover p-5 block">
                <span class="text-xs font-medium text-slate-500">Laporan Mutasi Harian</span>
                <div class="text-lg font-extrabold text-[#142B4A] mt-1.5">Lihat &amp; Cetak</div>
                <p class="text-xs text-slate-500 mt-1">{{ $pendingPicking }} kemas • {{ $activeDeliveries }} dikirim →</p>
            </a>
        </div>

        {{-- Info Ringkas Stok Menipis / Habis (1 baris agar tidak ramai) --}}
        @if($outOfStockAlerts->count() > 0 || $lowStockAlerts->count() > 0)
            <div class="lx-card px-4 py-3 flex flex-wrap items-center justify-between gap-3 border-orange-200 bg-orange-50/40">
                <p class="text-xs text-[#142B4A]">
                    <span class="font-bold text-[#EA580C]">Info Stok:</span>
                    {{ $outOfStockAlerts->count() }} barang stok habis dan {{ $lowStockAlerts->count() }} barang stok menipis.
                </p>
                <a href="{{ route('staff.items', ['stock_level' => \App\Models\Item::LEVEL_LOW_STOCK]) }}" class="text-xs font-bold text-[#EA580C] hover:underline">
                    Cek Daftar Barang →
                </a>
            </div>
        @endif

        {{-- Grafik Aktivitas + Tab Ringkas --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lx-card p-5 sm:p-6 lg:col-span-2">
                <h2 class="text-base font-bold text-[#142B4A]">Aktivitas Saya (7 Hari Terakhir)</h2>
                <p class="text-xs text-slate-500 mb-4">Jumlah unit barang masuk dan keluar yang Anda proses</p>
                <div class="relative h-60 w-full"><canvas id="staffActivityChart"></canvas></div>
            </div>

            <div x-data="{ tab: 'notif' }" class="lx-card p-5 flex flex-col justify-between space-y-4">
                <div>
                    <div class="inline-flex w-full p-1 rounded-xl bg-slate-100 mb-3">
                        <button type="button" @click="tab = 'notif'" :class="tab === 'notif' ? 'bg-[#EA580C] text-white' : 'text-slate-600'" class="flex-1 py-1.5 rounded-lg text-xs font-semibold transition">Notifikasi</button>
                        <button type="button" @click="tab = 'tx'" :class="tab === 'tx' ? 'bg-[#EA580C] text-white' : 'text-slate-600'" class="flex-1 py-1.5 rounded-lg text-xs font-semibold transition">Riwayat</button>
                        <button type="button" @click="tab = 'adj'" :class="tab === 'adj' ? 'bg-[#EA580C] text-white' : 'text-slate-600'" class="flex-1 py-1.5 rounded-lg text-xs font-semibold transition">Cek Stok</button>
                    </div>

                    <div x-show="tab === 'notif'" class="divide-y divide-slate-100 max-h-52 overflow-y-auto">
                        @forelse($myRecentNotifications as $notif)
                            <div class="py-2.5">
                                <p class="text-xs font-bold text-[#0F172A]">{{ $notif->title }}</p>
                                <p class="text-xs text-slate-500 mt-0.5 line-clamp-2">{{ $notif->message }}</p>
                                <p class="text-[10px] text-slate-400 mt-0.5">{{ $notif->created_at->diffForHumans() }}</p>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-400">Belum ada notifikasi.</p>
                        @endforelse
                    </div>

                    <div x-show="tab === 'tx'" x-cloak class="divide-y divide-slate-100 max-h-52 overflow-y-auto">
                        @forelse($myRecentTransactions as $h)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-mono text-xs font-bold text-[#142B4A]">{{ $h->transaction_code }}</p>
                                    <p class="text-xs font-semibold text-[#0F172A] truncate">{{ $h->product_name }}</p>
                                </div>
                                <span class="lx-badge {{ $h->transaction_type === 'inbound' ? 'bg-emerald-50 text-[#16A34A]' : 'bg-red-50 text-[#DC2626]' }}">
                                    {{ $h->transaction_type === 'inbound' ? '+' : '-' }}{{ $h->quantity }}
                                </span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-400">Belum ada riwayat transaksi.</p>
                        @endforelse
                    </div>

                    <div x-show="tab === 'adj'" x-cloak class="divide-y divide-slate-100 max-h-52 overflow-y-auto">
                        @forelse($myPendingAdjustmentsList as $adj)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold text-[#0F172A]">{{ $adj->item->nama_barang ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-500">Sistem: {{ $adj->stok_sistem }} → Fisik: {{ $adj->stok_fisik }}</p>
                                </div>
                                <span class="lx-badge bg-orange-50 text-[#EA580C] border border-orange-200">MENUNGGU</span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-400">Tidak ada pengajuan pending.</p>
                        @endforelse
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-200 flex justify-between text-xs font-semibold">
                    <a href="{{ route('staff.stock-checks') }}" class="text-slate-500 hover:text-[#142B4A]">Ajukan Cek Stok</a>
                    <a href="{{ route('staff.history') }}" class="text-[#EA580C] hover:underline">Lihat Riwayat →</a>
                </div>
            </div>
        </div>

        {{-- Daftar Stok Barang Gudang --}}
        <div id="staff-inventory" class="lx-card overflow-hidden">
            <div class="p-5 border-b border-slate-200">
                <h2 class="text-base font-bold text-[#142B4A] mb-3">Daftar Stok Barang Gudang</h2>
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
                            <tr class="hover:bg-slate-50/80">
                                <td class="lx-table-td font-mono text-xs font-bold text-[#142B4A]">{{ $item->kode_barang }}</td>
                                <td class="lx-table-td font-semibold text-[#0F172A]">{{ $item->nama_barang }}</td>
                                <td class="lx-table-td text-xs text-slate-500">{{ $item->kategori ?? '-' }}</td>
                                <td class="lx-table-td text-center font-bold">{{ $item->stok }}</td>
                                <td class="lx-table-td text-center"><x-stock-level-badge :level="$item->getStockLevel($globalMin, $globalMax)" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Barang tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
                <div class="p-4 border-t border-slate-200">{{ $items->links() }}</div>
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
                        { label: 'Stok Masuk (Unit)', data: {!! json_encode($inboundData) !!}, backgroundColor: '#EA580C', borderRadius: 6 },
                        { label: 'Stok Keluar (Unit)', data: {!! json_encode($outboundData) !!}, backgroundColor: '#142B4A', borderRadius: 6 }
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
