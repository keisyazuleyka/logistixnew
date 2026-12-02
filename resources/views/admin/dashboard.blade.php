<x-app-layout title="Super Admin Dashboard">
    <x-slot name="header">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-base sm:text-lg font-bold text-[#172033]">Executive Control Center</h1>
                <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#142B4A] text-[#38BDF8]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#38BDF8]"></span>
                    Super Head Admin
                </span>
            </div>
            <p class="text-xs text-[#64748B] hidden sm:block">Pemantauan menyeluruh pengguna, inventaris, dan performa logistik</p>
        </div>
    </x-slot>

    <x-slot name="headerActions">
        <a href="{{ route('dashboard') }}" class="lx-btn-secondary !py-2 !px-3 !text-xs">
            <svg class="w-4 h-4 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            Mode Operasional
        </a>
    </x-slot>

    <div x-data="{
        userSearch: '',
        statusFilter: 'all',
        deleteModalOpen: false,
        deleteAction: '',
        deleteUserName: '',
        autoRefresh: true,
        openDeleteModal(action, name) {
            this.deleteAction = action;
            this.deleteUserName = name;
            this.deleteModalOpen = true;
        },
        matchesUser(name, email, approved) {
            const q = this.userSearch.trim().toLowerCase();
            const matchText = q === '' || name.toLowerCase().includes(q) || email.toLowerCase().includes(q);
            const matchStatus = this.statusFilter === 'all' ||
                (this.statusFilter === 'active' && approved) ||
                (this.statusFilter === 'blocked' && !approved);
            return matchText && matchStatus;
        }
    }"
    x-init="setInterval(() => {
        if (autoRefresh && !deleteModalOpen && document.activeElement.tagName !== 'INPUT') {
            window.location.reload();
        }
    }, 15000)"
    class="space-y-6">

        {{-- Hero Welcome Banner --}}
        <div class="lx-card p-6 bg-gradient-to-r from-[#142B4A] via-[#18355B] to-[#1D3B63] text-white border-0 relative overflow-hidden">
            <div class="absolute right-0 top-0 h-full w-1/3 opacity-10 pointer-events-none">
                <svg class="h-full w-full" viewBox="0 0 200 200" fill="none">
                    <circle cx="150" cy="50" r="90" stroke="#38BDF8" stroke-width="20"/>
                    <circle cx="180" cy="150" r="60" stroke="#2563EB" stroke-width="16"/>
                </svg>
            </div>
            <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-white/10 text-[#38BDF8] mb-3">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#38BDF8] animate-pulse"></span>
                        Executive Workspace
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Selamat datang kembali, {{ Auth::user()->first_name ?? 'Admin' }}
                    </h2>
                    <p class="text-sm text-slate-300 mt-1 max-w-2xl">
                        Pantau arus barang gudang, setujui permintaan akses staf baru, dan kelola otorisasi tim dalam satu pusat kendali.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-white/10 text-xs font-medium text-slate-200 cursor-pointer select-none">
                        <input type="checkbox" x-model="autoRefresh" class="rounded border-white/30 bg-white/10 text-[#38BDF8] focus:ring-[#38BDF8]">
                        <span>Auto-Sync (15d)</span>
                    </label>
                    <button type="button" onclick="window.location.reload()" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-semibold text-white transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        Segarkan
                    </button>
                </div>
            </div>
        </div>

        {{-- Success Flash Alert --}}
        @if (session('success'))
            <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">
                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Pending User Approvals Alert --}}
        @if(isset($pending_users) && $pending_users->count() > 0)
            <div class="lx-card border-amber-300 bg-amber-50/70 p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-[#F59E0B]/15 text-[#F59E0B] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-[#172033]">
                                {{ $pending_users->count() }} Permintaan Pendaftaran Menunggu Persetujuan
                            </h3>
                            <p class="text-xs text-[#64748B] mt-0.5">
                                Tinjau identitas pendaftar sebelum mengaktifkan akses masuk ke sistem gudang.
                            </p>
                        </div>
                    </div>
                    <span class="lx-badge bg-amber-100 text-amber-800 border border-amber-200 self-start sm:self-center">
                        Butuh Tinjauan
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($pending_users as $pending)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-4 rounded-xl border border-amber-200/80 shadow-xs">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="w-11 h-11 rounded-xl bg-[#142B4A] text-white flex items-center justify-center font-bold text-base shrink-0">
                                    {{ strtoupper(substr($pending->first_name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-sm text-[#172033] truncate">{{ $pending->first_name }} {{ $pending->last_name }}</p>
                                    <p class="text-xs text-[#64748B] truncate">{{ $pending->email }}</p>
                                    <p class="text-[11px] text-[#64748B] mt-0.5">{{ $pending->phone ?? 'Tanpa nomor telepon' }}</p>
                                </div>
                            </div>
                            <a href="{{ route('admin.approve', $pending->id) }}"
                               class="lx-btn-primary !bg-[#16A34A] hover:!bg-green-700 !text-xs !px-4 !py-2 shrink-0 w-full sm:w-auto">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                ACC Sekarang
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- 5 KPI Stat Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            @php
                $kpis = [
                    [
                        'title' => 'Total User',
                        'value' => $total_users ?? 0,
                        'sub' => 'Akun terdaftar',
                        'accent' => 'bg-[#2563EB]/10 text-[#2563EB]',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />',
                    ],
                    [
                        'title' => 'Jenis Barang',
                        'value' => $total_items ?? 0,
                        'sub' => 'SKU terdaftar',
                        'accent' => 'bg-[#38BDF8]/15 text-[#0284C7]',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />',
                    ],
                    [
                        'title' => 'Total Stok',
                        'value' => number_format($total_stock ?? 0, 0, ',', '.'),
                        'sub' => 'Unit di gudang',
                        'accent' => 'bg-[#142B4A]/10 text-[#142B4A]',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />',
                    ],
                    [
                        'title' => 'Transaksi',
                        'value' => number_format($total_transaksi ?? 0, 0, ',', '.'),
                        'sub' => 'Total mutasi stok',
                        'accent' => 'bg-amber-500/10 text-[#F59E0B]',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />',
                    ],
                    [
                        'title' => 'Admin Aktif',
                        'value' => $admin_aktif ?? 0,
                        'sub' => 'Terverifikasi',
                        'accent' => 'bg-emerald-500/10 text-[#16A34A]',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />',
                    ],
                ];
            @endphp

            @foreach($kpis as $kpi)
                <div class="lx-card lx-card-hover p-5">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#64748B]">{{ $kpi['title'] }}</span>
                        <div class="w-9 h-9 rounded-xl {{ $kpi['accent'] }} flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                {!! $kpi['icon'] !!}
                            </svg>
                        </div>
                    </div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-[#172033] tracking-tight">{{ $kpi['value'] }}</div>
                    <p class="text-xs text-[#64748B] mt-1">{{ $kpi['sub'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Analytics & Export Center --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Monthly Logistics Chart --}}
            <div class="lx-card p-6 lg:col-span-2">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
                    <div>
                        <h3 class="text-base font-bold text-[#172033]">Aktivitas Transaksi Bulanan</h3>
                        <p class="text-xs text-[#64748B] mt-0.5">Akumulasi volume pergerakan stok sepanjang tahun {{ date('Y') }}</p>
                    </div>
                    <span class="lx-badge bg-blue-50 text-[#2563EB] border border-blue-100 self-start sm:self-center">
                        Volume Unit
                    </span>
                </div>
                <div class="relative h-72 w-full">
                    <canvas id="mainChart"></canvas>
                </div>
            </div>

            {{-- Report Download Center --}}
            <div class="lx-card p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <h3 class="text-base font-bold text-[#172033]">Pusat Ekspor Laporan</h3>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">CSV</span>
                    </div>
                    <p class="text-xs text-[#64748B] mb-5">Unduh arsip administrasi logistik siap olah</p>

                    <div class="space-y-3">
                        <a href="{{ route('laporan.export', 'stok') }}"
                           class="flex items-center justify-between p-3.5 rounded-xl border border-[#E2E8F0] bg-[#F5F7FB]/60 hover:bg-blue-50/60 hover:border-[#2563EB]/40 transition group">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-[#142B4A]/10 text-[#142B4A] flex items-center justify-center group-hover:bg-[#2563EB] group-hover:text-white transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-[#172033]">Laporan Stok Gudang</p>
                                    <p class="text-[11px] text-[#64748B]">Seluruh riwayat mutasi</p>
                                </div>
                            </div>
                            <svg class="w-4 h-4 text-[#64748B] group-hover:text-[#2563EB] transition" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                        </a>

                        <a href="{{ route('laporan.export', 'masuk') }}"
                           class="flex items-center justify-between p-3.5 rounded-xl border border-[#E2E8F0] bg-[#F5F7FB]/60 hover:bg-emerald-50/70 hover:border-emerald-300 transition group">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-emerald-500/10 text-[#16A34A] flex items-center justify-center group-hover:bg-[#16A34A] group-hover:text-white transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-[#172033]">Riwayat Barang Masuk</p>
                                    <p class="text-[11px] text-[#64748B]">Inbound &amp; restock log</p>
                                </div>
                            </div>
                            <svg class="w-4 h-4 text-[#64748B] group-hover:text-[#16A34A] transition" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                        </a>

                        <a href="{{ route('laporan.export', 'keluar') }}"
                           class="flex items-center justify-between p-3.5 rounded-xl border border-[#E2E8F0] bg-[#F5F7FB]/60 hover:bg-red-50/70 hover:border-red-300 transition group">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-red-500/10 text-[#DC2626] flex items-center justify-center group-hover:bg-[#DC2626] group-hover:text-white transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-[#172033]">Riwayat Barang Keluar</p>
                                    <p class="text-[11px] text-[#64748B]">Outbound &amp; distribusi</p>
                                </div>
                            </div>
                            <svg class="w-4 h-4 text-[#64748B] group-hover:text-[#DC2626] transition" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-[#E2E8F0] flex items-center justify-between text-xs">
                    <span class="text-[#64748B]">Lihat analitik lengkap</span>
                    <a href="{{ route('laporan.index') }}" class="font-semibold text-[#2563EB] hover:underline">Buka Halaman Laporan →</a>
                </div>
            </div>
        </div>

        {{-- User Management Table --}}
        <div class="lx-card overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-[#E2E8F0] flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-[#172033]">Manajemen Pengguna</h3>
                    <p class="text-xs text-[#64748B] mt-0.5">Kelola status akses aktif, pemblokiran, dan penghapusan akun staf</p>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <div class="relative">
                        <svg class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text" x-model="userSearch" placeholder="Cari nama atau email..." class="lx-input !pl-10 sm:w-64">
                    </div>

                    <select x-model="statusFilter" class="lx-input sm:w-40">
                        <option value="all">Semua Status</option>
                        <option value="active">Aktif</option>
                        <option value="blocked">Diblokir</option>
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="lx-table-th">Informasi Akun</th>
                            <th class="lx-table-th">Kontak</th>
                            <th class="lx-table-th">Jabatan</th>
                            <th class="lx-table-th text-center">Status Akses</th>
                            <th class="lx-table-th text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]/70">
                        @if(isset($users) && count($users) > 0)
                            @foreach($users as $user)
                                @php
                                    $fullName = trim($user->first_name . ' ' . $user->last_name);
                                @endphp
                                <tr x-show="matchesUser(@js($fullName), @js($user->email), {{ $user->is_approved ? 'true' : 'false' }})"
                                    class="hover:bg-[#F5F7FB]/70 transition-colors">
                                    <td class="lx-table-td">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-xl bg-[#142B4A]/10 text-[#142B4A] flex items-center justify-center font-bold text-xs shrink-0">
                                                {{ strtoupper(substr($user->first_name, 0, 1)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-semibold text-[#172033]">{{ $fullName }}</div>
                                                <div class="text-xs text-[#64748B]">{{ $user->email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="lx-table-td text-xs text-[#64748B] whitespace-nowrap">
                                        {{ $user->phone ?: '-' }}
                                    </td>
                                    <td class="lx-table-td whitespace-nowrap">
                                        <span class="lx-badge bg-slate-100 text-[#142B4A] border border-slate-200 uppercase">
                                            {{ strtoupper($user->jabatan ?? $user->role ?? 'N/A') }}
                                        </span>
                                    </td>
                                    <td class="lx-table-td text-center whitespace-nowrap">
                                        @if($user->is_approved)
                                            <span class="lx-badge bg-emerald-50 text-[#16A34A] border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A]"></span>
                                                AKTIF
                                            </span>
                                        @else
                                            <span class="lx-badge bg-red-50 text-[#DC2626] border border-red-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#DC2626]"></span>
                                                DIBLOKIR
                                            </span>
                                        @endif
                                    </td>
                                    <td class="lx-table-td text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <form action="{{ route('admin.user.toggle', $user->id) }}" method="POST">
                                                @csrf
                                                <button type="submit"
                                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition {{ $user->is_approved ? 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-[#16A34A] hover:bg-emerald-100' }}">
                                                    {{ $user->is_approved ? 'Blokir' : 'Buka Akses' }}
                                                </button>
                                            </form>

                                            <button type="button"
                                                    @click="openDeleteModal(@js(route('admin.user.delete', $user->id)), @js($fullName))"
                                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-red-200 bg-white text-[#DC2626] hover:bg-red-50 transition">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-sm text-[#64748B]">
                                    Belum ada akun pengguna yang terdaftar.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Delete Confirmation Modal --}}
        <div x-show="deleteModalOpen" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#142B4A]/60 backdrop-blur-xs"
             x-transition.opacity>
            <div @click.outside="deleteModalOpen = false"
                 class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xl max-w-md w-full p-6">
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl bg-red-50 text-[#DC2626] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-base font-bold text-[#172033]">Hapus Akun Pengguna?</h4>
                        <p class="text-sm text-[#64748B] mt-1">
                            Anda yakin ingin menghapus akun <span class="font-semibold text-[#172033]" x-text="deleteUserName"></span>? Tindakan ini bersifat permanen.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2.5">
                    <button type="button" @click="deleteModalOpen = false" class="lx-btn-secondary !py-2">
                        Batal
                    </button>
                    <form :action="deleteAction" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="lx-btn-danger !py-2">
                            Ya, Hapus Permanen
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const canvas = document.getElementById('mainChart');
            if (!canvas || typeof window.Chart === 'undefined') return;

            const ctx = canvas.getContext('2d');
            const gradient = ctx.createLinearGradient(0, 0, 0, 280);
            gradient.addColorStop(0, 'rgba(37, 99, 235, 0.25)');
            gradient.addColorStop(1, 'rgba(56, 189, 248, 0.0)');

            new window.Chart(ctx, {
                type: 'line',
                data: {
                    labels: {!! json_encode($bulanLabels ?? ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des']) !!},
                    datasets: [{
                        label: 'Total Unit Transaksi',
                        data: {!! json_encode($dataTransaksiBulan ?? [0,0,0,0,0,0,0,0,0,0,0,0]) !!},
                        borderColor: '#2563EB',
                        backgroundColor: gradient,
                        borderWidth: 2.5,
                        pointBackgroundColor: '#142B4A',
                        pointBorderColor: '#FFFFFF',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        tension: 0.35,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#142B4A',
                            titleColor: '#FFFFFF',
                            bodyColor: '#E2E8F0',
                            padding: 10,
                            cornerRadius: 10,
                            displayColors: false
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: '#64748B', font: { size: 11 } }
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: '#E2E8F0' },
                            ticks: { color: '#64748B', font: { size: 11 } }
                        }
                    }
                }
            });
        });
    </script>
    @endpush
</x-app-layout>
