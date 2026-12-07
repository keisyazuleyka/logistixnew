<x-app-layout title="Input Stok Masuk">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Input Stok Masuk (Barang Datang dari Supplier)</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Catat penerimaan barang masuk. Kode transaksi IN-YYYYMMDD-XXX dan riwayat mutasi dibuat otomatis.</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('staff.items') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Cek Stok Barang</a>
        <a href="{{ route('staff.daily-report') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">Laporan Harian</a>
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

        <div class="lx-card p-6 border-t-4 border-t-[#16A34A]">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5 pb-4 border-b border-orange-100">
                <div>
                    <h2 class="text-base font-bold text-[#1E293B]">Formulir Penerimaan Stok Masuk</h2>
                    <p class="text-xs text-[#64748B]">Urutan kode harian otomatis: <span class="font-mono font-semibold">IN-{{ now()->format('Ymd') }}-001</span>, <span class="font-mono font-semibold">IN-{{ now()->format('Ymd') }}-002</span>, dst.</p>
                </div>
                <div class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-right">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-[#16A34A]">Kode Otomatis Berikutnya</span>
                    <span class="font-mono text-sm font-extrabold text-[#1E293B]">{{ $nextInboundCode }}</span>
                </div>
            </div>

            <form action="{{ route('staff.incoming.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                @csrf

                <div>
                    <label for="in_item" class="lx-label">Pilih Barang</label>
                    <select id="in_item" name="item_id" class="lx-input" required>
                        <option value="" disabled {{ old('item_id', $preselectedItemId) ? '' : 'selected' }}>Pilih Barang...</option>
                        @foreach($items as $item)
                            <option value="{{ $item->id }}" {{ (string) old('item_id', $preselectedItemId) === (string) $item->id ? 'selected' : '' }}>
                                {{ $item->kode_barang }} — {{ $item->nama_barang }} (Stok: {{ $item->stok }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="in_supplier" class="lx-label">Supplier Pengirim</label>
                    <select id="in_supplier" name="supplier_id" class="lx-input">
                        <option value="">Tanpa Supplier</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ (string) old('supplier_id') === (string) $sup->id ? 'selected' : '' }}>{{ $sup->nama_supplier }} [{{ $sup->class_name }}]</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="in_qty" class="lx-label">Jumlah Masuk</label>
                    <input id="in_qty" type="number" name="jumlah" min="1" value="{{ old('jumlah') }}" class="lx-input" placeholder="0" required>
                </div>

                <div>
                    <label for="in_cond" class="lx-label">Kondisi Barang</label>
                    <select id="in_cond" name="kondisi_barang" class="lx-input" required>
                        @foreach($conditions as $c)
                            <option value="{{ $c }}" {{ old('kondisi_barang') === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="in_courier" class="lx-label">Nama Pengantar Barang</label>
                    <input id="in_courier" type="text" name="delivery_personnel_name" value="{{ old('delivery_personnel_name') }}" class="lx-input" placeholder="Nama sopir / kurir (opsional)">
                </div>

                <div>
                    <label for="in_company" class="lx-label">Perusahaan / Ekspedisi</label>
                    <input id="in_company" type="text" name="delivery_company" value="{{ old('delivery_company') }}" class="lx-input" placeholder="JNE / Armada Supplier">
                </div>

                <div>
                    <label for="in_contact" class="lx-label">Kontak Pengantar</label>
                    <input id="in_contact" type="text" name="delivery_contact" value="{{ old('delivery_contact') }}" class="lx-input" placeholder="0812xxxx">
                </div>

                <div>
                    <label for="in_ref" class="lx-label">Nomor Surat Jalan</label>
                    <input id="in_ref" type="text" name="shipment_reference" value="{{ old('shipment_reference') }}" class="lx-input" placeholder="SJ-001">
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="in_notes" class="lx-label">Catatan Penerimaan</label>
                    <input id="in_notes" type="text" name="keterangan" value="{{ old('keterangan') }}" class="lx-input" placeholder="Catatan kondisi barang atau serah terima">
                </div>

                <div>
                    <button type="submit" class="lx-btn-primary w-full">Simpan Stok Masuk</button>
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
                    this.dateError = '{{ \App\Support\DateRangeFilter::INVALID_RANGE_MESSAGE }}';
                    this.invalidStart = true; this.invalidEnd = true;
                }
            }
        }" class="lx-card p-5">
            <x-date-range-error :dateFilter="$dateFilter" />

            <form action="{{ route('staff.incoming') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                <div>
                    <label for="fin_q" class="lx-label">Cari Kode Transaksi</label>
                    <input id="fin_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="IN-2026...">
                </div>
                <div>
                    <label for="fin_start" class="lx-label">Dari Tanggal</label>
                    <input id="fin_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="fin_end" class="lx-label">Sampai Tanggal</label>
                    <input id="fin_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="fin_item" class="lx-label">Barang</label>
                    <select id="fin_item" name="item_id" class="lx-input">
                        <option value="all">Semua Barang</option>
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
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('staff.incoming') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="p-5 border-b border-orange-100">
                <h2 class="text-base font-bold text-[#1E293B]">Daftar Transaksi Stok Masuk ({{ $transactions->total() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode Transaksi</th>
                            <th class="lx-table-th">Tanggal</th>
                            <th class="lx-table-th">Barang</th>
                            <th class="lx-table-th">Supplier</th>
                            <th class="lx-table-th">Pengantar / Kurir</th>
                            <th class="lx-table-th text-right">Jumlah</th>
                            <th class="lx-table-th text-right">Rincian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-[#FFF7ED]/50">
                                <td class="lx-table-td font-mono text-xs font-bold text-[#EA580C]">{{ $tx->transaction_code ?? ('TX-' . $tx->id) }}</td>
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                                <td class="lx-table-td font-semibold">{{ $tx->item->nama_barang ?? '-' }}</td>
                                <td class="lx-table-td text-xs">{{ $tx->supplier->nama_supplier ?? '-' }}</td>
                                <td class="lx-table-td text-xs">
                                    <div>{{ $tx->delivery_personnel_name ?: '-' }}</div>
                                    @if($tx->delivery_company)
                                        <div class="text-[#64748B]">{{ $tx->delivery_company }}</div>
                                    @endif
                                </td>
                                <td class="lx-table-td text-right font-bold text-[#16A34A]">+{{ $tx->jumlah }}</td>
                                <td class="lx-table-td text-right">
                                    <a href="{{ route('staff.transactions.show', $tx) }}" class="lx-btn-secondary !py-1.5 !px-3 !text-xs">Lihat</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-[#64748B]">Belum ada data stok masuk.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())
                <div class="p-4 border-t border-orange-100">{{ $transactions->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
