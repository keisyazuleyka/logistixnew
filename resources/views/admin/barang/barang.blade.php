<x-app-layout title="Produk & Inventaris">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Manajemen Produk &amp; Inventaris</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Kelola produk, kategori, supplier, ambang stok minimum, dan status stok otomatis</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('admin.categories.index') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Kategori</a>
        <a href="{{ route('admin.settings.index') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Min Stok Global ({{ $globalMin }})</a>
    </x-slot>

    <div x-data="{
        deleteModalOpen: false,
        deleteAction: '',
        deleteItemName: '',
        openDeleteModal(action, name) {
            this.deleteAction = action;
            this.deleteItemName = name;
            this.deleteModalOpen = true;
        }
    }" class="space-y-6">

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <ul class="list-disc list-inside text-xs space-y-0.5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- Add Product Form --}}
        <div class="lx-card p-5 sm:p-6">
            <h2 class="text-base font-bold text-[#172033] mb-4">Tambah Produk Baru</h2>
            <form action="{{ route('barang.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                @csrf

                <div>
                    <label for="nama_barang" class="lx-label">Nama Produk</label>
                    <input id="nama_barang" type="text" name="nama_barang" value="{{ old('nama_barang') }}" class="lx-input" placeholder="Contoh: Mouse Wireless Logitech" required>
                </div>

                <div>
                    <label for="kategori" class="lx-label">Kategori</label>
                    <select id="kategori" name="kategori" class="lx-input" required>
                        <option value="" disabled {{ old('kategori') ? '' : 'selected' }}>Pilih Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->name }}" {{ old('kategori') === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="item_supplier_id" class="lx-label">Supplier (Opsional)</label>
                    <select id="item_supplier_id" name="supplier_id" class="lx-input">
                        <option value="">Pilih Supplier...</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ old('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->nama_supplier }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="harga" class="lx-label">Harga (IDR)</label>
                    <input id="harga" type="number" name="harga" value="{{ old('harga') }}" min="0" step="any" class="lx-input" placeholder="0" required>
                </div>

                <div>
                    <label for="stok" class="lx-label">Stok Awal</label>
                    <input id="stok" type="number" name="stok" value="{{ old('stok') }}" min="0" class="lx-input" placeholder="0" required>
                </div>

                <div>
                    <label for="min_stok" class="lx-label">Min Stock Threshold (Ops)</label>
                    <input id="min_stok" type="number" name="min_stok" value="{{ old('min_stok') }}" min="0" class="lx-input" placeholder="Global: {{ $globalMin }}">
                </div>

                <div class="lg:col-span-2">
                    <label for="deskripsi" class="lx-label">Deskripsi Produk (Opsional)</label>
                    <input id="deskripsi" type="text" name="deskripsi" value="{{ old('deskripsi') }}" class="lx-input" placeholder="Spesifikasi atau keterangan produk">
                </div>

                <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
                    <button type="submit" class="lx-btn-primary">Simpan Produk</button>
                </div>
            </form>
        </div>

        {{-- Labeled Filter Bar --}}
        <div class="lx-card p-5">
            <form method="GET" action="{{ route('barang.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                <div>
                    <label for="searchInput" class="lx-label">Cari Produk</label>
                    <input id="searchInput" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="Kode, nama, deskripsi...">
                </div>

                <div>
                    <label for="filter_kategori" class="lx-label">Kategori</label>
                    <select id="filter_kategori" name="kategori" class="lx-input">
                        <option value="all">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->name }}" {{ request('kategori') === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_sup" class="lx-label">Supplier</label>
                    <select id="filter_sup" name="supplier_id" class="lx-input">
                        <option value="all">Semua Supplier</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->nama_supplier }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_stock_level" class="lx-label">Stock Status</label>
                    <select id="filter_stock_level" name="stock_level" class="lx-input">
                        <option value="all">Semua Status</option>
                        @foreach(\App\Models\Item::STOCK_LEVELS as $lvl)
                            <option value="{{ $lvl }}" {{ $selectedStockLevel === $lvl ? 'selected' : '' }}>{{ $lvl }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_currency" class="lx-label">Mata Uang</label>
                    <select id="filter_currency" name="currency" class="lx-input">
                        @foreach(['IDR', 'USD', 'EUR', 'JPY', 'SGD'] as $curr)
                            <option value="{{ $curr }}" {{ $currency == $curr ? 'selected' : '' }}>{{ $curr }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Filter</button>
                    <a href="{{ route('barang.index') }}" class="lx-btn-secondary">Reset Filter</a>
                </div>
            </form>
        </div>

        {{-- Inventory Table --}}
        <div class="lx-card overflow-hidden">
            <div class="p-5 border-b border-[#E2E8F0]">
                <h2 class="text-base font-bold text-[#172033]">Daftar Inventaris Produk ({{ $items->total() }})</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse" id="barangTable">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode</th>
                            <th class="lx-table-th">Produk &amp; Deskripsi</th>
                            <th class="lx-table-th">Kategori</th>
                            <th class="lx-table-th">Supplier</th>
                            <th class="lx-table-th text-right">Harga ({{ $currency }})</th>
                            <th class="lx-table-th text-center">Stok / Min</th>
                            <th class="lx-table-th text-center">Stock Status</th>
                            <th class="lx-table-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            @php $level = $item->getStockLevel($globalMin, $globalMax); @endphp
                            <tr class="hover:bg-[#F5F7FB]/70">
                                <td class="lx-table-td font-mono text-xs font-bold">{{ $item->kode_barang }}</td>
                                <td class="lx-table-td">
                                    <div class="font-semibold text-[#172033]">{{ $item->nama_barang }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $item->deskripsi ?: '-' }}</div>
                                </td>
                                <td class="lx-table-td text-xs">{{ $item->kategori ?? '-' }}</td>
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $item->supplier->nama_supplier ?? '-' }}</td>
                                <td class="lx-table-td text-right font-semibold whitespace-nowrap">
                                    @if($currency == 'IDR')
                                        Rp {{ number_format($item->harga, 0, ',', '.') }}
                                    @else
                                        {{ $currency }} {{ number_format($item->harga * $rate, 2) }}
                                    @endif
                                </td>
                                <td class="lx-table-td text-center text-xs">
                                    <span class="font-bold text-sm text-[#172033]">{{ number_format($item->stok) }}</span>
                                    <span class="text-[#64748B]">/ {{ $item->effectiveMinStock($globalMin) }}</span>
                                </td>
                                <td class="lx-table-td text-center"><x-stock-level-badge :level="$level" /></td>
                                <td class="lx-table-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('barang.edit', $item->id) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-[#E2E8F0] bg-white text-[#2563EB] hover:bg-blue-50">Edit</a>
                                        <button type="button"
                                                @click="openDeleteModal(@js(route('barang.destroy', $item->id)), @js($item->nama_barang))"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-red-200 bg-white text-[#DC2626] hover:bg-red-50">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-12 text-center text-sm text-[#64748B]">Tidak ada produk yang sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($items->hasPages())
                <div class="p-4 border-t border-[#E2E8F0]">{{ $items->links() }}</div>
            @endif
        </div>

        <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#142B4A]/60 backdrop-blur-xs">
            <div @click.outside="deleteModalOpen = false" class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xl max-w-md w-full p-6">
                <h4 class="text-base font-bold text-[#172033]">Hapus Produk?</h4>
                <p class="text-sm text-[#64748B] mt-1">Hapus <span class="font-semibold text-[#172033]" x-text="deleteItemName"></span>?</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" @click="deleteModalOpen = false" class="lx-btn-secondary !py-2">Batal</button>
                    <form :action="deleteAction" method="POST">
                        @csrf @method('DELETE')
                        <button type="submit" class="lx-btn-danger !py-2">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
