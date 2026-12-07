@props(['title' => null])

@php
    $user = Auth::user();
    $displayName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? 'Pengguna');
    $initials = strtoupper(substr($user->first_name ?? $displayName, 0, 1));
    $isAdmin = $user->isAdmin();
    $roleLabel = $isAdmin ? 'ADMIN GUDANG' : 'STAFF GUDANG';
    $pendingUsersCount = $isAdmin ? \App\Models\User::where('is_approved', false)->count() : 0;
    $pendingAdjustmentsCount = $isAdmin ? \App\Models\StockAdjustment::where('status', 'pending')->count() : 0;
    $unreadNotifCount = \App\Models\AppNotification::where('recipient_id', $user->id)->where('is_read', false)->count();
    $homeRoute = $isAdmin ? route('dashboard') : route('staff.dashboard');
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title . ' — LogisTix' : 'LogisTix — Sistem Manajemen Gudang' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logistix-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="font-sans antialiased bg-[#FFFBF7] text-[#1E293B] min-h-screen">
    <div x-data="{ sidebarOpen: false }" class="min-h-screen flex">

        {{-- Latar belakang menu mobile --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-xs lg:hidden"
        ></div>

        {{-- Sidebar Putih & Oren yang Bersih --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-white text-[#1E293B] flex flex-col justify-between transition-transform duration-200 ease-out lg:translate-x-0 lg:static lg:inset-auto lg:shrink-0 border-r border-orange-100 shadow-sm"
        >
            <div class="flex flex-col min-h-0 flex-1">
                {{-- Logo Merek --}}
                <div class="h-16 px-5 flex items-center justify-between border-b border-orange-100 shrink-0 bg-white">
                    <a href="{{ $homeRoute }}" class="flex flex-col justify-center group">
                        <img src="{{ asset('images/logistix-logo.png') }}" alt="LOGISTIX" class="h-8 w-auto object-contain">
                        <p class="text-[10px] font-semibold text-[#64748B] tracking-wider uppercase mt-0.5 pl-0.5">
                            {{ $isAdmin ? 'Admin Gudang' : 'Staff Gudang' }}
                        </p>
                    </a>

                    <button @click="sidebarOpen = false" type="button" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-[#EA580C] hover:bg-orange-50" aria-label="Tutup Menu">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Navigasi Per Role --}}
                <nav class="p-4 space-y-5 overflow-y-auto flex-1">
                    @php
                        $activeNav = 'bg-[#EA580C] text-white shadow-sm';
                        $idleNav = 'text-[#475569] hover:text-[#C2410C] hover:bg-orange-50';
                    @endphp

                    @if($isAdmin)
                        <div>
                            <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-orange-600/80">Utama</p>
                            <div class="space-y-1">
                                <a href="{{ route('dashboard') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('dashboard') ? $activeNav : $idleNav }}">
                                    Beranda
                                </a>
                                <a href="{{ route('notifications.index') }}"
                                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('notifications.*') ? $activeNav : $idleNav }}">
                                    <span>Pusat Notifikasi</span>
                                    @if($unreadNotifCount > 0)
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ request()->routeIs('notifications.*') ? 'bg-white text-[#EA580C]' : 'bg-[#EA580C] text-white' }}">{{ $unreadNotifCount }}</span>
                                    @endif
                                </a>
                            </div>
                        </div>

                        <div>
                            <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-orange-600/80">Data Gudang</p>
                            <div class="space-y-1">
                                <a href="{{ route('barang.index') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('barang.*') ? $activeNav : $idleNav }}">
                                    Data Barang &amp; Stok
                                </a>
                                <a href="{{ route('admin.categories.index') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.categories.*') ? $activeNav : $idleNav }}">
                                    Kategori Barang
                                </a>
                                <a href="{{ route('suppliers.index') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('suppliers.*') ? $activeNav : $idleNav }}">
                                    Data Supplier
                                </a>
                                <a href="{{ route('admin.supplier-classes.index') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.supplier-classes.*') ? $activeNav : $idleNav }}">
                                    Kelas Supplier
                                </a>
                            </div>
                        </div>

                        <div>
                            <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-orange-600/80">Transaksi &amp; Laporan</p>
                            <div class="space-y-1">
                                <a href="{{ route('stok.index') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('stok.*') ? $activeNav : $idleNav }}">
                                    Barang Masuk &amp; Keluar
                                </a>
                                <a href="{{ route('admin.transactions.history') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.transactions.*') ? $activeNav : $idleNav }}">
                                    Riwayat Transaksi Otomatis
                                </a>
                                <a href="{{ route('admin.deliveries.index') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.deliveries.*') ? $activeNav : $idleNav }}">
                                    Catatan Pengiriman
                                </a>
                                <a href="{{ route('admin.adjustments.index') }}"
                                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.adjustments.*') ? $activeNav : $idleNav }}">
                                    <span>Penyesuaian Stok</span>
                                    @if($pendingAdjustmentsCount > 0)
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ request()->routeIs('admin.adjustments.*') ? 'bg-white text-[#EA580C]' : 'bg-orange-100 text-[#C2410C]' }}">{{ $pendingAdjustmentsCount }}</span>
                                    @endif
                                </a>
                                <a href="{{ route('laporan.index') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('laporan.*') ? $activeNav : $idleNav }}">
                                    Laporan Mutasi &amp; Cetak
                                </a>
                            </div>
                        </div>

                        <div>
                            <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-orange-600/80">Pengaturan</p>
                            <div class="space-y-1">
                                <a href="{{ route('admin.users.index') }}"
                                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.users.*') ? $activeNav : $idleNav }}">
                                    <span>Kelola Pengguna</span>
                                    @if($pendingUsersCount > 0)
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ request()->routeIs('admin.users.*') ? 'bg-white text-[#EA580C]' : 'bg-orange-100 text-[#C2410C]' }}">{{ $pendingUsersCount }}</span>
                                    @endif
                                </a>
                                <a href="{{ route('admin.activity-logs.index') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.activity-logs.*') ? $activeNav : $idleNav }}">
                                    Log Aktivitas
                                </a>
                                <a href="{{ route('admin.settings.index') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.settings.*') ? $activeNav : $idleNav }}">
                                    Pengaturan Gudang
                                </a>
                                <a href="{{ route('profile.edit') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('profile.*') ? $activeNav : $idleNav }}">
                                    Profil Saya
                                </a>
                            </div>
                        </div>
                    @else
                        <div>
                            <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-orange-600/80">Tugas Utama</p>
                            <div class="space-y-1">
                                <a href="{{ route('staff.dashboard') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.dashboard') ? $activeNav : $idleNav }}">
                                    Beranda Staff
                                </a>
                                <a href="{{ route('staff.incoming') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.incoming*') ? $activeNav : $idleNav }}">
                                    Input Stok Masuk
                                </a>
                                <a href="{{ route('staff.outgoing') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.outgoing*') ? $activeNav : $idleNav }}">
                                    Input Stok Keluar
                                </a>
                                <a href="{{ route('staff.items') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.items*') ? $activeNav : $idleNav }}">
                                    Daftar Barang (Cek Stok)
                                </a>
                                <a href="{{ route('staff.daily-report') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.daily-report*') ? $activeNav : $idleNav }}">
                                    Laporan Mutasi Harian
                                </a>
                                <a href="{{ route('staff.history') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.history*') || request()->routeIs('staff.transactions.*') ? $activeNav : $idleNav }}">
                                    Riwayat Transaksi Otomatis
                                </a>
                            </div>
                        </div>

                        <div>
                            <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-orange-600/80">Operasional Gudang</p>
                            <div class="space-y-1">
                                <a href="{{ route('staff.picking') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.picking*') ? $activeNav : $idleNav }}">
                                    Siapkan &amp; Kemas
                                </a>
                                <a href="{{ route('staff.deliveries') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.deliveries*') ? $activeNav : $idleNav }}">
                                    Daftar Pengiriman
                                </a>
                                <a href="{{ route('staff.stock-checks') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.stock-checks*') ? $activeNav : $idleNav }}">
                                    Cek Stok Fisik
                                </a>
                            </div>
                        </div>

                        <div>
                            <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-orange-600/80">Info &amp; Akun</p>
                            <div class="space-y-1">
                                <a href="{{ route('notifications.index') }}"
                                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('notifications.*') ? $activeNav : $idleNav }}">
                                    <span>Pusat Notifikasi</span>
                                    @if($unreadNotifCount > 0)
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ request()->routeIs('notifications.*') ? 'bg-white text-[#EA580C]' : 'bg-[#EA580C] text-white' }}">{{ $unreadNotifCount }}</span>
                                    @endif
                                </a>
                                <a href="{{ route('profile.edit') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('profile.*') ? $activeNav : $idleNav }}">
                                    Profil Saya
                                </a>
                            </div>
                        </div>
                    @endif
                </nav>
            </div>

            {{-- Kartu Akun di Bawah Sidebar --}}
            <div class="p-4 border-t border-orange-100 bg-[#FFF7ED] shrink-0">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-9 h-9 rounded-full bg-[#EA580C] text-white flex items-center justify-center font-bold text-sm shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-[#1E293B] truncate">{{ $displayName }}</p>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-white text-[#EA580C] border border-orange-200">
                            {{ $roleLabel }}
                        </span>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-[#DC2626] bg-white hover:bg-red-50 border border-red-200 transition-all">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        {{-- Kolom Konten Utama --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur border-b border-orange-100 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="sidebarOpen = true" type="button" class="lg:hidden p-2 -ml-2 rounded-xl text-[#64748B] hover:text-[#EA580C] hover:bg-orange-50 transition" aria-label="Buka Menu">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    @if (isset($header))
                        <div class="min-w-0">{{ $header }}</div>
                    @else
                        <div><h1 class="text-base sm:text-lg font-bold text-[#1E293B] truncate">{{ $title ?? 'LogisTix Gudang' }}</h1></div>
                    @endif
                </div>

                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    @if (isset($headerActions))
                        <div class="hidden sm:flex items-center gap-2">{{ $headerActions }}</div>
                    @endif

                    <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#FFF7ED] border border-orange-200 text-xs font-semibold text-[#C2410C]">
                        <span class="w-2 h-2 rounded-full bg-[#F97316]"></span>
                        <span>{{ now()->translatedFormat('d M Y') }}</span>
                    </div>

                    {{-- Lonceng Notifikasi --}}
                    <x-notification-bell />

                    {{-- Dropdown Profil --}}
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" @click.outside="open = false" type="button" class="flex items-center gap-2.5 p-1.5 pr-2.5 rounded-xl border border-orange-200 hover:border-orange-300 bg-white transition">
                            <div class="w-7 h-7 rounded-lg bg-[#EA580C] text-white flex items-center justify-center text-xs font-bold">{{ $initials }}</div>
                            <span class="hidden sm:block text-xs font-semibold text-[#1E293B] max-w-[120px] truncate">{{ $displayName }}</span>
                            <svg class="w-4 h-4 text-[#64748B]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="open" x-cloak
                             class="absolute right-0 mt-2 w-56 rounded-2xl bg-white border border-orange-100 shadow-lg py-2 z-50">
                            <div class="px-4 py-2 border-b border-orange-100">
                                <p class="text-xs font-bold text-[#1E293B] truncate">{{ $displayName }}</p>
                                <p class="text-[11px] text-[#64748B] truncate">{{ $user->email }}</p>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-xs font-medium text-[#1E293B] hover:bg-orange-50 hover:text-[#EA580C]">Profil Saya</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-xs font-medium text-[#DC2626] hover:bg-red-50">Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1440px] w-full mx-auto">
                @if (session('error'))
                    <div class="mb-6 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-[#DC2626]">
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
