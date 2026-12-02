<x-app-layout title="Data Barang">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Manajemen Data Barang</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Kelola katalog SKU gudang, harga multi-mata uang, dan pantau ketersediaan stok</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <span class="lx-badge bg-[#142B4A]/10 text-[#142B4A] border border-[#142B4A]/15">
            {{ $items->count() }} SKU Terdaftar
        </span>
    </x-slot>

    <div x-data="{
        search: '',
        categoryFilter: 'all',
        deleteModalOpen: false,
        deleteAction: '',
        deleteItemName: '',
        openDeleteModal(action, name) {
            this.deleteAction = action;
            this.deleteItemName = name;
            this.deleteModalOpen = true;
        },
        matchesRow(name, code, category) {
            const q = this.search.trim().toLowerCase();
            const matchText = q === '' || name.toLowerCase().includes(q) || code.toLowerCase().includes(q);
            const matchCat = this.categoryFilter === 'all' || category === this.categoryFilter;
            return matchText && matchCat;
        }
    }" class="space-y-6">

        {{-- Alerts --}}
        @if(session('success'))
            <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">
                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('success') }}</span>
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
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-[#172033]">Tambah Barang Baru</h2>
                    <p class="text-xs text-[#64748B] mt-0.5">Kode barang (BRGxxx) akan dibuat secara otomatis oleh sistem</p>
                </div>
            </div>

            <form action="{{ route('barang.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                @csrf

                <div class="lg:col-span-4">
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

                <div class="lg:col-span-2">
                    <label for="stok" class="lx-label">Stok Awal</label>
                    <input id="stok" type="number" name="stok" value="{{ old('stok') }}" min="0" class="lx-input" placeholder="0" required>
                </div>

                <div class="lg:col-span-2">
                    <button type="submit" class="lx-btn-primary w-full">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Simpan Barang
                    </button>
                </div>
            </form>
        </div>

        {{-- Inventory Table Card --}}
        <div class="lx-card overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-[#E2E8F0] flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-[#172033]">Daftar Inventaris Barang</h2>
                    <p class="text-xs text-[#64748B] mt-0.5">
                        Menampilkan harga dalam mata uang <span class="font-semibold text-[#142B4A]">{{ $currency }}</span>
                        @if($currency !== 'IDR')
                            (Kurs: 1 IDR = {{ number_format($rate, 6) }} {{ $currency }})
                        @endif
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    {{-- Currency Switcher --}}
                    <form method="GET" action="{{ route('barang.index') }}" class="flex items-center">
                        <select name="currency" aria-label="Pilih Mata Uang" class="lx-input sm:w-28 font-semibold" onchange="this.form.submit()">
                            @foreach(['IDR', 'USD', 'EUR', 'JPY', 'SGD'] as $curr)
                                <option value="{{ $curr }}" {{ $currency == $curr ? 'selected' : '' }}>{{ $curr }}</option>
                            @endforeach
                        </select>
                    </form>

                    {{-- Category Filter --}}
                    <select x-model="categoryFilter" aria-label="Filter Kategori" class="lx-input sm:w-40">
                        <option value="all">Semua Kategori</option>
                        @foreach(['Elektronik', 'Fashion', 'Meubel', 'ATK', 'Aksesoris', 'Makeup'] as $kat)
                            <option value="{{ $kat }}">{{ $kat }}</option>
                        @endforeach
                    </select>

                    {{-- Search Input --}}
                    <div class="relative">
                        <svg class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text" id="searchInput" x-model="search" class="lx-input !pl-10 sm:w-64" placeholder="Cari kode atau nama barang...">
                    </div>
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
                            <th class="lx-table-th text-center">Stok</th>
                            <th class="lx-table-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr x-show="matchesRow(@js($item->nama_barang), @js($item->kode_barang), @js($item->kategori ?? ''))"
                                class="hover:bg-[#F5F7FB]/70 transition-colors">
                                <td class="lx-table-td whitespace-nowrap">
                                    <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-lg bg-[#142B4A]/5 text-[#142B4A] border border-[#142B4A]/10">
                                        {{ $item->kode_barang }}
                                    </span>
                                </td>
                                <td class="lx-table-td font-semibold text-[#172033]">
                                    {{ $item->nama_barang }}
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
                                <td class="lx-table-td text-center whitespace-nowrap">
                                    @if($item->stok == 0)
                                        <span class="lx-badge bg-red-50 text-[#DC2626] border border-red-200">Habis (0)</span>
                                    @elseif($item->stok < 5)
                                        <span class="lx-badge bg-amber-50 text-amber-700 border border-amber-200">Menipis ({{ $item->stok }})</span>
                                    @else
                                        <span class="lx-badge bg-emerald-50 text-[#16A34A] border border-emerald-200">{{ $item->stok }} Unit</span>
                                    @endif
                                </td>
                                <td class="lx-table-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="{{ route('barang.edit', $item->id) }}"
                                           class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-[#E2E8F0] bg-white text-[#2563EB] hover:bg-blue-50 hover:border-blue-200 transition">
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
                                <td colspan="6" class="px-6 py-12 text-center text-sm text-[#64748B]">
                                    Belum ada data barang. Tambahkan barang pertama melalui formulir di atas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Delete Confirmation Modal --}}
        <div x-show="deleteModalOpen" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#142B4A]/60 backdrop-blur-xs"
             x-transition.opacity>
            <div @click.outside="deleteModalOpen = false"
                 class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xl max-w-md w-full p-6">
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl bg-red-50 text-[#DC2626] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-base font-bold text-[#172033]">Hapus Barang?</h4>
                        <p class="text-sm text-[#64748B] mt-1">
                            Barang <span class="font-semibold text-[#172033]" x-text="deleteItemName"></span> akan dihapus dari daftar inventaris.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2.5">
                    <button type="button" @click="deleteModalOpen = false" class="lx-btn-secondary !py-2">
                        Batal
                    </button>
                    <form :action="deleteAction" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="lx-btn-danger !py-2">
                            Hapus Barang
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
