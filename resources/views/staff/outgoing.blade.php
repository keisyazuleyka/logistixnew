<x-app-layout title="Barang Keluar (Outbound)">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Proses Barang Keluar (Outbound)</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Kode transaksi OUT-YYYYMMDD-XXX otomatis dibuat dan pengiriman langsung tercatat</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <ul class="list-disc list-inside text-xs">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="lx-card p-6 border-t-4 border-t-[#2563EB]">
            <h2 class="text-base font-bold text-[#172033] mb-4">Form Pengeluaran Barang &amp; Tracking Pengiriman</h2>
            <form action="{{ route('staff.outgoing.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                @csrf

                <div>
                    <label for="out_item" class="lx-label">Produk</label>
                    <select id="out_item" name="item_id" class="lx-input" required>
                        <option value="" disabled selected>Pilih Barang...</option>
                        @foreach($items as $item)
                            <option value="{{ $item->id }}">{{ $item->kode_barang }} — {{ $item->nama_barang }} (Stok: {{ $item->stok }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="out_qty" class="lx-label">Jumlah Keluar</label>
                    <input id="out_qty" type="number" name="jumlah" min="1" class="lx-input" value="{{ old('jumlah') }}" placeholder="0" required>
                </div>

                <div>
                    <label for="out_courier" class="lx-label">Nama Petugas Pengirim</label>
                    <input id="out_courier" type="text" name="delivery_personnel_name" class="lx-input" value="{{ old('delivery_personnel_name') }}" placeholder="Nama kurir / driver" required>
                </div>

                <div>
                    <label for="out_company" class="lx-label">Perusahaan Kurir / Armada</label>
                    <input id="out_company" type="text" name="delivery_company" class="lx-input" value="{{ old('delivery_company') }}" placeholder="Internal / Ekspedisi">
                </div>

                <div>
                    <label for="out_contact" class="lx-label">Kontak Kurir</label>
                    <input id="out_contact" type="text" name="delivery_contact" class="lx-input" value="{{ old('delivery_contact') }}" placeholder="0812xxxx">
                </div>

                <div>
                    <label for="out_date" class="lx-label">Tanggal Pengiriman</label>
                    <input id="out_date" type="date" name="delivery_date" class="lx-input" value="{{ old('delivery_date', date('Y-m-d')) }}" required>
                </div>

                <div>
                    <label for="out_dest" class="lx-label">Tujuan Pengiriman</label>
                    <input id="out_dest" type="text" name="destination" class="lx-input" value="{{ old('destination') }}" placeholder="Cabang / Alamat tujuan" required>
                </div>

                <div>
                    <label for="out_status" class="lx-label">Status Awal Pengiriman</label>
                    <select id="out_status" name="delivery_status" class="lx-input" required>
                        @foreach($deliveryStatuses as $ds)
                            <option value="{{ $ds }}" {{ old('delivery_status', 'Menunggu Picking') === $ds ? 'selected' : '' }}>{{ $ds }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="out_notes" class="lx-label">Catatan Pengiriman</label>
                    <input id="out_notes" type="text" name="delivery_notes" class="lx-input" value="{{ old('delivery_notes') }}" placeholder="Catatan pengiriman">
                </div>

                <div>
                    <button type="submit" class="lx-btn-primary w-full">Proses Barang Keluar</button>
                </div>
            </form>
        </div>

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

            <form action="{{ route('staff.outgoing') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                <div>
                    <label for="fout_q" class="lx-label">Cari Kode Transaksi</label>
                    <input id="fout_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="OUT-2026...">
                </div>
                <div>
                    <label for="fout_start" class="lx-label">Start Date</label>
                    <input id="fout_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="fout_end" class="lx-label">End Date</label>
                    <input id="fout_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="fout_item" class="lx-label">Produk</label>
                    <select id="fout_item" name="item_id" class="lx-input">
                        <option value="all">Semua Produk</option>
                        @foreach($items as $it)
                            <option value="{{ $it->id }}" {{ request('item_id') == $it->id ? 'selected' : '' }}>{{ $it->nama_barang }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="fout_status" class="lx-label">Delivery Status</label>
                    <select id="fout_status" name="delivery_status" class="lx-input">
                        <option value="all">Semua Status</option>
                        @foreach($deliveryStatuses as $ds)
                            <option value="{{ $ds }}" {{ request('delivery_status') === $ds ? 'selected' : '' }}>{{ $ds }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Filter</button>
                    <a href="{{ route('staff.outgoing') }}" class="lx-btn-secondary">Reset Filter</a>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="p-5 border-b border-[#E2E8F0]">
                <h2 class="text-base font-bold text-[#172033]">Daftar Pengeluaran Barang ({{ $transactions->total() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode Transaksi</th>
                            <th class="lx-table-th">Produk</th>
                            <th class="lx-table-th text-right">Qty</th>
                            <th class="lx-table-th">Tujuan</th>
                            <th class="lx-table-th">Kurir Pengirim</th>
                            <th class="lx-table-th text-center">Status Pengiriman</th>
                            <th class="lx-table-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-[#F5F7FB]/70">
                                <td class="lx-table-td font-mono text-xs font-bold text-[#142B4A]">{{ $tx->transaction_code ?? ('TX-' . $tx->id) }}</td>
                                <td class="lx-table-td font-semibold">{{ $tx->item->nama_barang ?? '-' }}</td>
                                <td class="lx-table-td text-right font-bold text-[#DC2626]">-{{ $tx->jumlah }}</td>
                                <td class="lx-table-td text-xs">{{ $tx->destination ?: '-' }}</td>
                                <td class="lx-table-td text-xs">
                                    <div>{{ $tx->delivery_personnel_name ?: '-' }}</div>
                                    @if($tx->delivery_company)
                                        <div class="text-[#64748B]">{{ $tx->delivery_company }}</div>
                                    @endif
                                </td>
                                <td class="lx-table-td text-center"><x-delivery-status-badge :status="$tx->delivery_status" /></td>
                                <td class="lx-table-td text-right">
                                    <a href="{{ route('staff.deliveries.show', $tx) }}" class="lx-btn-secondary !py-1.5 !px-3 !text-xs">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-[#64748B]">Belum ada transaksi barang keluar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())
                <div class="p-4 border-t border-[#E2E8F0]">{{ $transactions->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
