<x-app-layout title="Data Supplier">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Data Supplier &amp; Kelas Supplier</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Kelola daftar pemasok, kelas prioritas, kontak, dan riwayat pengiriman barang</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('admin.supplier-classes.index') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Kelola Kelas Supplier</a>
    </x-slot>

    <div x-data="{ showAddForm: {{ $errors->any() ? 'true' : 'false' }}, deleteModalOpen: false, deleteAction: '', deleteName: '' }" class="space-y-6">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <ul class="list-disc list-inside text-xs">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="lx-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-[#1E293B]">Tambah Supplier Baru</h2>
                    <p class="text-xs text-[#64748B]">Klik tombol untuk membuka formulir pendaftaran pemasok</p>
                </div>
                <button type="button" @click="showAddForm = !showAddForm" class="lx-btn-primary">
                    <span x-text="showAddForm ? 'Tutup Formulir' : '+ Tambah Supplier'"></span>
                </button>
            </div>

            <form x-show="showAddForm" x-cloak action="{{ route('suppliers.store') }}" method="POST" class="mt-5 pt-5 border-t border-orange-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                @csrf
                <div>
                    <label for="nama_supplier" class="lx-label">Nama Supplier</label>
                    <input id="nama_supplier" type="text" name="nama_supplier" value="{{ old('nama_supplier') }}" class="lx-input" required>
                </div>
                <div>
                    <label for="supplier_class_id" class="lx-label">Kelas Supplier</label>
                    <select id="supplier_class_id" name="supplier_class_id" class="lx-input" required>
                        @foreach($supplierClasses as $sc)
                            <option value="{{ $sc->id }}" {{ old('supplier_class_id') == $sc->id ? 'selected' : '' }}>{{ $sc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="kontak_person" class="lx-label">Nama Kontak / PIC</label>
                    <input id="kontak_person" type="text" name="kontak_person" value="{{ old('kontak_person') }}" class="lx-input">
                </div>
                <div>
                    <label for="telepon" class="lx-label">Nomor Telepon</label>
                    <input id="telepon" type="text" name="telepon" value="{{ old('telepon') }}" class="lx-input">
                </div>
                <div>
                    <label for="email_sup" class="lx-label">Email</label>
                    <input id="email_sup" type="email" name="email" value="{{ old('email') }}" class="lx-input">
                </div>
                <div class="lg:col-span-2">
                    <label for="alamat" class="lx-label">Alamat</label>
                    <input id="alamat" type="text" name="alamat" value="{{ old('alamat') }}" class="lx-input">
                </div>
                <div>
                    <label for="status_sup" class="lx-label">Status</label>
                    <select id="status_sup" name="status" class="lx-input" required>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
                    <button type="submit" class="lx-btn-primary">Simpan Supplier</button>
                </div>
            </form>
        </div>

        <div class="lx-card p-5">
            <form action="{{ route('suppliers.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="filter_sup_q" class="lx-label">Cari Supplier</label>
                    <input id="filter_sup_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="Nama, kode, atau PIC...">
                </div>
                <div>
                    <label for="filter_class" class="lx-label">Kelas Supplier</label>
                    <select id="filter_class" name="supplier_class_id" class="lx-input">
                        <option value="all">Semua Kelas Supplier</option>
                        @foreach($supplierClasses as $sc)
                            <option value="{{ $sc->id }}" {{ request('supplier_class_id') == $sc->id ? 'selected' : '' }}>{{ $sc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter_sup_status" class="lx-label">Status Supplier</label>
                    <select id="filter_sup_status" name="status" class="lx-input">
                        <option value="">Semua Status</option>
                        <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('suppliers.index') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode</th>
                            <th class="lx-table-th">Nama Supplier</th>
                            <th class="lx-table-th">Kelas Supplier</th>
                            <th class="lx-table-th">Kontak</th>
                            <th class="lx-table-th text-center">Transaksi</th>
                            <th class="lx-table-th text-center">Status</th>
                            <th class="lx-table-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $s)
                            <tr class="hover:bg-[#FFF7ED]/50">
                                <td class="lx-table-td font-mono text-xs font-bold text-[#EA580C]">{{ $s->kode_supplier }}</td>
                                <td class="lx-table-td">
                                    <div class="font-semibold text-[#1E293B]">{{ $s->nama_supplier }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $s->alamat ?: '-' }}</div>
                                </td>
                                <td class="lx-table-td">
                                    <span class="lx-badge bg-orange-50 text-[#C2410C] border border-orange-200">{{ $s->class_name }}</span>
                                </td>
                                <td class="lx-table-td text-xs text-[#64748B]">
                                    <div class="font-medium text-[#1E293B]">{{ $s->kontak_person ?: '-' }}</div>
                                    <div>{{ $s->telepon ?: '-' }} {{ $s->email ? '• ' . $s->email : '' }}</div>
                                </td>
                                <td class="lx-table-td text-center font-bold">{{ $s->transactions_count }}</td>
                                <td class="lx-table-td text-center">
                                    <span class="lx-badge {{ $s->status === 'aktif' ? 'bg-emerald-50 text-[#16A34A] border border-emerald-200' : 'bg-red-50 text-[#DC2626] border border-red-200' }}">{{ strtoupper($s->status) }}</span>
                                </td>
                                <td class="lx-table-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('suppliers.show', $s) }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 bg-white text-[#1E293B] hover:bg-slate-50">Lihat</a>
                                        <a href="{{ route('suppliers.edit', $s) }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-orange-200 bg-white text-[#EA580C] hover:bg-orange-50">Ubah</a>
                                        <button type="button"
                                                @click="deleteAction = @js(route('suppliers.destroy', $s)); deleteName = @js($s->nama_supplier); deleteModalOpen = true"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-red-200 bg-white text-[#DC2626] hover:bg-red-50">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-[#64748B]">Tidak ada data supplier.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($suppliers->hasPages())
                <div class="p-4 border-t border-orange-100">{{ $suppliers->links() }}</div>
            @endif
        </div>

        <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div @click.outside="deleteModalOpen = false" class="bg-white rounded-2xl border border-orange-100 shadow-xl max-w-md w-full p-6">
                <h4 class="text-base font-bold text-[#1E293B]">Hapus Supplier?</h4>
                <p class="text-sm text-[#64748B] mt-1">Yakin ingin menghapus supplier <span class="font-semibold text-[#1E293B]" x-text="deleteName"></span>?</p>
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
