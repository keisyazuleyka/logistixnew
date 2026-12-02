<x-app-layout title="Kelola Stok">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Kelola Mutasi Stok</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Catat transaksi barang masuk &amp; barang keluar dan pantau riwayat pergerakan stok</p>
        </div>
    </x-slot>

    <div x-data="{ search: '', typeFilter: 'all' }" class="space-y-6">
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
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Inbound & Outbound Forms --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Stok Masuk Card --}}
            <div class="lx-card p-6 border-t-4 border-t-[#16A34A]">
                <div class="flex items-center justify-between mb-5">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-[#16A34A] flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-[#172033]">Stok Masuk (Inbound)</h2>
                            <p class="text-xs text-[#64748B]">Menambah saldo stok barang di gudang</p>
                        </div>
                    </div>
                    <span class="lx-badge bg-emerald-50 text-[#16A34A] border border-emerald-200">Masuk</span>
                </div>

                <form action="{{ route('stok.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="jenis" value="masuk">

                    <div>
                        <label class="lx-label">Pilih Barang</label>
                        <select name="item_id" class="lx-input" required>
                            <option value="" disabled selected>Pilih Barang...</option>
                            @foreach($items->groupBy('kategori') as $kategori => $barangList)
                                <optgroup label="KATEGORI: {{ strtoupper($kategori ?: 'UMUM') }}">
                                    @foreach($barangList as $item)
                                        <option value="{{ $item->id }}">{{ $item->kode_barang }} — {{ $item->nama_barang }} (Stok: {{ $item->stok }})</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="lx-label">Jumlah Masuk</label>
                            <input type="number" name="jumlah" class="lx-input" placeholder="0" min="1" required>
                        </div>
                        <div>
                            <label class="lx-label">Keterangan / Supplier</label>
                            <input type="text" name="keterangan" class="lx-input" placeholder="Restock barang">
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" class="lx-btn-primary !bg-[#16A34A] hover:!bg-green-700 w-full sm:w-auto">
                            Simpan Stok Masuk
                        </button>
                    </div>
                </form>
            </div>

            {{-- Stok Keluar Card --}}
            <div class="lx-card p-6 border-t-4 border-t-[#DC2626]">
                <div class="flex items-center justify-between mb-5">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-red-500/10 text-[#DC2626] flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-[#172033]">Stok Keluar (Outbound)</h2>
                            <p class="text-xs text-[#64748B]">Mengurangi saldo stok untuk distribusi</p>
                        </div>
                    </div>
                    <span class="lx-badge bg-red-50 text-[#DC2626] border border-red-200">Keluar</span>
                </div>

                <form action="{{ route('stok.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="jenis" value="keluar">

                    <div>
                        <label class="lx-label">Pilih Barang</label>
                        <select name="item_id" class="lx-input" required>
                            <option value="" disabled selected>Pilih Barang...</option>
                            @foreach($items->groupBy('kategori') as $kategori => $barangList)
                                <optgroup label="KATEGORI: {{ strtoupper($kategori ?: 'UMUM') }}">
                                    @foreach($barangList as $item)
                                        <option value="{{ $item->id }}">{{ $item->kode_barang }} — {{ $item->nama_barang }} (Stok: {{ $item->stok }})</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="lx-label">Jumlah Keluar</label>
                            <input type="number" name="jumlah" class="lx-input" placeholder="0" min="1" required>
                        </div>
                        <div>
                            <label class="lx-label">Keterangan / Keperluan</label>
                            <input type="text" name="keterangan" class="lx-input" placeholder="Barang keluar">
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" class="lx-btn-danger w-full sm:w-auto">
                            Simpan Stok Keluar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Stock Transaction History --}}
        <div class="lx-card overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-[#172033]">Riwayat Transaksi Stok</h2>
                    <p class="text-xs text-[#64748B] mt-0.5">Catatan seluruh mutasi barang masuk dan keluar</p>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <select x-model="typeFilter" class="lx-input sm:w-36">
                        <option value="all">Semua Jenis</option>
                        <option value="masuk">Masuk</option>
                        <option value="keluar">Keluar</option>
                    </select>

                    <div class="relative">
                        <svg class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text" x-model="search" class="lx-input !pl-10 sm:w-60" placeholder="Cari barang atau kode...">
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Tanggal</th>
                            <th class="lx-table-th">Kode</th>
                            <th class="lx-table-th">Nama Barang</th>
                            <th class="lx-table-th text-center">Jenis</th>
                            <th class="lx-table-th text-right">Jumlah</th>
                            <th class="lx-table-th">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $t)
                            @php
                                $nama = $t->item->nama_barang ?? 'Barang Terhapus';
                                $kode = $t->item->kode_barang ?? '-';
                            @endphp
                            <tr x-show="(typeFilter === 'all' || typeFilter === '{{ $t->jenis }}') && (search.trim() === '' || @js(strtolower($nama)).includes(search.toLowerCase()) || @js(strtolower($kode)).includes(search.toLowerCase()))"
                                class="hover:bg-[#F5F7FB]/70 transition-colors">
                                <td class="lx-table-td whitespace-nowrap text-xs text-[#64748B]">
                                    {{ $t->created_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="lx-table-td whitespace-nowrap">
                                    <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-lg bg-[#142B4A]/5 text-[#142B4A] border border-[#142B4A]/10">
                                        {{ $kode }}
                                    </span>
                                </td>
                                <td class="lx-table-td font-semibold text-[#172033]">
                                    {{ $nama }}
                                </td>
                                <td class="lx-table-td text-center whitespace-nowrap">
                                    @if($t->jenis === 'masuk')
                                        <span class="lx-badge bg-emerald-50 text-[#16A34A] border border-emerald-200">MASUK</span>
                                    @else
                                        <span class="lx-badge bg-red-50 text-[#DC2626] border border-red-200">KELUAR</span>
                                    @endif
                                </td>
                                <td class="lx-table-td text-right font-bold text-[#172033]">
                                    {{ number_format($t->jumlah, 0, ',', '.') }}
                                </td>
                                <td class="lx-table-td text-xs text-[#64748B]">
                                    {{ $t->keterangan ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-sm text-[#64748B]">
                                    Belum ada transaksi stok dilakukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
