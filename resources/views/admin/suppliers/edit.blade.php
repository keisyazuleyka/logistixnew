<x-app-layout title="Ubah Supplier">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#64748B] mb-0.5">
                <a href="{{ route('suppliers.index') }}" class="hover:text-[#EA580C]">Data Supplier</a>
                <span>/</span>
                <span class="font-semibold text-[#1E293B]">Ubah {{ $supplier->kode_supplier }}</span>
            </div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Ubah Data &amp; Kelas Supplier</h1>
        </div>
    </x-slot>

    <div class="max-w-2xl mx-auto">
        <div class="lx-card p-6 sm:p-8">
            <form action="{{ route('suppliers.update', $supplier) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nama_supplier" class="lx-label">Nama Supplier</label>
                        <input id="nama_supplier" type="text" name="nama_supplier" class="lx-input" value="{{ old('nama_supplier', $supplier->nama_supplier) }}" required>
                    </div>
                    <div>
                        <label for="supplier_class_id" class="lx-label">Kelas Supplier</label>
                        <select id="supplier_class_id" name="supplier_class_id" class="lx-input" required>
                            @foreach($supplierClasses as $sc)
                                <option value="{{ $sc->id }}" {{ old('supplier_class_id', $supplier->supplier_class_id) == $sc->id ? 'selected' : '' }}>{{ $sc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="kontak_person" class="lx-label">Nama Kontak / PIC</label>
                        <input id="kontak_person" type="text" name="kontak_person" class="lx-input" value="{{ old('kontak_person', $supplier->kontak_person) }}">
                    </div>
                    <div>
                        <label for="telepon" class="lx-label">Nomor Telepon</label>
                        <input id="telepon" type="text" name="telepon" class="lx-input" value="{{ old('telepon', $supplier->telepon) }}">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="email" class="lx-label">Email</label>
                        <input id="email" type="email" name="email" class="lx-input" value="{{ old('email', $supplier->email) }}">
                    </div>
                    <div>
                        <label for="status" class="lx-label">Status</label>
                        <select id="status" name="status" class="lx-input" required>
                            <option value="aktif" {{ old('status', $supplier->status) === 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="nonaktif" {{ old('status', $supplier->status) === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="alamat" class="lx-label">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="3" class="lx-input">{{ old('alamat', $supplier->alamat) }}</textarea>
                </div>

                <div class="pt-4 border-t border-orange-100 flex justify-end gap-3">
                    <a href="{{ route('suppliers.index') }}" class="lx-btn-secondary">Batal</a>
                    <button type="submit" class="lx-btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
