<x-app-layout title="Kategori Barang">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Kategori Barang</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Kelola kategori untuk mengelompokkan data barang</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <ul class="list-disc list-inside text-xs">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="lx-card p-6">
            <h2 class="text-base font-bold text-[#1E293B] mb-4">Tambah Kategori Baru</h2>
            <form action="{{ route('admin.categories.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                @csrf
                <div>
                    <label for="cat_name" class="lx-label">Nama Kategori</label>
                    <input id="cat_name" type="text" name="name" class="lx-input" placeholder="Contoh: Elektronik" required>
                </div>
                <div>
                    <label for="cat_desc" class="lx-label">Keterangan (Opsional)</label>
                    <input id="cat_desc" type="text" name="description" class="lx-input" placeholder="Catatan singkat kategori">
                </div>
                <div>
                    <button type="submit" class="lx-btn-primary w-full sm:w-auto">Simpan Kategori</button>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Nama Kategori</th>
                            <th class="lx-table-th">Keterangan</th>
                            <th class="lx-table-th text-center">Jumlah Barang</th>
                            <th class="lx-table-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $cat)
                            <tr class="hover:bg-[#FFF7ED]/50">
                                <td class="lx-table-td font-semibold text-[#1E293B]">{{ $cat->name }}</td>
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $cat->description ?: '-' }}</td>
                                <td class="lx-table-td text-center font-bold">{{ $cat->items_count }}</td>
                                <td class="lx-table-td text-right whitespace-nowrap">
                                    <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST" onsubmit="return confirm('Hapus kategori {{ $cat->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-red-200 text-[#DC2626] hover:bg-red-50">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-[#64748B]">Belum ada kategori barang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
