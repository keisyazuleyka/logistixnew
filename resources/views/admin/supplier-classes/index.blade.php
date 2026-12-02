<x-app-layout title="Class Supplier">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Manajemen Class Supplier</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Kelola klasifikasi mitra pemasok yang terhubung ke modul Supplier</p>
        </div>
    </x-slot>

    <div x-data="{ editId: null, editName: '', editDesc: '', editColor: 'blue' }" class="space-y-6">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <ul class="list-disc list-inside text-xs">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="lx-card p-6">
            <h2 class="text-base font-bold text-[#172033] mb-4">Tambah Class Supplier Baru</h2>
            <form action="{{ route('admin.supplier-classes.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                @csrf
                <div>
                    <label for="cls_name" class="lx-label">Nama Class Supplier</label>
                    <input id="cls_name" type="text" name="name" class="lx-input" placeholder="Contoh: VIP / Strategis" required>
                </div>
                <div>
                    <label for="cls_color" class="lx-label">Warna Label</label>
                    <select id="cls_color" name="badge_color" class="lx-input" required>
                        <option value="blue">Blue</option>
                        <option value="green">Green</option>
                        <option value="sky">Sky</option>
                        <option value="amber">Amber</option>
                        <option value="slate">Slate</option>
                        <option value="red">Red</option>
                    </select>
                </div>
                <div>
                    <label for="cls_desc" class="lx-label">Deskripsi</label>
                    <input id="cls_desc" type="text" name="description" class="lx-input" placeholder="Kriteria klasifikasi">
                </div>
                <div>
                    <button type="submit" class="lx-btn-primary w-full">Simpan Class</button>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Class Supplier</th>
                            <th class="lx-table-th">Deskripsi</th>
                            <th class="lx-table-th text-center">Jumlah Supplier</th>
                            <th class="lx-table-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($classes as $cls)
                            @php
                                $badgeClass = match($cls->badge_color) {
                                    'green' => 'bg-emerald-50 text-[#16A34A] border-emerald-200',
                                    'sky' => 'bg-sky-50 text-[#0284C7] border-sky-200',
                                    'amber' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'red' => 'bg-red-50 text-[#DC2626] border-red-200',
                                    'slate' => 'bg-slate-100 text-[#142B4A] border-slate-200',
                                    default => 'bg-blue-50 text-[#2563EB] border-blue-200',
                                };
                            @endphp
                            <tr class="hover:bg-[#F5F7FB]/70">
                                <td class="lx-table-td">
                                    <span class="lx-badge border {{ $badgeClass }}">{{ $cls->name }}</span>
                                </td>
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $cls->description ?: '-' }}</td>
                                <td class="lx-table-td text-center font-bold">{{ $cls->suppliers_count }}</td>
                                <td class="lx-table-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                                @click="editId = {{ $cls->id }}; editName = @js($cls->name); editDesc = @js($cls->description ?? ''); editColor = @js($cls->badge_color)"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-[#E2E8F0] bg-white text-[#2563EB] hover:bg-blue-50">
                                            Edit
                                        </button>
                                        <form action="{{ route('admin.supplier-classes.destroy', $cls) }}" method="POST" onsubmit="return confirm('Hapus Class Supplier {{ $cls->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-red-200 text-[#DC2626] hover:bg-red-50">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-[#64748B]">Belum ada Class Supplier.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Edit Modal --}}
        <div x-show="editId !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#142B4A]/60 backdrop-blur-xs">
            <div @click.outside="editId = null" class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xl max-w-md w-full p-6">
                <h3 class="text-base font-bold text-[#172033] mb-4">Edit Class Supplier</h3>
                <form :action="'/admin/supplier-classes/' + editId" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="lx-label">Nama Class</label>
                        <input type="text" name="name" x-model="editName" class="lx-input" required>
                    </div>
                    <div>
                        <label class="lx-label">Warna Label</label>
                        <select name="badge_color" x-model="editColor" class="lx-input" required>
                            <option value="blue">Blue</option>
                            <option value="green">Green</option>
                            <option value="sky">Sky</option>
                            <option value="amber">Amber</option>
                            <option value="slate">Slate</option>
                            <option value="red">Red</option>
                        </select>
                    </div>
                    <div>
                        <label class="lx-label">Deskripsi</label>
                        <input type="text" name="description" x-model="editDesc" class="lx-input">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editId = null" class="lx-btn-secondary">Batal</button>
                        <button type="submit" class="lx-btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

