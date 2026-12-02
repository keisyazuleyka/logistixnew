<x-app-layout title="Barang Masuk (Inbound)">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Penerimaan Barang Masuk (Inbound)</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Catat penerimaan barang dari supplier beserta pemeriksaan kondisi produk</p>
        </div>
    </x-slot>

    <div class="space-y-6">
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

        {{-- Inbound Form --}}
        <div class="lx-card p-6 border-t-4 border-t-[#16A34A]">
            <h2 class="text-base font-bold text-[#172033] mb-4">Form Penerimaan Barang</h2>
            <form action="{{ route('staff.incoming.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                @csrf

                <div class="lg:col-span-2">
                    <label for="in_item" class="lx-label">Produk</label>
                    <select id="in_item" name="item_id" class="lx-input" required>
                        <option value="" disabled selected>Pilih Barang...</option>
                        @foreach($items as $item)
                            <option value="{{ $item->id }}">{{ $item->kode_barang }} — {{ $item->nama_barang }} (Stok: {{ $item->stok }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="in_supplier" class="lx-label">Supplier</label>
                    <select id="in_supplier" name="supplier_id" class="lx-input">
                        <option value="">Tanpa Supplier</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->nama_supplier }} [{{ $sup->klasifikasi }}]</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="in_qty" class="lx-label">Jumlah Masuk</label>
                    <input id="in_qty" type="number" name="jumlah" min="1" class="lx-input" placeholder="0" required>
                </div>

                <div>
                    <label for="in_cond" class="lx-label">Kondisi Produk</label>
                    <select id="in_cond" name="kondisi_barang" class="lx-input" required>
                        @foreach($conditions as $c)
                            <option value="{{ $c }}">{{ $c }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <button type="submit" class="lx-btn-primary !bg-[#16A34A] hover:!bg-green-700 w-full">Catat Barang Masuk</button>
                </div>

                <div class="sm:col-span-2 lg:col-span-6">
                    <label for="in_notes" class="lx-label">Catatan Pemeriksaan / Surat Jalan</label>
                    <input id="in_notes" type="text" name="keterangan" class="lx-input" placeholder="Nomor surat jalan atau catatan inspeksi kuantitas & kondisi">
                </div>
            </form>
        </div>

        {{-- Labeled Filter Bar --}}
        <div x-data="{
            startDate: @js(request('start_date', '')),
            endDate: @js(request('end_date', '')),
            dateError: @js($dateFilter['error'] ?? ''),
            invalidStart: {{ in_array('start_date', $dateFilter['invalid_fields'] ?? [], true) ? 'true' : 'false' }},
            invalidEnd: {{ in_array('end_date', $dateFilter['invalid_fields'] ?? [], true) ? 'true' : 'false' }},
            validateSubmit(e) {
                this.dateError = ''; this.invalidStart = false; this.invalidEnd = false;
                if (this.startDate && this.endDate && this.endDate < this.startDate) {
                    e.preventDefault();
                    this.dateError = 'Invalid date range. End date cannot be earlier than start date.';
                    this.invalidStart = true; this.invalidEnd = true;
                }
            }
        }" class="lx-card p-5">
            <x-date-range-error :dateFilter="$dateFilter" />

            <form action="{{ route('staff.incoming') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                <div>
                    <label for="fin_start" class="lx-label">Start Date</label>
                    <input id="fin_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="fin_end" class="lx-label">End Date</label>
                    <input id="fin_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="fin_item" class="lx-label">Produk</label>
                    <select id="fin_item" name="item_id" class="lx-input">
                        <option value="all">Semua Produk</option>
                        @foreach($items as $it)
                            <option value="{{ $it->id }}" {{ request('item_id') == $it->id ? 'selected' : '' }}>{{ $it->nama_barang }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="fin_sup" class="lx-label">Supplier</label>
                    <select id="fin_sup" name="supplier_id" class="lx-input">
                        <option value="all">Semua Supplier</option>
                        @foreach($allSuppliers as $sup)
                            <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->nama_supplier }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Filter</button>
                    <a href="{{ route('staff.incoming') }}" class="lx-btn-secondary">Reset Filter</a>
                </div>
            </form>
        </div>

        {{-- Table --}}
        <div class="lx-card overflow-hidden">
            <div class="p-5 border-b border-[#E2E8F0]">
                <h2 class="text-base font-bold text-[#172033]">Daftar Penerimaan Barang ({{ $transactions->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Tanggal</th>
                            <th class="lx-table-th">Produk</th>
                            <th class="lx-table-th">Supplier</th>
                            <th class="lx-table-th">Kondisi</th>
                            <th class="lx-table-th text-right">Jumlah</th>
                            <th class="lx-table-th">Petugas</th>
                            <th class="lx-table-th">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-[#F5F7FB]/70">
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                                <td class="lx-table-td font-semibold">{{ $tx->item->nama_barang ?? '-' }}</td>
                                <td class="lx-table-td text-xs">{{ $tx->supplier->nama_supplier ?? '-' }}</td>
                                <td class="lx-table-td text-xs">{{ $tx->kondisi_barang ?? 'Baik' }}</td>
                                <td class="lx-table-td text-right font-bold text-[#16A34A]">+{{ $tx->jumlah }}</td>
                                <td class="lx-table-td text-xs">{{ $tx->user->full_name ?? 'Sistem' }}</td>
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $tx->keterangan ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-[#64748B]">Belum ada data barang masuk.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>

