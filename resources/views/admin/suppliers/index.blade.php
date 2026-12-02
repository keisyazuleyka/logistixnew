<x-app-layout title="Manajemen Supplier">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Manajemen Supplier &amp; Klasifikasi</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Kelola mitra pemasok, klasifikasi prioritas, kontak, dan riwayat transaksi</p>
        </div>
    </x-slot>

    <div x-data="{ deleteModalOpen: false, deleteAction: '', deleteName: '' }" class="space-y-6">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Add Supplier Form --}}
        <div class="lx-card p-5 sm:p-6">
            <h2 class="text-base font-bold text-[#172033] mb-4">Tambah Supplier Baru</h2>
            <form action="{{ route('suppliers.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                @csrf

                <div>
                    <label for="nama_supplier" class="lx-label">Nama Supplier</label>
                    <input id="nama_supplier" type="text" name="nama_supplier" value="{{ old('nama_supplier') }}" class="lx-input" placeholder="PT Nusantara Logistik" required>
                </div>

                <div>
                    <label for="klasifikasi" class="lx-label">Klasifikasi Supplier</label>
                    <select id="klasifikasi" name="klasifikasi" class="lx-input" required>
                        @foreach($classifications as $c)
                            <option value="{{ $c }}" {{ old('klasifikasi', 'Reguler') === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="kontak_person" class="lx-label">Kontak Person</label>
                    <input id="kontak_person" type="text" name="kontak_person" value="{{ old('kontak_person') }}" class="lx-input" placeholder="Nama PIC">
                </div>

                <div>
                    <label for="telepon" class="lx-label">No. Telepon</label>
                    <input id="telepon" type="text" name="telepon" value="{{ old('telepon') }}" class="lx-input" placeholder="0812xxxx">
                </div>

                <div>
                    <label for="email_sup" class="lx-label">Email</label>
                    <input id="email_sup" type="email" name="email" value="{{ old('email') }}" class="lx-input" placeholder="supplier@company.co.id">
                </div>

                <div class="lg:col-span-2">
                    <label for="alamat" class="lx-label">Alamat</label>
                    <input id="alamat" type="text" name="alamat" value="{{ old('alamat') }}" class="lx-input" placeholder="Alamat gudang / kantor supplier">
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

        {{-- Labeled Filter Bar --}}
        <div class="lx-card p-5">
            <form action="{{ route('suppliers.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="filter_sup_q" class="lx-label">Cari Supplier</label>
                    <input id="filter_sup_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="Nama, kode, atau PIC...">
                </div>

                <div>
                    <label for="filter_klasifikasi" class="lx-label">Klasifikasi Supplier</label>
                    <select id="filter_klasifikasi" name="klasifikasi" class="lx-input">
                        <option value="all">Semua Klasifikasi</option>
                        @foreach($classifications as $c)
                            <option value="{{ $c }}" {{ request('klasifikasi') === $c ? 'selected' : '' }}>{{ $c }}</option>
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
                    <button type="submit" class="lx-btn-primary">Filter</button>
                    <a href="{{ route('suppliers.index') }}" class="lx-btn-secondary">Reset Filter</a>
                </div>
            </form>
        </div>

        {{-- Suppliers Table --}}
        <div class="lx-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode</th>
                            <th class="lx-table-th">Nama Supplier</th>
                            <th class="lx-table-th">Klasifikasi</th>
                            <th class="lx-table-th">Kontak</th>
                            <th class="lx-table-th text-center">Transaksi</th>
                            <th class="lx-table-th text-center">Status</th>
                            <th class="lx-table-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $s)
                            @php
                                $clsBadge = match($s->klasifikasi) {
                                    'Prioritas' => 'bg-blue-50 text-[#2563EB] border-blue-200',
                                    'Internasional' => 'bg-sky-50 text-[#0284C7] border-sky-200',
                                    'Lokal' => 'bg-emerald-50 text-[#16A34A] border-emerald-200',
                                    'Cadangan' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    default => 'bg-slate-100 text-[#142B4A] border-slate-200',
                                };
                            @endphp
                            <tr class="hover:bg-[#F5F7FB]/70">
                                <td class="lx-table-td font-mono text-xs font-bold">{{ $s->kode_supplier }}</td>
                                <td class="lx-table-td">
                                    <div class="font-semibold text-[#172033]">{{ $s->nama_supplier }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $s->alamat ?: '-' }}</div>
                                </td>
                                <td class="lx-table-td">
                                    <span class="lx-badge border {{ $clsBadge }}">{{ $s->klasifikasi }}</span>
                                </td>
                                <td class="lx-table-td text-xs text-[#64748B]">
                                    <div class="font-medium text-[#172033]">{{ $s->kontak_person ?: '-' }}</div>
                                    <div>{{ $s->telepon ?: '-' }} {{ $s->email ? '• ' . $s->email : '' }}</div>
                                </td>
                                <td class="lx-table-td text-center font-bold">{{ $s->transactions_count }}</td>
                                <td class="lx-table-td text-center">
                                    <span class="lx-badge {{ $s->status === 'aktif' ? 'bg-emerald-50 text-[#16A34A] border border-emerald-200' : 'bg-red-50 text-[#DC2626] border border-red-200' }}">
                                        {{ strtoupper($s->status) }}
                                    </span>
                                </td>
                                <td class="lx-table-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('suppliers.show', $s) }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-[#E2E8F0] bg-white text-[#142B4A] hover:bg-slate-50">Detail</a>
                                        <a href="{{ route('suppliers.edit', $s) }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-[#E2E8F0] bg-white text-[#2563EB] hover:bg-blue-50">Edit</a>
                                        <button type="button"
                                                @click="deleteAction = @js(route('suppliers.destroy', $s)); deleteName = @js($s->nama_supplier); deleteModalOpen = true"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-red-200 bg-white text-[#DC2626] hover:bg-red-50">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-[#64748B]">Tidak ada data supplier.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#142B4A]/60 backdrop-blur-xs">
            <div @click.outside="deleteModalOpen = false" class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xl max-w-md w-full p-6">
                <h4 class="text-base font-bold text-[#172033]">Hapus Supplier?</h4>
                <p class="text-sm text-[#64748B] mt-1">Hapus supplier <span class="font-semibold text-[#172033]" x-text="deleteName"></span>?</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" @click="deleteModalOpen = false" class="lx-btn-secondary !py-2">Batal</button>
                    <form :action="deleteAction" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="lx-btn-danger !py-2">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

