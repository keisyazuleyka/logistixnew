<x-app-layout title="Log Aktivitas">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#1E293B]">Log Aktivitas Sistem</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Catatan lengkap semua kegiatan Admin dan Staff Gudang</p>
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

            <form action="{{ route('admin.activity-logs.index') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                <div>
                    <label for="log_start" class="lx-label">Dari Tanggal</label>
                    <input id="log_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="log_end" class="lx-label">Sampai Tanggal</label>
                    <input id="log_end" type="date" name="end_date" x-model="endDate" :class="invalidEnd ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="log_user" class="lx-label">Pengguna</label>
                    <select id="log_user" name="user_id" class="lx-input">
                        <option value="all">Semua Pengguna</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="log_role" class="lx-label">Peran</label>
                    <select id="log_role" name="role" class="lx-input">
                        <option value="">Semua Peran</option>
                        <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin Gudang</option>
                        <option value="staff_logistic" {{ request('role') === 'staff_logistic' ? 'selected' : '' }}>Staff Gudang</option>
                    </select>
                </div>
                <div>
                    <label for="log_module" class="lx-label">Bagian</label>
                    <select id="log_module" name="module" class="lx-input">
                        <option value="all">Semua Bagian</option>
                        @foreach($modules as $m)
                            <option value="{{ $m }}" {{ request('module') === $m ? 'selected' : '' }}>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Terapkan</button>
                    <a href="{{ route('admin.activity-logs.index') }}" class="lx-btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="lx-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Waktu</th>
                            <th class="lx-table-th">Pengguna</th>
                            <th class="lx-table-th">Peran</th>
                            <th class="lx-table-th">Bagian &amp; Aksi</th>
                            <th class="lx-table-th">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr class="hover:bg-[#FFF7ED]/50">
                                <td class="lx-table-td text-xs text-[#64748B] whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="lx-table-td text-xs font-semibold">{{ $log->user->full_name ?? 'Sistem' }}</td>
                                <td class="lx-table-td">
                                    <span class="lx-badge {{ $log->role === 'admin' ? 'bg-[#EA580C] text-white' : 'bg-orange-50 text-[#C2410C] border border-orange-200' }}">
                                        {{ $log->role === 'admin' ? 'ADMIN' : ($log->role === 'staff_logistic' ? 'STAFF GUDANG' : strtoupper($log->role ?? 'SISTEM')) }}
                                    </span>
                                </td>
                                <td class="lx-table-td text-xs">
                                    <span class="font-mono font-semibold text-[#1E293B]">{{ $log->module }}</span> / {{ $log->action }}
                                </td>
                                <td class="lx-table-td text-xs text-[#1E293B]">{{ $log->description }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-[#64748B]">Tidak ada log aktivitas untuk filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
                <div class="p-4 border-t border-orange-100">{{ $logs->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
