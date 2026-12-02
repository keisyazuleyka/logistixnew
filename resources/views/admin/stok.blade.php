<x-app-layout title="Transaksi Stok">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Transaksi Stok Masuk &amp; Keluar</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Catat penerimaan barang dari supplier dan pengiriman barang keluar beserta petugas pengirim</p>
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

        {{-- Inbound & Outbound Forms --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Stok Masuk --}}
            <div class="lx-card p-6 border-t-4 border-t-[#16A34A]">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="text-base font-bold text-[#172033]">Stok Masuk (Inbound)</h2>
                        <p class="text-xs text-[#64748B]">Menambah stok barang dari supplier</p>
                    </div>
                    <span class="lx-badge bg-emerald-50 text-[#16A34A] border border-emerald-200">Masuk</span>
                </div>

                <form action="{{ route('stok.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="jenis" value="masuk">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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

                        <div>
                            <label class="lx-label">Supplier (Opsional)</label>
                            <select name="supplier_id" class="lx-input">
                                <option value="">Tanpa Supplier</option>
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->id }}">{{ $sup->nama_supplier }} ({{ $sup->klasifikasi }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="lx-label">Jumlah Masuk</label>
                            <input type="number" name="jumlah" class="lx-input" placeholder="0" min="1" required>
                        </div>
                        <div>
                            <label class="lx-label">Kondisi Barang</label>
                            <select name="kondisi_barang" class="lx-input">
                                @foreach(\App\Models\Transaction::CONDITIONS as $cond)
                                    <option value="{{ $cond }}">{{ $cond }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="lx-label">Keterangan / Catatan</label>
                        <input type="text" name="keterangan" class="lx-input" placeholder="Restock gudang / No. PO">
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" class="lx-btn-primary !bg-[#16A34A] hover:!bg-green-700 w-full sm:w-auto">Simpan Stok Masuk</button>
                    </div>
                </form>
            </div>

            {{-- Stok Keluar --}}
            <div class="lx-card p-6 border-t-4 border-t-[#DC2626]">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="text-base font-bold text-[#172033]">Stok Keluar &amp; Pengiriman (Outbound)</h2>
                        <p class="text-xs text-[#64748B]">Mengurangi stok dan mencatat petugas pengiriman</p>
                    </div>
                    <span class="lx-badge bg-red-50 text-[#DC2626] border border-red-200">Keluar</span>
                </div>

                <form action="{{ route('stok.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="jenis" value="keluar">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                        <div>
                            <label class="lx-label">Jumlah Keluar</label>
                            <input type="number" name="jumlah" class="lx-input" placeholder="0" min="1" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="lx-label">Nama Petugas Pengirim / Kurir</label>
                            <input type="text" name="delivery_personnel_name" class="lx-input" placeholder="Nama pengirim">
                        </div>
                        <div>
                            <label class="lx-label">Staff Logistic Penanggung Jawab</label>
                            <select name="staff_logistic_id" class="lx-input">
                                <option value="">Otomatis / Pilih Staff...</option>
                                @foreach($staffList as $st)
                                    <option value="{{ $st->id }}">{{ $st->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="lx-label">Tanggal Kirim</label>
                            <input type="date" name="delivery_date" class="lx-input" value="{{ date('Y-m-d') }}">
                        </div>
                        <div>
                            <label class="lx-label">No. Referensi Pengiriman</label>
                            <input type="text" name="shipment_reference" class="lx-input" placeholder="Otomatis jika kosong">
                        </div>
                        <div>
                            <label class="lx-label">Status Pengiriman</label>
                            <select name="delivery_status" class="lx-input">
                                @foreach($deliveryStatuses as $ds)
                                    <option value="{{ $ds }}">{{ $ds }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="lx-label">Tujuan Pengiriman</label>
                            <input type="text" name="destination" class="lx-input" placeholder="Gudang Cabang / Pelanggan">
                        </div>
                        <div>
                            <label class="lx-label">Catatan Pengiriman</label>
                            <input type="text" name="delivery_notes" class="lx-input" placeholder="Instruksi pengiriman">
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" class="lx-btn-danger w-full sm:w-auto">Simpan Stok Keluar</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Filter Bar for Transactions --}}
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

            <form action="{{ route('stok.index') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="stok_start" class="lx-label">Start Date</label>
                    <input id="stok_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="stok_end" class="lx-label">End Date</label>
                    <input id="stok_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="stok_jenis" class="lx-label">Jenis Transaksi</label>
                    <select id="stok_jenis" name="jenis" class="lx-input">
                        <option value="">Semua Jenis</option>
                        <option value="masuk" {{ request('jenis') === 'masuk' ? 'selected' : '' }}>Masuk (Inbound)</option>
                        <option value="keluar" {{ request('jenis') === 'keluar' ? 'selected' : '' }}>Keluar (Outbound)</option>
                    </select>
                </div>
                <div>
                    <label for="stok_status" class="lx-label">Status Transaksi</label>
                    <select id="stok_status" name="status_transaksi" class="lx-input">
                        <option value="all">Semua Status</option>
                        @foreach($transactionStatuses as $st)
                            <option value="{{ $st }}" {{ request('status_transaksi') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="stok_supplier" class="lx-label">Supplier</label>
                    <select id="stok_supplier" name="supplier_id" class="lx-input">
                        <option value="all">Semua Supplier</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->nama_supplier }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="stok_item" class="lx-label">Produk</label>
                    <select id="stok_item" name="item_id" class="lx-input">
                        <option value="all">Semua Produk</option>
                        @foreach($items as $it)
                            <option value="{{ $it->id }}" {{ request('item_id') == $it->id ? 'selected' : '' }}>{{ $it->nama_barang }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="stok_delivery" class="lx-label">Status Pengiriman</label>
                    <select id="stok_delivery" name="delivery_status" class="lx-input">
                        <option value="all">Semua Status Pengiriman</option>
                        @foreach($deliveryStatuses as $ds)
                            <option value="{{ $ds }}" {{ request('delivery_status') === $ds ? 'selected' : '' }}>{{ $ds }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Filter</button>
                    <a href="{{ route('stok.index') }}" class="lx-btn-secondary">Reset Filter</a>
                </div>
            </form>
        </div>

        {{-- Transaction History Table --}}
        <div class="lx-card overflow-hidden">
            <div class="p-5 border-b border-[#E2E8F0]">
                <h2 class="text-base font-bold text-[#172033]">Riwayat Transaksi Stok ({{ $transactions->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Tanggal</th>
                            <th class="lx-table-th">Barang</th>
                            <th class="lx-table-th text-center">Jenis</th>
                            <th class="lx-table-th text-right">Jumlah</th>
                            <th class="lx-table-th">Supplier / Tujuan</th>
                            <th class="lx-table-th">Petugas &amp; Pengiriman</th>
                            <th class="lx-table-th text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $t)
                            <tr class="hover:bg-[#F5F7FB]/70">
                                <td class="lx-table-td text-xs text-[#64748B] whitespace-nowrap">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                                <td class="lx-table-td">
                                    <div class="font-semibold text-[#172033]">{{ $t->item->nama_barang ?? 'Barang Terhapus' }}</div>
                                    <div class="text-[11px] font-mono text-[#64748B]">{{ $t->item->kode_barang ?? '-' }}</div>
                                </td>
                                <td class="lx-table-td text-center">
                                    <span class="lx-badge {{ $t->jenis === 'masuk' ? 'bg-emerald-50 text-[#16A34A] border border-emerald-200' : 'bg-red-50 text-[#DC2626] border border-red-200' }}">
                                        {{ strtoupper($t->jenis) }}
                                    </span>
                                </td>
                                <td class="lx-table-td text-right font-bold">{{ $t->jumlah }}</td>
                                <td class="lx-table-td text-xs">
                                    @if($t->jenis === 'masuk')
                                        <div>{{ $t->supplier->nama_supplier ?? '-' }}</div>
                                        <div class="text-[#64748B]">Kondisi: {{ $t->kondisi_barang ?? 'Baik' }}</div>
                                    @else
                                        <div class="font-semibold">{{ $t->destination ?: '-' }}</div>
                                        <div class="font-mono text-[#64748B]">{{ $t->shipment_reference ?? '-' }}</div>
                                    @endif
                                </td>
                                <td class="lx-table-td text-xs">
                                    <div>Input: {{ $t->user->full_name ?? 'Sistem' }}</div>
                                    @if($t->jenis === 'keluar')
                                        <div class="text-[#64748B]">Kurir: {{ $t->delivery_personnel_name ?: '-' }}</div>
                                    @endif
                                </td>
                                <td class="lx-table-td text-center whitespace-nowrap">
                                    @if($t->jenis === 'keluar' && $t->delivery_status)
                                        <a href="{{ route('admin.deliveries.show', $t) }}" class="hover:opacity-80">
                                            <x-delivery-status-badge :status="$t->delivery_status" />
                                        </a>
                                    @else
                                        <span class="lx-badge bg-slate-100 text-[#172033]">{{ ucfirst($t->status_transaksi ?? 'selesai') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-[#64748B]">Tidak ada transaksi stok yang sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
