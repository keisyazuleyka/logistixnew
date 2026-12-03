<x-app-layout title="Rincian Supplier">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#64748B] mb-0.5">
                <a href="{{ route('suppliers.index') }}" class="hover:text-[#EA580C]">Data Supplier</a>
                <span>/</span>
                <span class="font-semibold text-[#1E293B]">{{ $supplier->kode_supplier }}</span>
            </div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">{{ $supplier->nama_supplier }}</h1>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('suppliers.edit', $supplier) }}" class="lx-btn-primary !py-2 !px-3 !text-xs">Ubah Supplier</a>
    </x-slot>

    <div class="space-y-6">
        <div class="lx-card p-6 grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <p class="lx-label">Kode &amp; Kelas Supplier</p>
                <p class="font-mono text-sm font-bold text-[#EA580C]">{{ $supplier->kode_supplier }}</p>
                <span class="mt-1 lx-badge bg-orange-50 text-[#C2410C] border border-orange-200">{{ $supplier->class_name }}</span>
            </div>
            <div>
                <p class="lx-label">Kontak</p>
                <p class="text-sm font-semibold text-[#1E293B]">{{ $supplier->kontak_person ?: '-' }}</p>
                <p class="text-xs text-[#64748B]">{{ $supplier->telepon ?: '-' }} • {{ $supplier->email ?: '-' }}</p>
            </div>
            <div>
                <p class="lx-label">Alamat</p>
                <p class="text-xs text-[#1E293B]">{{ $supplier->alamat ?: '-' }}</p>
            </div>
            <div>
                <p class="lx-label">Status</p>
                <span class="lx-badge {{ $supplier->status === 'aktif' ? 'bg-emerald-50 text-[#16A34A] border border-emerald-200' : 'bg-red-50 text-[#DC2626] border border-red-200' }}">
                    {{ strtoupper($supplier->status) }}
                </span>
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
        }" class="lx-card p-5">
            <x-date-range-error :dateFilter="$dateFilter" />
            <form action="{{ route('suppliers.show', $supplier) }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                <div>
                    <label for="sup_start" class="lx-label">Dari Tanggal</label>
                    <input id="sup_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="sup_end" class="lx-label">Sampai Tanggal</label>
                    <input id="sup_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('suppliers.show', $supplier) }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="p-5 border-b border-orange-100">
                <h2 class="text-base font-bold text-[#1E293B]">Riwayat Transaksi Supplier ({{ $transactions->total() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Kode Transaksi</th>
                            <th class="lx-table-th">Tanggal</th>
                            <th class="lx-table-th">Barang</th>
                            <th class="lx-table-th">Kurir Pengirim</th>
                            <th class="lx-table-th text-right">Jumlah</th>
                            <th class="lx-table-th">Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-[#FFF7ED]/50">
                                <td class="lx-table-td font-mono text-xs font-bold text-[#EA580C]">{{ $tx->transaction_code ?? ('TX-' . $tx->id) }}</td>
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                                <td class="lx-table-td font-semibold">{{ $tx->item->nama_barang ?? '-' }}</td>
                                <td class="lx-table-td text-xs">{{ $tx->delivery_personnel_name ?: '-' }}</td>
                                <td class="lx-table-td text-right font-bold text-[#16A34A]">+{{ $tx->jumlah }}</td>
                                <td class="lx-table-td text-xs">{{ $tx->user->full_name ?? 'Sistem' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-[#64748B]">Belum ada riwayat transaksi dari supplier ini.</td></tr>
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
