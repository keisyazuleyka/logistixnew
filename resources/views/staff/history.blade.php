<x-app-layout title="Riwayat Transaksi Otomatis">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Riwayat Transaksi Otomatis</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Jejak mutasi stok otomatis yang tercatat permanen setiap ada Stok Masuk (IN) maupun Stok Keluar (OUT)</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <button type="button" onclick="window.print()" class="lx-btn-secondary !py-2 !px-3 !text-xs">Cetak Riwayat</button>
        <a href="{{ route('staff.daily-report') }}" class="lx-btn-primary !py-2 !px-3.5 !text-xs">Laporan Mutasi Harian</a>
    </x-slot>

    <div class="space-y-6">
        {{-- Kop Cetak --}}
        <div class="print-only border-b-2 border-slate-800 pb-4 mb-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logistix-logo.png') }}" alt="LOGISTIX" class="h-9 w-auto">
                    <div>
                        <h1 class="text-lg font-extrabold text-slate-900 uppercase">Riwayat Transaksi Otomatis Gudang</h1>
                        <p class="text-xs text-slate-600">Dicetak pada {{ now()->format('d/m/Y H:i') }} oleh {{ Auth::user()->full_name }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Info Sistem Pencatatan Otomatis --}}
        <div class="rounded-2xl border border-orange-200 bg-[#FFF7ED] px-4 py-3 flex flex-wrap items-center justify-between gap-3 no-print">
            <div class="text-xs text-[#9A3412]">
                <span class="font-bold">Pencatatan Otomatis Aktif:</span>
                Setiap input stok masuk (<span class="font-mono font-bold">IN-YYYYMMDD-XXX</span>) dan stok keluar (<span class="font-mono font-bold">OUT-YYYYMMDD-XXX</span>) langsung merekam stok sebelum &amp; sesudah secara otomatis dan tidak dapat dimanipulasi.
            </div>
            <div class="flex items-center gap-2 text-xs font-bold">
                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-[#16A34A] border border-emerald-200">Masuk: {{ $countInbound }}</span>
                <span class="px-2.5 py-1 rounded-lg bg-red-50 text-[#DC2626] border border-red-200">Keluar: {{ $countOutbound }}</span>
                <span class="px-2.5 py-1 rounded-lg bg-white text-[#EA580C] border border-orange-200">Penyesuaian: {{ $countAdjustment }}</span>
            </div>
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
        }" class="lx-card p-5 space-y-4 no-print">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-orange-100">
                <div class="inline-flex p-1 rounded-xl bg-[#FFF7ED] border border-orange-100">
                    <a href="{{ route('staff.history', array_merge(request()->except('page'), ['scope' => 'all'])) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ ($scope ?? 'all') === 'all' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#64748B] hover:text-[#EA580C]' }}">
                        Semua Mutasi Gudang
                    </a>
                    <a href="{{ route('staff.history', array_merge(request()->except('page'), ['scope' => 'mine'])) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ ($scope ?? 'all') === 'mine' ? 'bg-[#EA580C] text-white shadow-xs' : 'text-[#64748B] hover:text-[#EA580C]' }}">
                        Transaksi Saya Saja
                    </a>
                </div>
            </div>

            <x-date-range-error :dateFilter="$dateFilter" />

            <form action="{{ route('staff.history') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <input type="hidden" name="scope" value="{{ $scope ?? 'all' }}">
                <div>
                    <label for="sh_q" class="lx-label">Cari Kode / Barang</label>
                    <input id="sh_q" type="text" name="q" value="{{ request('q') }}" class="lx-input" placeholder="IN-2026... / OUT-2026...">
                </div>
                <div>
                    <label for="sh_start" class="lx-label">Dari Tanggal</label>
                    <input id="sh_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="sh_end" class="lx-label">Sampai Tanggal</label>
                    <input id="sh_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="sh_type" class="lx-label">Jenis Transaksi</label>
                    <select id="sh_type" name="transaction_type" class="lx-input">
                        <option value="all">Semua Jenis</option>
                        <option value="inbound" {{ request('transaction_type') === 'inbound' ? 'selected' : '' }}>Stok Masuk (IN)</option>
                        <option value="outbound" {{ request('transaction_type') === 'outbound' ? 'selected' : '' }}>Stok Keluar (OUT)</option>
                        <option value="adjustment" {{ request('transaction_type') === 'adjustment' ? 'selected' : '' }}>Penyesuaian Stok</option>
                    </select>
                </div>
                <div>
                    <label for="sh_status" class="lx-label">Status Transaksi</label>
                    <select id="sh_status" name="status" class="lx-input">
                        <option value="all">Semua Status</option>
                        @foreach($transactionStatuses as $ts)
                            <option value="{{ $ts }}" {{ request('status') === $ts ? 'selected' : '' }}>{{ ucfirst($ts) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sh_item" class="lx-label">Barang</label>
                    <select id="sh_item" name="item_id" class="lx-input">
                        <option value="all">Semua Barang</option>
                        @foreach($items as $it)
                            <option value="{{ $it->id }}" {{ request('item_id') == $it->id ? 'selected' : '' }}>{{ $it->nama_barang }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 sm:col-span-2">
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('staff.history') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            <div class="lx-card overflow-hidden xl:col-span-2">
                <div class="p-5 border-b border-orange-100">
                    <h2 class="text-base font-bold text-[#1E293B]">Daftar Riwayat Transaksi Otomatis ({{ $histories->total() }})</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr>
                                <th class="lx-table-th">Kode Transaksi</th>
                                <th class="lx-table-th">Waktu</th>
                                <th class="lx-table-th">Barang</th>
                                <th class="lx-table-th text-center">Jenis &amp; Jumlah</th>
                                <th class="lx-table-th text-center">Stok (Awal → Akhir)</th>
                                <th class="lx-table-th">Petugas</th>
                                <th class="lx-table-th text-right no-print">Rincian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($histories as $h)
                                @php
                                    $typeLabel = match($h->transaction_type) {
                                        'inbound' => 'MASUK',
                                        'outbound' => 'KELUAR',
                                        default => 'PENYESUAIAN',
                                    };
                                @endphp
                                <tr class="hover:bg-[#FFF7ED]/50">
                                    <td class="lx-table-td font-mono text-xs font-bold text-[#EA580C] whitespace-nowrap">{{ $h->transaction_code }}</td>
                                    <td class="lx-table-td text-xs text-[#64748B] whitespace-nowrap">{{ $h->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="lx-table-td">
                                        <div class="font-semibold text-[#1E293B]">{{ $h->product_name }}</div>
                                        <div class="text-[11px] font-mono text-[#64748B]">{{ $h->product_code }}</div>
                                    </td>
                                    <td class="lx-table-td text-center">
                                        <span class="lx-badge {{ $h->transaction_type === 'inbound' ? 'bg-emerald-50 text-[#16A34A]' : ($h->transaction_type === 'outbound' ? 'bg-red-50 text-[#DC2626]' : 'bg-orange-50 text-[#EA580C]') }}">
                                            {{ $typeLabel }} ({{ $h->transaction_type === 'inbound' ? '+' : ($h->transaction_type === 'outbound' ? '-' : '') }}{{ $h->quantity }})
                                        </span>
                                    </td>
                                    <td class="lx-table-td text-center text-xs font-semibold">{{ $h->previous_stock }} → {{ $h->new_stock }}</td>
                                    <td class="lx-table-td text-xs">
                                        <div class="font-semibold text-[#1E293B]">{{ $h->user_name }}</div>
                                        @if($h->supplier_name)
                                            <div class="text-[#64748B]">{{ $h->supplier_name }}</div>
                                        @elseif($h->delivery_personnel_name)
                                            <div class="text-[#64748B]">{{ $h->delivery_personnel_name }}</div>
                                        @endif
                                    </td>
                                    <td class="lx-table-td text-right no-print">
                                        @if($h->transaction_id)
                                            <a href="{{ route('staff.transactions.show', $h->transaction_id) }}" class="lx-btn-secondary !py-1.5 !px-3 !text-xs">Lihat</a>
                                        @else
                                            <span class="text-xs text-[#64748B]">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-[#64748B]">Tidak ada riwayat transaksi yang sesuai filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($histories->hasPages())
                    <div class="p-4 border-t border-orange-100 no-print">{{ $histories->links() }}</div>
                @endif
            </div>

            <div class="lx-card overflow-hidden no-print">
                <div class="p-5 border-b border-orange-100">
                    <h2 class="text-base font-bold text-[#1E293B]">Log Aktivitas Terakhir Saya</h2>
                </div>
                <div class="divide-y divide-slate-100 max-h-[520px] overflow-y-auto">
                    @forelse($myLogs as $log)
                        <div class="px-5 py-3.5">
                            <p class="text-xs font-semibold text-[#1E293B]">{{ $log->description }}</p>
                            <p class="text-[11px] text-[#64748B] mt-0.5">{{ $log->module }} • {{ $log->created_at->format('d/m/Y H:i') }}</p>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-[#64748B]">Belum ada aktivitas tercatat.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
