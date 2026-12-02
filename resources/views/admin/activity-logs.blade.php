<x-app-layout title="Activity Logs">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Log Aktivitas Sistem</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Jejak audit lengkap aktivitas Admin dan Staff Logistic</p>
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

            <form action="{{ route('admin.activity-logs.index') }}" method="GET" @submit="validateSubmit($event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                <div>
                    <label for="log_start" class="lx-label">Start Date</label>
                    <input id="log_start" type="date" name="start_date" x-model="startDate" :class="invalidStart ? '!border-[#DC2626] !bg-red-50/40' : ''" class="lx-input">
                </div>
                <div>
                    <label for="log_end" class="lx-label">End Date</label>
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
                    <label for="log_role" class="lx-label">Role</label>
                    <select id="log_role" name="role" class="lx-input">
                        <option value="">Semua Role</option>
                        <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="staff_logistic" {{ request('role') === 'staff_logistic' ? 'selected' : '' }}>Staff Logistic</option>
                    </select>
                </div>
                <div>
                    <label for="log_module" class="lx-label">Modul</label>
                    <select id="log_module" name="module" class="lx-input">
                        <option value="all">Semua Modul</option>
                        @foreach($modules as $m)
                            <option value="{{ $m }}" {{ request('module') === $m ? 'selected' : '' }}>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="lx-btn-primary">Filter</button>
                    <a href="{{ route('admin.activity-logs.index') }}" class="lx-btn-secondary">Reset Filter</a>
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
                            <th class="lx-table-th">Role</th>
                            <th class="lx-table-th">Modul &amp; Aksi</th>
                            <th class="lx-table-th">Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr class="hover:bg-[#F5F7FB]/70">
                                <td class="lx-table-td text-xs text-[#64748B] whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="lx-table-td text-xs font-semibold">{{ $log->user->full_name ?? 'Sistem' }}</td>
                                <td class="lx-table-td">
                                    <span class="lx-badge {{ $log->role === 'admin' ? 'bg-[#142B4A] text-[#38BDF8]' : 'bg-blue-50 text-[#2563EB]' }}">
                                        {{ strtoupper($log->role ?? 'system') }}
                                    </span>
                                </td>
                                <td class="lx-table-td text-xs">
                                    <span class="font-mono font-semibold text-[#172033]">{{ $log->module }}</span> / {{ $log->action }}
                                </td>
                                <td class="lx-table-td text-xs text-[#172033]">{{ $log->description }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-[#64748B]">Tidak ada log aktivitas untuk filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
                <div class="p-4 border-t border-[#E2E8F0]">{{ $logs->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>

