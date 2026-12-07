<x-app-layout title="Ubah Barang">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-0.5">
                <a href="{{ route('barang.index') }}" class="hover:text-[#EA580C]">Data Barang</a>
                <span>/</span>
                <span class="font-semibold text-[#142B4A]">Ubah {{ $item->kode_barang }}</span>
            </div>
            <h1 class="text-base sm:text-lg font-bold text-[#142B4A]">Ubah Data Barang</h1>
        </div>
    </x-slot>

    <div class="max-w-2xl mx-auto">
        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <ul class="list-disc list-inside text-xs">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="lx-card p-6 sm:p-8">
            <div class="flex items-center justify-between pb-5 mb-6 border-b border-slate-200">
                <div>
                    <h2 class="text-lg font-bold text-[#142B4A]">{{ $item->nama_barang }}</h2>
                    <div class="mt-1"><x-stock-level-badge :level="$item->getStockLevel($globalMin, $globalMax)" /></div>
                </div>
                <span class="font-mono text-xs font-bold px-3 py-1.5 rounded-xl bg-slate-100 text-[#142B4A] border border-slate-200">{{ $item->kode_barang }}</span>
            </div>

            <form action="{{ route('barang.update', $item->id) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="nama_barang" class="lx-label">Nama Barang</label>
                    <input id="nama_barang" type="text" name="nama_barang" class="lx-input" value="{{ old('nama_barang', $item->nama_barang) }}" required>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="kategori" class="lx-label">Kategori</label>
                        <select id="kategori" name="kategori" class="lx-input" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->name }}" {{ old('kategori', $item->kategori) == $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="supplier_id" class="lx-label">Supplier</label>
                        <select id="supplier_id" name="supplier_id" class="lx-input">
                            <option value="">Tanpa Supplier</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" {{ old('supplier_id', $item->supplier_id) == $sup->id ? 'selected' : '' }}>{{ $sup->nama_supplier }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="deskripsi" class="lx-label">Keterangan</label>
                    <textarea id="deskripsi" name="deskripsi" rows="2" class="lx-input">{{ old('deskripsi', $item->deskripsi) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div x-data="{
                        raw: @js((string) preg_replace('/[^\d]/', '', (string) (int) old('harga', $item->harga))),
                        get formatted() {
                            return this.raw === '' ? '' : Number(this.raw).toLocaleString('en-US');
                        },
                        onInput(e) {
                            this.raw = e.target.value.replace(/\D/g, '');
                            e.target.value = this.formatted;
                        }
                    }">
                        <label for="harga_edit_display" class="lx-label">Harga (Rp)</label>
                        <input id="harga_edit_display" type="text" inputmode="numeric" :value="formatted" @input="onInput($event)" class="lx-input font-semibold" placeholder="57,000" required>
                        <input type="hidden" name="harga" :value="raw">
                    </div>
                    <div>
                        <label for="stok" class="lx-label">Stok Saat Ini</label>
                        <input id="stok" type="number" name="stok" min="0" class="lx-input" value="{{ old('stok', $item->stok) }}" required>
                    </div>
                    <div>
                        <label for="min_stok" class="lx-label">Batas Stok Minimum</label>
                        <input id="min_stok" type="number" name="min_stok" min="0" class="lx-input" value="{{ old('min_stok', $item->min_stok) }}" placeholder="Default: {{ $globalMin }}">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200 flex justify-end gap-3">
                    <a href="{{ route('barang.index') }}" class="lx-btn-secondary">Batal</a>
                    <button type="submit" class="lx-btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
