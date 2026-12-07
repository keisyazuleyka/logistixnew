<x-app-layout title="Data Barang & Stok">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#142B4A]">Data Barang &amp; Stok</h1>
            <p class="text-xs text-slate-500 hidden sm:block">Kelola daftar barang, harga, kategori, dan batas stok minimum</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('admin.categories.index') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Kategori</a>
        <a href="{{ route('admin.settings.index') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Batas Stok ({{ $globalMin }})</a>
    </x-slot>

    <div x-data="{
        showAddForm: {{ $errors->any() ? 'true' : 'false' }},
        deleteModalOpen: false,
        deleteAction: '',
        deleteItemName: '',
        openDeleteModal(action, name) {
            this.deleteAction = action;
            this.deleteItemName = name;
            this.deleteModalOpen = true;
        }
    }" class="space-y-5">

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <ul class="list-disc list-inside text-xs space-y-0.5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- Form Tambah Barang (Lipat agar tampilan utama fokus ke daftar barang) --}}
        <div class="lx-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-[#142B4A]">Tambah Barang Baru</h2>
                    <p class="text-xs text-slate-500">Klik tombol di samping untuk membuka formulir barang baru</p>
                </div>
                <button type="button" @click="showAddForm = !showAddForm" class="lx-btn-primary">
                    <span x-text="showAddForm ? 'Tutup Formulir' : '+ Tambah Barang'"></span>
                </button>
            </div>

            <form x-show="showAddForm" x-cloak action="{{ route('barang.store') }}" method="POST" class="mt-5 pt-5 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                @csrf

                <div>
                    <label for="nama_barang" class="lx-label">Nama Barang</label>
                    <input id="nama_barang" type="text" name="nama_barang" value="{{ old('nama_barang') }}" class="lx-input" placeholder="Contoh: Mouse Wireless" required>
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

                <div x-data="{
                    raw: @js((string) (old('harga', '') !== '' ? preg_replace('/[^\d]/', '', (string) old('harga')) : '')),
                    get formatted() {
                        return this.raw === '' ? '' : Number(this.raw).toLocaleString('en-US');
                    },
                    onInput(e) {
                        this.raw = e.target.value.replace(/\D/g, '');
                        e.target.value = this.formatted;
                    }
                }">
                    <label for="harga_display" class="lx-label">Harga (Rp)</label>
                    <input id="harga_display" type="text" inputmode="numeric" :value="formatted" @input="onInput($event)" class="lx-input font-semibold" placeholder="57,000" required>
                    <input type="hidden" name="harga" :value="raw">
                </div>

                <div>
                    <label for="stok" class="lx-label">Stok Awal</label>
                    <input id="stok" type="number" name="stok" value="{{ old('stok') }}" min="0" class="lx-input" placeholder="0" required>
                </div>

                <div>
                    <label for="min_stok" class="lx-label">Batas Minimum (Opsional)</label>
                    <input id="min_stok" type="number" name="min_stok" value="{{ old('min_stok') }}" min="0" class="lx-input" placeholder="Default: {{ $globalMin }}">
                </div>

                <div class="lg:col-span-2">
                    <label for="deskripsi" class="lx-label">Keterangan Barang (Opsional)</label>
                    <input id="deskripsi" type="text" name="deskripsi" value="{{ old('deskripsi') }}" class="lx-input" placeholder="Catatan atau spesifikasi singkat">
                </div>

                <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
                    <button type="submit" class="lx-btn-primary">Simpan Barang</button>
                </div>
            </form>
        </div>

        {{-- Bar Pencarian & Saring Ringkas (Tanpa Konversi Mata Uang) --}}
        <div class="lx-card p-5">
            <form method="GET" action="{{ route('barang.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                <div>
                    <label for="searchInput" class="lx-label">Cari Barang</label>
                    <input id="searchInput" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="Kode atau nama barang...">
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
                    <label for="filter_stock_level" class="lx-label">Status Stok</label>
                    <select id="filter_stock_level" name="stock_level" class="lx-input">
                        <option value="all">Semua Status</option>
                        @foreach(\App\Models\Item::STOCK_LEVELS as $lvl)
                            <option value="{{ $lvl }}" {{ $selectedStockLevel === $lvl ? 'selected' : '' }}>{{ $lvl }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('barang.index') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        {{-- Tabel Data Barang --}}
        <div class="lx-card overflow-hidden">
            <div class="p-5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-bold text-[#142B4A]">Daftar Barang ({{ $items->total() }})</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse" id="barangTable">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode</th>
                            <th class="lx-table-th">Nama Barang</th>
                            <th class="lx-table-th">Kategori</th>
                            <th class="lx-table-th">Supplier</th>
                            <th class="lx-table-th text-right">Harga</th>
                            <th class="lx-table-th text-center">Stok / Min</th>
                            <th class="lx-table-th text-center">Status</th>
                            <th class="lx-table-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            @php $level = $item->getStockLevel($globalMin, $globalMax); @endphp
                            <tr class="hover:bg-slate-50/80">
                                <td class="lx-table-td font-mono text-xs font-bold text-[#142B4A]">{{ $item->kode_barang }}</td>
                                <td class="lx-table-td">
                                    <div class="font-semibold text-[#0F172A]">{{ $item->nama_barang }}</div>
                                    @if($item->deskripsi)
                                        <div class="text-xs text-slate-500">{{ $item->deskripsi }}</div>
                                    @endif
                                </td>
                                <td class="lx-table-td text-xs text-slate-600">{{ $item->kategori ?? '-' }}</td>
                                <td class="lx-table-td text-xs text-slate-500">{{ $item->supplier->nama_supplier ?? '-' }}</td>
                                <td class="lx-table-td text-right font-semibold whitespace-nowrap text-[#0F172A]">
                                    Rp {{ number_format($item->harga, 0, '.', ',') }}
                                </td>
                                <td class="lx-table-td text-center text-xs">
                                    <span class="font-bold text-sm text-[#0F172A]">{{ number_format($item->stok) }}</span>
                                    <span class="text-slate-400">/ {{ $item->effectiveMinStock($globalMin) }}</span>
                                </td>
                                <td class="lx-table-td text-center"><x-stock-level-badge :level="$level" /></td>
                                <td class="lx-table-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('barang.edit', $item->id) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 bg-white text-[#142B4A] hover:bg-slate-50">Ubah</a>
                                        <button type="button"
                                                @click="openDeleteModal(@js(route('barang.destroy', $item->id)), @js($item->nama_barang))"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-red-200 bg-white text-[#DC2626] hover:bg-red-50">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-12 text-center text-sm text-slate-500">Tidak ada barang yang sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($items->hasPages())
                <div class="p-4 border-t border-slate-200">{{ $items->links() }}</div>
            @endif
        </div>

        <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#142B4A]/45 backdrop-blur-xs">
            <div @click.outside="deleteModalOpen = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full p-6">
                <h4 class="text-base font-bold text-[#142B4A]">Hapus Barang?</h4>
                <p class="text-sm text-slate-500 mt-1">Yakin ingin menghapus <span class="font-semibold text-[#0F172A]" x-text="deleteItemName"></span>?</p>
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
