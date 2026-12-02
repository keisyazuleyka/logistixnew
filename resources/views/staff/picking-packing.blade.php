<x-app-layout title="Picking & Packing">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Picking &amp; Packing Gudang</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Antrean pengambilan barang di rak dan pengemasan sebelum pengiriman</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">
                {{ session('success') }}
            </div>
        @endif

        <div class="lx-card p-5">
            <form action="{{ route('staff.picking') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                <div>
                    <label for="pick_status" class="lx-label">Tahap Picking / Packing</label>
                    <select id="pick_status" name="delivery_status" class="lx-input">
                        <option value="all">Semua Tahap Antrean</option>
                        @foreach(['Menunggu Picking', 'Picking', 'Packing', 'Siap Kirim'] as $st)
                            <option value="{{ $st }}" {{ request('delivery_status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Filter</button>
                    <a href="{{ route('staff.picking') }}" class="lx-btn-secondary">Reset Filter</a>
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
                            <th class="lx-table-th">Tujuan</th>
                            <th class="lx-table-th">Status Picking / Packing</th>
                            <th class="lx-table-th text-center">Status Saat Ini</th>
                            <th class="lx-table-th text-right">Aksi Operasional</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($queue as $q)
                            <tr class="hover:bg-[#F5F7FB]/70">
                                <td class="lx-table-td font-mono text-xs font-bold">{{ $q->shipment_reference ?? ('TX-' . $q->id) }}</td>
                                <td class="lx-table-td">
                                    <div class="font-semibold">{{ $q->item->nama_barang ?? '-' }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $q->jumlah }} unit</div>
                                </td>
                                <td class="lx-table-td text-xs">{{ $q->destination ?: '-' }}</td>
                                <td class="lx-table-td text-xs text-[#64748B]">
                                    <div>Pick: {{ $q->picker->full_name ?? 'Belum' }}</div>
                                    <div>Pack: {{ $q->packer->full_name ?? 'Belum' }}</div>
                                </td>
                                <td class="lx-table-td text-center">
                                    <x-delivery-status-badge :status="$q->delivery_status" />
                                </td>
                                <td class="lx-table-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        @if(!$q->picked_at)
                                            <form action="{{ route('staff.picking.pick', $q) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#F59E0B] text-[#142B4A] hover:bg-amber-400">
                                                    Selesai Picking
                                                </button>
                                            </form>
                                        @endif
                                        @if(!$q->packed_at)
                                            <form action="{{ route('staff.picking.pack', $q) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#2563EB] text-white hover:bg-[#1D4ED8]">
                                                    Selesai Packing (Siap Kirim)
                                                </button>
                                            </form>
                                        @endif
                                        @if($q->picked_at && $q->packed_at)
                                            <a href="{{ route('staff.deliveries.show', $q) }}" class="lx-btn-secondary !py-1.5 !px-3 !text-xs">Kirim →</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-[#64748B]">Tidak ada antrean picking atau packing.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($queue->hasPages())
                <div class="p-4 border-t border-[#E2E8F0]">{{ $queue->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>

