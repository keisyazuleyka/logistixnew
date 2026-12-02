<x-app-layout title="Data Barang">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Manajemen Data Barang</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Kelola katalog SKU, ambang stok, harga multi-mata uang, dan klasifikasi tingkat stok otomatis</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('admin.settings.index') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">
            Ambang Stok (Min: {{ $globalMin }} / Max: {{ $globalMax }})
        </a>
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
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <p class="font-semibold mb-1">Periksa kembali input Anda:</p>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Add Item Form Card --}}
        <div class="lx-card p-5 sm:p-6">
            <div class="mb-4">
                <h2 class="text-base font-bold text-[#172033]">Tambah Barang Baru</h2>
                <p class="text-xs text-[#64748B] mt-0.5">Kode barang (BRGxxx) otomatis dibuat. Min/Max stok opsional mengikuti pengaturan global jika dikosongkan.</p>
            </div>

            <form action="{{ route('barang.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                @csrf

                <div class="lg:col-span-3">
                    <label for="nama_barang" class="lx-label">Nama Barang</label>
                    <input id="nama_barang" type="text" name="nama_barang" value="{{ old('nama_barang') }}" class="lx-input" placeholder="Contoh: Monitor LED 24 Inch" required>
                </div>

                <div class="lg:col-span-2">
                    <label for="kategori" class="lx-label">Kategori</label>
                    <select id="kategori" name="kategori" class="lx-input" required>
                        <option value="" disabled {{ old('kategori') ? '' : 'selected' }}>Pilih Kategori</option>
                        @foreach(['Elektronik', 'Fashion', 'Meubel', 'ATK', 'Aksesoris', 'Makeup'] as $kat)
                            <option value="{{ $kat }}" {{ old('kategori') === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="harga" class="lx-label">Harga (IDR)</label>
                    <input id="harga" type="number" name="harga" value="{{ old('harga') }}" min="0" step="any" class="lx-input" placeholder="0" required>
                </div>

                <div class="lg:col-span-1">
                    <label for="stok" class="lx-label">Stok</label>
                    <input id="stok" type="number" name="stok" value="{{ old('stok') }}" min="0" class="lx-input" placeholder="0" required>
                </div>

                <div class="lg:col-span-1">
                    <label for="min_stok" class="lx-label">Min (Ops)</label>
                    <input id="min_stok" type="number" name="min_stok" value="{{ old('min_stok') }}" min="0" class="lx-input" placeholder="{{ $globalMin }}">
                </div>

                <div class="lg:col-span-1">
                    <label for="max_stok" class="lx-label">Max (Ops)</label>
                    <input id="max_stok" type="number" name="max_stok" value="{{ old('max_stok') }}" min="1" class="lx-input" placeholder="{{ $globalMax }}">
                </div>

                <div class="lg:col-span-2">
                    <button type="submit" class="lx-btn-primary w-full">Simpan Barang</button>
                </div>
            </form>
        </div>

        {{-- Labeled Filter Bar --}}
        <div class="lx-card p-5">
            <form method="GET" action="{{ route('barang.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                <div class="lg:col-span-2">
                    <label for="searchInput" class="lx-label">Cari Produk (Kode / Nama)</label>
                    <input id="searchInput" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="Cari kode atau nama barang...">
                </div>

                <div>
                    <label for="filter_kategori" class="lx-label">Kategori Produk</label>
                    <select id="filter_kategori" name="kategori" class="lx-input">
                        <option value="all">Semua Kategori</option>
                        @foreach(['Elektronik', 'Fashion', 'Meubel', 'ATK', 'Aksesoris', 'Makeup'] as $kat)
                            <option value="{{ $kat }}" {{ request('kategori') === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_stock_level" class="lx-label">Stock Level</label>
                    <select id="filter_stock_level" name="stock_level" class="lx-input">
                        <option value="all">Semua Level</option>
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
            <div class="p-5 sm:p-6 border-b border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-[#172033]">Daftar Inventaris Barang ({{ $items->count() }})</h2>
                    <p class="text-xs text-[#64748B] mt-0.5">
                        Harga dalam <span class="font-semibold text-[#142B4A]">{{ $currency }}</span>
                        @if($currency !== 'IDR')
                            (Kurs: 1 IDR = {{ number_format($rate, 6) }} {{ $currency }})
                        @endif
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse" id="barangTable">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode</th>
                            <th class="lx-table-th">Nama Barang</th>
                            <th class="lx-table-th">Kategori</th>
                            <th class="lx-table-th text-right">Harga ({{ $currency }})</th>
                            <th class="lx-table-th text-center">Kuantitas</th>
                            <th class="lx-table-th text-center">Stock Level</th>
                            <th class="lx-table-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            @php
                                $level = $item->getStockLevel($globalMin, $globalMax);
                            @endphp
                            <tr class="hover:bg-[#F5F7FB]/70 transition-colors">
                                <td class="lx-table-td whitespace-nowrap">
                                    <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-lg bg-[#142B4A]/5 text-[#142B4A] border border-[#142B4A]/10">
                                        {{ $item->kode_barang }}
                                    </span>
                                </td>
                                <td class="lx-table-td font-semibold text-[#172033]">
                                    <div>{{ $item->nama_barang }}</div>
                                    <div class="text-[11px] text-[#64748B] font-normal">
                                        Ambang: Min {{ $item->effectiveMinStock($globalMin) }} / Max {{ $item->effectiveMaxStock($globalMax, $globalMin) }}
                                    </div>
                                </td>
                                <td class="lx-table-td whitespace-nowrap">
                                    <span class="lx-badge bg-slate-100 text-[#64748B] border border-slate-200">
                                        {{ $item->kategori ?? '-' }}
                                    </span>
                                </td>
                                <td class="lx-table-td text-right font-semibold text-[#172033] whitespace-nowrap">
                                    @if($currency == 'IDR')
                                        Rp {{ number_format($item->harga, 0, ',', '.') }}
                                    @else
                                        {{ $currency }} {{ number_format($item->harga * $rate, 2) }}
                                    @endif
                                </td>
                                <td class="lx-table-td text-center font-bold text-[#172033] whitespace-nowrap">
                                    {{ number_format($item->stok) }}
                                </td>
                                <td class="lx-table-td text-center whitespace-nowrap">
                                    <x-stock-level-badge :level="$level" />
                                </td>
                                <td class="lx-table-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="{{ route('barang.edit', $item->id) }}"
                                           class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-[#E2E8F0] bg-white text-[#2563EB] hover:bg-blue-50 transition">
                                            Edit
                                        </a>
                                        <button type="button"
                                                @click="openDeleteModal(@js(route('barang.destroy', $item->id)), @js($item->nama_barang))"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-red-200 bg-white text-[#DC2626] hover:bg-red-50 transition">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-sm text-[#64748B]">
                                    Tidak ada data barang yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Delete Confirmation Modal --}}
        <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#142B4A]/60 backdrop-blur-xs">
            <div @click.outside="deleteModalOpen = false" class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xl max-w-md w-full p-6">
                <h4 class="text-base font-bold text-[#172033]">Hapus Barang?</h4>
                <p class="text-sm text-[#64748B] mt-1">
                    Barang <span class="font-semibold text-[#172033]" x-text="deleteItemName"></span> akan dihapus dari daftar inventaris.
                </p>
                <div class="mt-6 flex justify-end gap-2.5">
                    <button type="button" @click="deleteModalOpen = false" class="lx-btn-secondary !py-2">Batal</button>
                    <form :action="deleteAction" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="lx-btn-danger !py-2">Hapus Barang</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
