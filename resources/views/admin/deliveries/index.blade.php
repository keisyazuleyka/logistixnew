<x-app-layout title="Monitoring Pengiriman">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Monitoring Pengiriman &amp; Petugas</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Pantau siapa yang menyiapkan, mengemas, dan mengantarkan setiap transaksi barang keluar</p>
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
                    this.dateError = 'Invalid date range. End date cannot be earlier than start date.';
                    this.invalidStart = true; this.invalidEnd = true;
                }
            }
        }" class="lx-card p-5">
            <x-date-range-error :dateFilter="$dateFilter" />

            <form action="{{ route('admin.deliveries.index') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                <div>
                    <label for="del_start" class="lx-label">Start Date</label>
                    <input id="del_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="del_end" class="lx-label">End Date</label>
                    <input id="del_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="del_status" class="lx-label">Delivery Status</label>
                    <select id="del_status" name="delivery_status" class="lx-input">
                        <option value="all">Semua Status</option>
                        @foreach($deliveryStatuses as $ds)
                            <option value="{{ $ds }}" {{ request('delivery_status') === $ds ? 'selected' : '' }}>{{ $ds }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="del_staff" class="lx-label">Staff Logistic</label>
                    <select id="del_staff" name="staff_logistic_id" class="lx-input">
                        <option value="all">Semua Staff</option>
                        @foreach($staffList as $st)
                            <option value="{{ $st->id }}" {{ request('staff_logistic_id') == $st->id ? 'selected' : '' }}>{{ $st->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="del_item" class="lx-label">Produk</label>
                    <select id="del_item" name="item_id" class="lx-input">
                        <option value="all">Semua Produk</option>
                        @foreach($items as $it)
                            <option value="{{ $it->id }}" {{ request('item_id') == $it->id ? 'selected' : '' }}>{{ $it->nama_barang }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Filter</button>
                    <a href="{{ route('admin.deliveries.index') }}" class="lx-btn-secondary">Reset Filter</a>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Ref. Pengiriman</th>
                            <th class="lx-table-th">Barang &amp; Qty</th>
                            <th class="lx-table-th">Tujuan &amp; Tgl Kirim</th>
                            <th class="lx-table-th">Disiapkan / Diproses</th>
                            <th class="lx-table-th">Kurir Pengirim</th>
                            <th class="lx-table-th text-center">Delivery Status</th>
                            <th class="lx-table-th text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deliveries as $d)
                            <tr class="hover:bg-[#F5F7FB]/70">
                                <td class="lx-table-td font-mono text-xs font-bold text-[#142B4A]">
                                    {{ $d->shipment_reference ?? ('TX-' . $d->id) }}
                                </td>
                                <td class="lx-table-td">
                                    <div class="font-semibold text-[#172033]">{{ $d->item->nama_barang ?? '-' }}</div>
                                    <div class="text-xs text-[#64748B]">Qty: {{ $d->jumlah }} unit</div>
                                </td>
                                <td class="lx-table-td text-xs">
                                    <div class="font-semibold text-[#172033]">{{ $d->destination ?: '-' }}</div>
                                    <div class="text-[#64748B]">{{ $d->delivery_date ? $d->delivery_date->format('d/m/Y') : $d->created_at->format('d/m/Y') }}</div>
                                </td>
                                <td class="lx-table-td text-xs text-[#64748B]">
                                    <div>Oleh: <span class="text-[#172033] font-medium">{{ $d->staffLogistic->full_name ?? $d->user->full_name ?? '-' }}</span></div>
                                    <div>Pick: {{ $d->picker->first_name ?? '-' }} | Pack: {{ $d->packer->first_name ?? '-' }}</div>
                                </td>
                                <td class="lx-table-td text-xs font-semibold text-[#172033]">
                                    {{ $d->delivery_personnel_name ?: 'Belum ditentukan' }}
                                </td>
                                <td class="lx-table-td text-center">
                                    <x-delivery-status-badge :status="$d->delivery_status" />
                                </td>
                                <td class="lx-table-td text-right">
                                    <a href="{{ route('admin.deliveries.show', $d) }}" class="lx-btn-secondary !py-1.5 !px-3 !text-xs">
                                        Lacak
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-[#64748B]">Tidak ada data pengiriman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($deliveries->hasPages())
                <div class="p-4 border-t border-[#E2E8F0]">{{ $deliveries->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>

