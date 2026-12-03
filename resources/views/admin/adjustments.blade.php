<x-app-layout title="Penyesuaian Stok">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Persetujuan Penyesuaian Stok</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Stok barang hanya berubah setelah Admin menyetujui pengajuan cek fisik</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">{{ session('success') }}</div>
        @endif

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

            <form action="{{ route('admin.adjustments.index') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                <div>
                    <label for="adj_start" class="lx-label">Dari Tanggal</label>
                    <input id="adj_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="adj_end" class="lx-label">Sampai Tanggal</label>
                    <input id="adj_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="adj_status" class="lx-label">Status Pengajuan</label>
                    <select id="adj_status" name="status" class="lx-input">
                        <option value="">Semua Status</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                </div>
                <div>
                    <label for="adj_item" class="lx-label">Barang</label>
                    <select id="adj_item" name="item_id" class="lx-input">
                        <option value="all">Semua Barang</option>
                        @foreach($items as $it)
                            <option value="{{ $it->id }}" {{ request('item_id') == $it->id ? 'selected' : '' }}>{{ $it->nama_barang }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('admin.adjustments.index') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Tanggal</th>
                            <th class="lx-table-th">Barang</th>
                            <th class="lx-table-th">Diajukan Oleh</th>
                            <th class="lx-table-th text-center">Sistem → Fisik</th>
                            <th class="lx-table-th">Alasan</th>
                            <th class="lx-table-th text-center">Status</th>
                            <th class="lx-table-th text-right">Keputusan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adjustments as $adj)
                            <tr class="hover:bg-[#FFF7ED]/50">
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $adj->created_at->format('d/m/Y H:i') }}</td>
                                <td class="lx-table-td font-semibold text-[#1E293B]">{{ $adj->item->nama_barang ?? '-' }}</td>
                                <td class="lx-table-td text-xs">{{ $adj->requester->full_name ?? '-' }}</td>
                                <td class="lx-table-td text-center text-xs">
                                    <span>{{ $adj->stok_sistem }}</span> → <span class="font-bold">{{ $adj->stok_fisik }}</span>
                                    <span class="ml-1 font-bold {{ $adj->selisih < 0 ? 'text-[#DC2626]' : 'text-[#16A34A]' }}">
                                        ({{ $adj->selisih >= 0 ? '+' : '' }}{{ $adj->selisih }})
                                    </span>
                                </td>
                                <td class="lx-table-td text-xs text-[#64748B]">
                                    <div>{{ $adj->alasan }}</div>
                                    @if($adj->admin_notes)
                                        <div class="text-[11px] text-[#EA580C] mt-0.5">Catatan Admin: {{ $adj->admin_notes }}</div>
                                    @endif
                                </td>
                                <td class="lx-table-td text-center">
                                    @if($adj->status === 'approved')
                                        <span class="lx-badge bg-emerald-50 text-[#16A34A] border border-emerald-200">DISETUJUI</span>
                                    @elseif($adj->status === 'rejected')
                                        <span class="lx-badge bg-red-50 text-[#DC2626] border border-red-200">DITOLAK</span>
                                    @else
                                        <span class="lx-badge bg-orange-50 text-[#EA580C] border border-orange-200">MENUNGGU</span>
                                    @endif
                                </td>
                                <td class="lx-table-td text-right">
                                    @if($adj->status === 'pending')
                                        <div class="flex flex-col sm:flex-row items-end justify-end gap-2">
                                            <form action="{{ route('admin.adjustments.approve', $adj) }}" method="POST" class="flex items-center gap-1">
                                                @csrf
                                                <input type="text" name="admin_notes" class="lx-input !py-1 !px-2 !text-xs w-28" placeholder="Catatan (ops)">
                                                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#16A34A] text-white hover:bg-green-700">Setujui</button>
                                            </form>
                                            <form action="{{ route('admin.adjustments.reject', $adj) }}" method="POST" class="flex items-center gap-1">
                                                @csrf
                                                <input type="text" name="admin_notes" class="lx-input !py-1 !px-2 !text-xs w-28" placeholder="Alasan tolak">
                                                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-red-200 text-[#DC2626] hover:bg-red-50">Tolak</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-xs text-[#64748B]">Oleh {{ $adj->approver->first_name ?? 'Admin' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-[#64748B]">Belum ada pengajuan penyesuaian stok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($adjustments->hasPages())
                <div class="p-4 border-t border-orange-100">{{ $adjustments->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
