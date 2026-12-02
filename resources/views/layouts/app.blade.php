@props(['title' => null])

@php
    $user = Auth::user();
    $displayName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? 'User');
    $initials = strtoupper(substr($user->first_name ?? $displayName, 0, 1));
    $isAdmin = $user->isAdmin();
    $roleLabel = $isAdmin ? 'ADMIN' : 'STAFF LOGISTIC';
    $pendingUsersCount = $isAdmin ? \App\Models\User::where('is_approved', false)->count() : 0;
    $pendingAdjustmentsCount = $isAdmin ? \App\Models\StockAdjustment::where('status', 'pending')->count() : 0;
    $unreadNotifCount = \App\Models\AppNotification::where('recipient_id', $user->id)->where('is_read', false)->count();
    $homeRoute = $isAdmin ? route('dashboard') : route('staff.dashboard');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title . ' — LogisTix' : 'LogisTix — Warehouse Management System' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="font-sans antialiased bg-[#F5F7FB] text-[#172033] min-h-screen">
    <div x-data="{ sidebarOpen: false }" class="min-h-screen flex">

        {{-- Mobile Sidebar Backdrop --}}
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
            class="fixed inset-0 z-40 bg-[#142B4A]/60 backdrop-blur-xs lg:hidden"
        ></div>

        {{-- Sidebar Navigation --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-[#142B4A] text-white flex flex-col justify-between transition-transform duration-200 ease-out lg:translate-x-0 lg:static lg:inset-auto lg:shrink-0 border-r border-white/10"
        >
            <div class="flex flex-col min-h-0 flex-1">
                {{-- Brand Header --}}
                <div class="h-16 px-5 flex items-center justify-between border-b border-white/10 shrink-0">
                    <a href="{{ $homeRoute }}" class="flex items-center gap-3 group">
                        <div class="w-9 h-9 rounded-xl bg-[#2563EB] flex items-center justify-center shadow-md shadow-blue-950/40 ring-1 ring-white/15 group-hover:bg-[#38BDF8] transition-colors">
                            <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                        </div>
                        <div>
                            <div class="text-lg font-extrabold tracking-tight leading-none">
                                <span class="text-white">Logis</span><span class="text-[#38BDF8]">Tix</span>
                            </div>
                            <p class="text-[10px] font-medium text-slate-300/75 tracking-wider uppercase mt-0.5">
                                {{ $isAdmin ? 'Admin WMS' : 'Staff Logistic' }}
                            </p>
                        </div>
                    </a>

                    <button @click="sidebarOpen = false" type="button" class="lg:hidden p-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-white/10" aria-label="Tutup Menu">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Role-Based Navigation Links --}}
                <nav class="p-4 space-y-5 overflow-y-auto flex-1">
                    @if($isAdmin)
                        <div>
                            <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400/80">Utama</p>
                            <div class="space-y-1">
                                <a href="{{ route('dashboard') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('dashboard') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Dashboard Analitik
                                </a>
                                <a href="{{ route('notifications.index') }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('notifications.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    <span>Notification Center</span>
                                    @if($unreadNotifCount > 0)
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-[#DC2626] text-white">{{ $unreadNotifCount }}</span>
                                    @endif
                                </a>
                            </div>
                        </div>

                        <div>
                            <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400/80">Inventaris &amp; Master</p>
                            <div class="space-y-1">
                                <a href="{{ route('barang.index') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('barang.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Produk &amp; Inventaris
                                </a>
                                <a href="{{ route('admin.categories.index') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.categories.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Kategori Produk
                                </a>
                                <a href="{{ route('suppliers.index') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('suppliers.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Supplier
                                </a>
                                <a href="{{ route('admin.supplier-classes.index') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.supplier-classes.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Class Supplier
                                </a>
                            </div>
                        </div>

                        <div>
                            <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400/80">Transaksi &amp; Laporan</p>
                            <div class="space-y-1">
                                <a href="{{ route('stok.index') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('stok.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Inbound &amp; Outbound
                                </a>
                                <a href="{{ route('admin.transactions.history') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.transactions.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Riwayat Transaksi
                                </a>
                                <a href="{{ route('admin.deliveries.index') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.deliveries.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Delivery Records
                                </a>
                                <a href="{{ route('admin.adjustments.index') }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.adjustments.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    <span>Stock Adjustments</span>
                                    @if($pendingAdjustmentsCount > 0)
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-[#F59E0B] text-[#142B4A]">{{ $pendingAdjustmentsCount }}</span>
                                    @endif
                                </a>
                                <a href="{{ route('laporan.index') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('laporan.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Laporan &amp; Ekspor
                                </a>
                            </div>
                        </div>

                        <div>
                            <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400/80">Administrasi</p>
                            <div class="space-y-1">
                                <a href="{{ route('admin.users.index') }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.users.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    <span>Manajemen User</span>
                                    @if($pendingUsersCount > 0)
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-[#F59E0B] text-[#142B4A]">{{ $pendingUsersCount }}</span>
                                    @endif
                                </a>
                                <a href="{{ route('admin.activity-logs.index') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.activity-logs.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Activity Logs
                                </a>
                                <a href="{{ route('admin.settings.index') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('admin.settings.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Pengaturan Sistem
                                </a>
                                <a href="{{ route('profile.edit') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('profile.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Profil &amp; Akun
                                </a>
                            </div>
                        </div>
                    @else
                        <div>
                            <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400/80">Operasional Gudang</p>
                            <div class="space-y-1">
                                <a href="{{ route('staff.dashboard') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.dashboard') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Dashboard Staff
                                </a>
                                <a href="{{ route('staff.incoming') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.incoming*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Barang Masuk (Inbound)
                                </a>
                                <a href="{{ route('staff.outgoing') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.outgoing*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Barang Keluar (Outbound)
                                </a>
                                <a href="{{ route('staff.picking') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.picking*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Picking &amp; Packing
                                </a>
                                <a href="{{ route('staff.deliveries') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.deliveries*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Manajemen Pengiriman
                                </a>
                                <a href="{{ route('staff.stock-checks') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.stock-checks*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Stock Adjustment
                                </a>
                                <a href="{{ route('staff.history') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('staff.history*') || request()->routeIs('staff.transactions.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Riwayat Transaksi Saya
                                </a>
                            </div>
                        </div>

                        <div>
                            <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400/80">Notifikasi &amp; Akun</p>
                            <div class="space-y-1">
                                <a href="{{ route('notifications.index') }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('notifications.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    <span>Notification Center</span>
                                    @if($unreadNotifCount > 0)
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-[#DC2626] text-white">{{ $unreadNotifCount }}</span>
                                    @endif
                                </a>
                                <a href="{{ route('profile.edit') }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('profile.*') ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                                    Profil &amp; Akun
                                </a>
                            </div>
                        </div>
                    @endif
                </nav>
            </div>

            {{-- Sidebar Footer User Card --}}
            <div class="p-4 border-t border-white/10 bg-[#0F213A]/60 shrink-0">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-9 h-9 rounded-full bg-[#38BDF8]/20 border border-[#38BDF8]/40 text-[#38BDF8] flex items-center justify-center font-bold text-sm shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-white truncate">{{ $displayName }}</p>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-white/10 text-[#38BDF8]">
                            {{ $roleLabel }}
                        </span>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-red-200 bg-red-500/15 hover:bg-[#DC2626] hover:text-white border border-red-400/20 transition-all">
                        Keluar Sistem
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content Column --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur border-b border-[#E2E8F0] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="sidebarOpen = true" type="button" class="lg:hidden p-2 -ml-2 rounded-xl text-[#64748B] hover:text-[#172033] hover:bg-slate-100 transition" aria-label="Buka Menu">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    @if (isset($header))
                        <div class="min-w-0">{{ $header }}</div>
                    @else
                        <div><h1 class="text-base sm:text-lg font-bold text-[#172033] truncate">{{ $title ?? 'LogisTix Platform' }}</h1></div>
                    @endif
                </div>

                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    @if (isset($headerActions))
                        <div class="hidden sm:flex items-center gap-2">{{ $headerActions }}</div>
                    @endif

                    <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#F5F7FB] border border-[#E2E8F0] text-xs font-medium text-[#64748B]">
                        <span class="w-2 h-2 rounded-full bg-[#16A34A]"></span>
                        <span>{{ now()->format('d M Y') }}</span>
                    </div>

                    {{-- Centralized Role-Scoped Notification Bell --}}
                    <x-notification-bell />

                    {{-- User Profile Dropdown --}}
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" @click.outside="open = false" type="button" class="flex items-center gap-2.5 p-1.5 pr-2.5 rounded-xl border border-[#E2E8F0] hover:border-slate-300 bg-white transition">
                            <div class="w-7 h-7 rounded-lg bg-[#142B4A] text-white flex items-center justify-center text-xs font-bold">{{ $initials }}</div>
                            <span class="hidden sm:block text-xs font-semibold text-[#172033] max-w-[120px] truncate">{{ $displayName }}</span>
                            <svg class="w-4 h-4 text-[#64748B]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="open" x-cloak
                             class="absolute right-0 mt-2 w-56 rounded-2xl bg-white border border-[#E2E8F0] shadow-lg py-2 z-50">
                            <div class="px-4 py-2 border-b border-[#E2E8F0]">
                                <p class="text-xs font-bold text-[#172033] truncate">{{ $displayName }}</p>
                                <p class="text-[11px] text-[#64748B] truncate">{{ $user->email }}</p>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-xs font-medium text-[#172033] hover:bg-[#F5F7FB]">Profil &amp; Pengaturan</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-xs font-medium text-[#DC2626] hover:bg-red-50">Keluar Sistem</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1600px] w-full mx-auto">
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
