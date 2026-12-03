<x-app-layout title="Riwayat Transaksi Saya">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Riwayat Transaksi &amp; Aktivitas Saya</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Catatan otomatis seluruh transaksi pribadi Anda (Barang Masuk, Keluar, dan Penyesuaian)</p>
        </div>
    </x-slot>

    <div class="space-y-6">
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

            <form action="{{ route('staff.history') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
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
                        <option value="inbound" {{ request('transaction_type') === 'inbound' ? 'selected' : '' }}>Barang Masuk</option>
                        <option value="outbound" {{ request('transaction_type') === 'outbound' ? 'selected' : '' }}>Barang Keluar</option>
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
                    <h2 class="text-base font-bold text-[#1E293B]">Riwayat Transaksi Pribadi ({{ $histories->total() }})</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr>
                                <th class="lx-table-th">Kode Transaksi</th>
                                <th class="lx-table-th">Tanggal</th>
                                <th class="lx-table-th">Barang</th>
                                <th class="lx-table-th text-center">Jenis</th>
                                <th class="lx-table-th text-center">Stok (Awal → Akhir)</th>
                                <th class="lx-table-th text-right">Rincian</th>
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
                                    <td class="lx-table-td font-mono text-xs font-bold text-[#EA580C]">{{ $h->transaction_code }}</td>
                                    <td class="lx-table-td text-xs text-[#64748B]">{{ $h->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="lx-table-td font-semibold">{{ $h->product_name }}</td>
                                    <td class="lx-table-td text-center">
                                        <span class="lx-badge {{ $h->transaction_type === 'inbound' ? 'bg-emerald-50 text-[#16A34A]' : ($h->transaction_type === 'outbound' ? 'bg-red-50 text-[#DC2626]' : 'bg-orange-50 text-[#EA580C]') }}">
                                            {{ $typeLabel }} ({{ $h->quantity }})
                                        </span>
                                    </td>
                                    <td class="lx-table-td text-center text-xs font-semibold">{{ $h->previous_stock }} → {{ $h->new_stock }}</td>
                                    <td class="lx-table-td text-right">
                                        @if($h->transaction_id)
                                            <a href="{{ route('staff.transactions.show', $h->transaction_id) }}" class="lx-btn-secondary !py-1.5 !px-3 !text-xs">Lihat</a>
                                        @else
                                            <span class="text-xs text-[#64748B]">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-[#64748B]">Tidak ada riwayat transaksi pribadi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($histories->hasPages())
                    <div class="p-4 border-t border-orange-100">{{ $histories->links() }}</div>
                @endif
            </div>

            <div class="lx-card overflow-hidden">
                <div class="p-5 border-b border-orange-100">
                    <h2 class="text-base font-bold text-[#1E293B]">Aktivitas Terakhir Saya</h2>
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
