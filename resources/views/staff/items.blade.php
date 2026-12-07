<x-app-layout title="Daftar Barang (Cek Stok)">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Daftar Barang (Cek Stok)</h1>
                <span class="lx-badge bg-orange-50 text-[#C2410C] border border-orange-200">Hanya Baca</span>
            </div>
            <p class="text-xs text-[#64748B] hidden sm:block">Lihat ketersediaan stok barang gudang tanpa akses tambah, ubah, atau hapus master barang</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('staff.incoming') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">+ Input Stok Masuk</a>
        <a href="{{ route('staff.outgoing') }}" class="lx-btn-primary !py-2 !px-3.5 !text-xs">- Input Stok Keluar</a>
    </x-slot>

    <div class="space-y-6">
        {{-- Keterangan Akses Hanya Baca --}}
        <div class="rounded-2xl border border-orange-200 bg-[#FFF7ED] px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-[#9A3412]">
                <span class="font-bold">Mode Hanya Baca (Cek Stok):</span>
                Anda dapat memeriksa stok dan langsung memilih barang untuk <strong>Input Stok Masuk</strong> atau <strong>Stok Keluar</strong>. Penambahan, pengubahan, dan penghapusan master barang dikelola oleh Admin.
            </div>
            <a href="{{ route('staff.stock-checks') }}" class="text-xs font-bold text-[#EA580C] hover:underline shrink-0">
                Ada selisih fisik? Ajukan Cek Stok →
            </a>
        </div>

        {{-- Ringkasan Ketersediaan Stok --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="lx-card p-4 border-l-4 border-l-[#EA580C]">
                <span class="text-xs font-semibold text-[#64748B]">Total Jenis Barang</span>
                <div class="text-2xl font-extrabold text-[#1E293B] mt-1">{{ number_format($totalJenis) }}</div>
                <p class="text-[11px] text-[#64748B] mt-0.5">{{ number_format($totalUnit) }} total unit di gudang</p>
            </div>
            <div class="lx-card p-4 border-l-4 border-l-[#16A34A]">
                <span class="text-xs font-semibold text-[#64748B]">Stok Tersedia</span>
                <div class="text-2xl font-extrabold text-[#16A34A] mt-1">{{ number_format($countTersedia) }}</div>
                <p class="text-[11px] text-[#64748B] mt-0.5">Stok aman di atas batas minimum</p>
            </div>
            <div class="lx-card p-4 border-l-4 border-l-[#F59E0B]">
                <span class="text-xs font-semibold text-[#64748B]">Stok Menipis</span>
                <div class="text-2xl font-extrabold text-[#EA580C] mt-1">{{ number_format($countMenipis) }}</div>
                <p class="text-[11px] text-[#64748B] mt-0.5">Perlu segera diisi ulang</p>
            </div>
            <div class="lx-card p-4 border-l-4 border-l-[#DC2626]">
                <span class="text-xs font-semibold text-[#64748B]">Stok Habis</span>
                <div class="text-2xl font-extrabold text-[#DC2626] mt-1">{{ number_format($countHabis) }}</div>
                <p class="text-[11px] text-[#64748B] mt-0.5">Sisa stok 0 unit</p>
            </div>
        </div>

        {{-- Pencarian & Filter Stok --}}
        <div class="lx-card p-5">
            <form method="GET" action="{{ route('staff.items') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                <div>
                    <label for="st_item_q" class="lx-label">Cari Barang</label>
                    <input id="st_item_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="Kode atau nama barang...">
                </div>

                <div>
                    <label for="st_item_kat" class="lx-label">Kategori</label>
                    <select id="st_item_kat" name="kategori" class="lx-input">
                        <option value="all">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->name }}" {{ request('kategori') === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="st_item_sup" class="lx-label">Supplier</label>
                    <select id="st_item_sup" name="supplier_id" class="lx-input">
                        <option value="all">Semua Supplier</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->nama_supplier }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="st_item_lvl" class="lx-label">Status Stok</label>
                    <select id="st_item_lvl" name="stock_level" class="lx-input">
                        <option value="all">Semua Status</option>
                        @foreach(\App\Models\Item::STOCK_LEVELS as $lvl)
                            <option value="{{ $lvl }}" {{ $selectedStockLevel === $lvl ? 'selected' : '' }}>{{ $lvl }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('staff.items') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        {{-- Tabel Daftar Barang (Hanya Baca) --}}
        <div class="lx-card overflow-hidden">
            <div class="p-5 border-b border-orange-100 flex items-center justify-between">
                <h2 class="text-base font-bold text-[#1E293B]">Katalog &amp; Posisi Stok Gudang ({{ $items->total() }})</h2>
                <span class="text-xs text-[#64748B]">Batas minimum default: {{ $globalMin }} unit</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode</th>
                            <th class="lx-table-th">Nama Barang &amp; Keterangan</th>
                            <th class="lx-table-th">Kategori</th>
                            <th class="lx-table-th">Supplier Utama</th>
                            <th class="lx-table-th text-center">Stok Saat Ini</th>
                            <th class="lx-table-th text-center">Batas Minimum</th>
                            <th class="lx-table-th text-center">Status Stok</th>
                            <th class="lx-table-th text-right">Pintasan Transaksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            @php $level = $item->getStockLevel($globalMin, $globalMax); @endphp
                            <tr class="hover:bg-[#FFF7ED]/50">
                                <td class="lx-table-td font-mono text-xs font-bold text-[#EA580C]">{{ $item->kode_barang }}</td>
                                <td class="lx-table-td">
                                    <div class="font-semibold text-[#1E293B]">{{ $item->nama_barang }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $item->deskripsi ?: '-' }}</div>
                                </td>
                                <td class="lx-table-td text-xs">{{ $item->kategori ?? '-' }}</td>
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $item->supplier->nama_supplier ?? '-' }}</td>
                                <td class="lx-table-td text-center font-extrabold text-base text-[#1E293B]">{{ number_format($item->stok) }}</td>
                                <td class="lx-table-td text-center text-xs text-[#64748B]">{{ $item->effectiveMinStock($globalMin) }} unit</td>
                                <td class="lx-table-td text-center">
                                    <x-stock-level-badge :level="$level" />
                                </td>
                                <td class="lx-table-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('staff.incoming', ['preset_item_id' => $item->id]) }}"
                                           class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-emerald-200 bg-emerald-50 text-[#16A34A] hover:bg-emerald-100">
                                            + Masuk
                                        </a>
                                        @if($item->stok > 0)
                                            <a href="{{ route('staff.outgoing', ['preset_item_id' => $item->id]) }}"
                                               class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-orange-200 bg-orange-50 text-[#EA580C] hover:bg-orange-100">
                                                - Keluar
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-12 text-center text-sm text-[#64748B]">Tidak ada data barang yang sesuai pencarian.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($items->hasPages())
                <div class="p-4 border-t border-orange-100">{{ $items->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
