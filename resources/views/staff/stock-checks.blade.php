<x-app-layout title="Cek Stok Fisik">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Cek Stok Fisik &amp; Pengajuan Koreksi</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Hitung stok nyata di rak dan ajukan perubahan ke Admin bila ada selisih</p>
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

        <div class="lx-card p-6 border-t-4 border-t-[#EA580C]">
            <h2 class="text-base font-bold text-[#1E293B] mb-4">Ajukan Penyesuaian Stok</h2>
            <form action="{{ route('staff.stock-checks.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                @csrf

                <div>
                    <label for="chk_item" class="lx-label">Pilih Barang</label>
                    <select id="chk_item" name="item_id" class="lx-input" required>
                        <option value="" disabled selected>Pilih Barang...</option>
                        @foreach($items as $item)
                            <option value="{{ $item->id }}">{{ $item->kode_barang }} — {{ $item->nama_barang }} (Tercatat: {{ $item->stok }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="chk_fisik" class="lx-label">Jumlah Stok Fisik Nyata</label>
                    <input id="chk_fisik" type="number" name="stok_fisik" min="0" class="lx-input" placeholder="0" required>
                </div>

                <div>
                    <label for="chk_alasan" class="lx-label">Alasan Selisih</label>
                    <input id="chk_alasan" type="text" name="alasan" class="lx-input" placeholder="Contoh: Barang rusak / selisih hitung rak" required>
                </div>

                <div>
                    <button type="submit" class="lx-btn-primary w-full">Kirim ke Admin</button>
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

            <form action="{{ route('staff.stock-checks') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="fchk_start" class="lx-label">Dari Tanggal</label>
                    <input id="fchk_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="fchk_end" class="lx-label">Sampai Tanggal</label>
                    <input id="fchk_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="fchk_status" class="lx-label">Status Pengajuan</label>
                    <select id="fchk_status" name="status" class="lx-input">
                        <option value="">Semua Status</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('staff.stock-checks') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="p-5 border-b border-orange-100">
                <h2 class="text-base font-bold text-[#1E293B]">Riwayat Pengajuan Saya ({{ $adjustments->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Tanggal</th>
                            <th class="lx-table-th">Barang</th>
                            <th class="lx-table-th text-center">Sistem → Fisik</th>
                            <th class="lx-table-th">Alasan</th>
                            <th class="lx-table-th text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adjustments as $adj)
                            <tr class="hover:bg-[#FFF7ED]/50">
                                <td class="lx-table-td text-xs text-[#64748B]">{{ $adj->created_at->format('d/m/Y H:i') }}</td>
                                <td class="lx-table-td font-semibold">{{ $adj->item->nama_barang ?? '-' }}</td>
                                <td class="lx-table-td text-center text-xs">
                                    {{ $adj->stok_sistem }} → <span class="font-bold">{{ $adj->stok_fisik }}</span>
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
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-[#64748B]">Belum ada pengajuan penyesuaian stok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
