<x-app-layout title="Barang Masuk & Keluar">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Transaksi Barang Masuk &amp; Keluar</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Pilih jenis transaksi lalu isi formulir di bawah ini. Kode dan riwayat dibuat otomatis.</p>
        </div>
    </x-slot>

    <div x-data="{ mode: 'masuk' }" class="space-y-6">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <ul class="list-disc list-inside text-xs">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- Pemilih Mode Sederhana: Barang Masuk / Barang Keluar --}}
        <div class="lx-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-6 pb-4 border-b border-orange-100">
                <div class="inline-flex p-1 rounded-xl bg-[#FFF7ED] border border-orange-100">
                    <button type="button" @click="mode = 'masuk'"
                            :class="mode === 'masuk' ? 'bg-[#EA580C] text-white shadow-sm' : 'text-[#64748B] hover:text-[#EA580C]'"
                            class="px-5 py-2.5 rounded-lg text-sm font-bold transition">
                        + Catat Barang Masuk
                    </button>
                    <button type="button" @click="mode = 'keluar'"
                            :class="mode === 'keluar' ? 'bg-[#EA580C] text-white shadow-sm' : 'text-[#64748B] hover:text-[#EA580C]'"
                            class="px-5 py-2.5 rounded-lg text-sm font-bold transition">
                        - Catat Barang Keluar
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-[#1E293B]">
                        Kode Masuk Berikutnya: <strong class="font-mono text-[#16A34A]">{{ $nextInboundCode }}</strong>
                    </span>
                    <span class="px-3 py-1.5 rounded-xl bg-orange-50 border border-orange-200 text-[#1E293B]">
                        Kode Keluar Berikutnya: <strong class="font-mono text-[#EA580C]">{{ $nextOutboundCode }}</strong>
                    </span>
                </div>
            </div>

            {{-- Form Barang Masuk --}}
            <form x-show="mode === 'masuk'" action="{{ route('stok.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="jenis" value="masuk">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="lg:col-span-2">
                        <label class="lx-label">Pilih Barang</label>
                        <select name="item_id" class="lx-input" required>
                            <option value="" disabled selected>Pilih Barang...</option>
                            @foreach($items->groupBy('kategori') as $kategori => $barangList)
                                <optgroup label="Kategori: {{ strtoupper($kategori ?: 'Umum') }}">
                                    @foreach($barangList as $item)
                                        <option value="{{ $item->id }}">{{ $item->kode_barang }} — {{ $item->nama_barang }} (Stok: {{ $item->stok }})</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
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

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="lx-label">Supplier</label>
                        <select name="supplier_id" class="lx-input">
                            <option value="">Tanpa Supplier</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->nama_supplier }} ({{ $sup->class_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="lx-label">Nama Petugas Pengantar</label>
                        <input type="text" name="delivery_personnel_name" class="lx-input" placeholder="Opsional">
                    </div>
                    <div>
                        <label class="lx-label">Ekspedisi / Perusahaan</label>
                        <input type="text" name="delivery_company" class="lx-input" placeholder="Contoh: JNE / Kurir Toko">
                    </div>
                    <div>
                        <label class="lx-label">Kontak Pengantar</label>
                        <input type="text" name="delivery_contact" class="lx-input" placeholder="No. HP (Opsional)">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="lx-label">Nomor Surat Jalan / Referensi</label>
                        <input type="text" name="shipment_reference" class="lx-input" placeholder="SJ-001 (Opsional)">
                    </div>
                    <div>
                        <label class="lx-label">Catatan Penerimaan</label>
                        <input type="text" name="keterangan" class="lx-input" placeholder="Catatan tambahan (Opsional)">
                    </div>
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit" class="lx-btn-primary">Simpan Barang Masuk</button>
                </div>
            </form>

            {{-- Form Barang Keluar --}}
            <form x-show="mode === 'keluar'" x-cloak action="{{ route('stok.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="jenis" value="keluar">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="lg:col-span-2">
                        <label class="lx-label">Pilih Barang</label>
                        <select name="item_id" class="lx-input" required>
                            <option value="" disabled selected>Pilih Barang...</option>
                            @foreach($items->groupBy('kategori') as $kategori => $barangList)
                                <optgroup label="Kategori: {{ strtoupper($kategori ?: 'Umum') }}">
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
                    <div>
                        <label class="lx-label">Status Pengiriman</label>
                        <select name="delivery_status" class="lx-input">
                            @foreach($deliveryStatuses as $ds)
                                <option value="{{ $ds }}">{{ $ds === 'Menunggu Picking' ? 'Menunggu Disiapkan' : $ds }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="lx-label">Tujuan Pengiriman</label>
                        <input type="text" name="destination" class="lx-input" placeholder="Cabang / Nama Penerima">
                    </div>
                    <div>
                        <label class="lx-label">Nama Petugas Pengirim</label>
                        <input type="text" name="delivery_personnel_name" class="lx-input" placeholder="Nama kurir">
                    </div>
                    <div>
                        <label class="lx-label">Ekspedisi / Armada</label>
                        <input type="text" name="delivery_company" class="lx-input" placeholder="Nama ekspedisi">
                    </div>
                    <div>
                        <label class="lx-label">Kontak Kurir</label>
                        <input type="text" name="delivery_contact" class="lx-input" placeholder="No. HP kurir">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="lx-label">Staff Gudang Penanggung Jawab</label>
                        <select name="staff_logistic_id" class="lx-input">
                            <option value="">Otomatis</option>
                            @foreach($staffList as $st)
                                <option value="{{ $st->id }}">{{ $st->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="lx-label">Tanggal Kirim</label>
                        <input type="date" name="delivery_date" class="lx-input" value="{{ date('Y-m-d') }}">
                    </div>
                    <div>
                        <label class="lx-label">Catatan Pengiriman</label>
                        <input type="text" name="delivery_notes" class="lx-input" placeholder="Catatan tambahan (Opsional)">
                    </div>
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit" class="lx-btn-primary">Simpan Barang Keluar</button>
                </div>
            </form>
        </div>

        {{-- Bar Pencarian & Saring --}}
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

            <form action="{{ route('stok.index') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="stok_q" class="lx-label">Cari Kode Transaksi / Kurir</label>
                    <input id="stok_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="IN-2026... / OUT-2026...">
                </div>
                <div>
                    <label for="stok_start" class="lx-label">Dari Tanggal</label>
                    <input id="stok_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="stok_end" class="lx-label">Sampai Tanggal</label>
                    <input id="stok_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="stok_jenis" class="lx-label">Jenis Transaksi</label>
                    <select id="stok_jenis" name="jenis" class="lx-input">
                        <option value="">Semua Jenis</option>
                        <option value="masuk" {{ request('jenis') === 'masuk' ? 'selected' : '' }}>Barang Masuk</option>
                        <option value="keluar" {{ request('jenis') === 'keluar' ? 'selected' : '' }}>Barang Keluar</option>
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
                    <label for="stok_item" class="lx-label">Barang</label>
                    <select id="stok_item" name="item_id" class="lx-input">
                        <option value="all">Semua Barang</option>
                        @foreach($items as $it)
                            <option value="{{ $it->id }}" {{ request('item_id') == $it->id ? 'selected' : '' }}>{{ $it->nama_barang }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('stok.index') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="p-5 border-b border-orange-100">
                <h2 class="text-base font-bold text-[#1E293B]">Daftar Transaksi Barang ({{ $transactions->total() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode Transaksi</th>
                            <th class="lx-table-th">Tanggal</th>
                            <th class="lx-table-th">Barang</th>
                            <th class="lx-table-th text-center">Jenis</th>
                            <th class="lx-table-th text-right">Jumlah</th>
                            <th class="lx-table-th">Supplier / Tujuan</th>
                            <th class="lx-table-th">Petugas &amp; Kurir</th>
                            <th class="lx-table-th text-right">Rincian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $t)
                            <tr class="hover:bg-[#FFF7ED]/50">
                                <td class="lx-table-td font-mono text-xs font-bold text-[#EA580C] whitespace-nowrap">{{ $t->transaction_code ?? ('TX-' . $t->id) }}</td>
                                <td class="lx-table-td text-xs text-[#64748B] whitespace-nowrap">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                                <td class="lx-table-td font-semibold text-[#1E293B]">{{ $t->item->nama_barang ?? 'Barang Terhapus' }}</td>
                                <td class="lx-table-td text-center">
                                    <span class="lx-badge {{ $t->jenis === 'masuk' ? 'bg-emerald-50 text-[#16A34A] border border-emerald-200' : 'bg-red-50 text-[#DC2626] border border-red-200' }}">
                                        {{ $t->jenis === 'masuk' ? 'MASUK' : 'KELUAR' }}
                                    </span>
                                </td>
                                <td class="lx-table-td text-right font-bold">{{ $t->jumlah }}</td>
                                <td class="lx-table-td text-xs">
                                    @if($t->jenis === 'masuk')
                                        {{ $t->supplier->nama_supplier ?? '-' }}
                                    @else
                                        {{ $t->destination ?: '-' }}
                                    @endif
                                </td>
                                <td class="lx-table-td text-xs">
                                    <div>Oleh: {{ $t->user->full_name ?? 'Sistem' }}</div>
                                    @if($t->delivery_personnel_name)
                                        <div class="text-[#64748B]">Kurir: {{ $t->delivery_personnel_name }}</div>
                                    @endif
                                </td>
                                <td class="lx-table-td text-right">
                                    <a href="{{ route('admin.transactions.show', $t) }}" class="lx-btn-secondary !py-1.5 !px-3 !text-xs">Lihat</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-10 text-center text-sm text-[#64748B]">Tidak ada transaksi barang yang sesuai filter.</td></tr>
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
