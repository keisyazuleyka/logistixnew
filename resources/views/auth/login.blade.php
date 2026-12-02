<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — LogisTix</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-[#F5F7FB] text-[#172033] min-h-screen">
    <div x-data="{ isLeaving: false, showPassword: false, email: @js(old('email', '')) }" class="min-h-screen flex flex-col lg:flex-row">

        {{-- Left Brand & Logistics Showcase Panel --}}
        <div class="hidden lg:flex lg:w-[44%] xl:w-[42%] bg-[#142B4A] text-white relative overflow-hidden flex-col justify-between p-10 xl:p-12">
            <img src="https://images.unsplash.com/photo-1578575437130-527eed3abbec?q=80&w=1200&auto=format&fit=crop"
                 alt="Pelabuhan Logistik"
                 class="absolute inset-0 w-full h-full object-cover opacity-20 mix-blend-luminosity">
            <div class="absolute inset-0 bg-gradient-to-br from-[#142B4A]/95 via-[#142B4A]/85 to-[#2563EB]/40"></div>

            <div class="relative z-10 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#2563EB] flex items-center justify-center shadow-lg ring-1 ring-white/20">
                    <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </div>
                <div>
                    <div class="text-2xl font-extrabold tracking-tight leading-none">
                        Logis<span class="text-[#38BDF8]">Tix</span>
                    </div>
                    <p class="text-[11px] text-slate-300 uppercase tracking-widest mt-0.5">Enterprise Logistics</p>
                </div>
            </div>

            <div class="relative z-10 max-w-md space-y-6">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-semibold text-[#38BDF8]">
                    <span class="w-2 h-2 rounded-full bg-[#38BDF8]"></span>
                    Warehouse &amp; Inventory Suite
                </span>
                <h1 class="text-3xl xl:text-4xl font-extrabold leading-tight tracking-tight">
                    Kendali penuh inventaris &amp; arus logistik gudang Anda.
                </h1>
                <p class="text-sm text-slate-300 leading-relaxed">
                    Kelola katalog barang multi-mata uang, catat mutasi stok masuk dan keluar secara real-time, serta ekspor laporan operasional dalam hitungan detik.
                </p>

                <div class="grid grid-cols-3 gap-3 pt-2">
                    <div class="rounded-xl bg-white/10 backdrop-blur-xs border border-white/10 p-3">
                        <p class="text-xs font-bold text-[#38BDF8]">Real-Time</p>
                        <p class="text-[11px] text-slate-300 mt-0.5">Monitoring Stok</p>
                    </div>
                    <div class="rounded-xl bg-white/10 backdrop-blur-xs border border-white/10 p-3">
                        <p class="text-xs font-bold text-[#38BDF8]">Multi-Kurs</p>
                        <p class="text-[11px] text-slate-300 mt-0.5">IDR, USD, EUR</p>
                    </div>
                    <div class="rounded-xl bg-white/10 backdrop-blur-xs border border-white/10 p-3">
                        <p class="text-xs font-bold text-[#38BDF8]">Terintegrasi</p>
                        <p class="text-[11px] text-slate-300 mt-0.5">Ekspor CSV</p>
                    </div>
                </div>
            </div>

            <div class="relative z-10 text-xs text-slate-400">
                &copy; {{ date('Y') }} LogisTix Platform. Sistem Manajemen Gudang Terpadu.
            </div>
        </div>

        {{-- Right Auth Card Panel --}}
        <div class="flex-1 flex items-center justify-center p-6 sm:p-10 bg-white lg:bg-[#F5F7FB]">
            <div :class="isLeaving ? 'opacity-0 translate-y-2' : 'opacity-100 translate-y-0'"
                 class="w-full max-w-[460px] bg-white lg:rounded-2xl lg:border lg:border-[#E2E8F0] lg:shadow-card p-2 sm:p-8 transition-all duration-200">

                {{-- Mobile Brand Header --}}
                <div class="flex lg:hidden items-center gap-2.5 mb-8">
                    <div class="w-9 h-9 rounded-xl bg-[#142B4A] flex items-center justify-center">
                        <svg class="w-5 h-5 text-[#38BDF8]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <span class="text-xl font-extrabold text-[#142B4A]">Logis<span class="text-[#2563EB]">Tix</span></span>
                </div>

                {{-- Tabs --}}
                <div class="grid grid-cols-2 p-1 rounded-xl bg-[#F5F7FB] border border-[#E2E8F0] mb-7">
                    <a href="{{ route('login') }}"
                       class="text-center py-2.5 rounded-lg text-sm font-bold bg-white text-[#142B4A] shadow-xs">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                       @click.prevent="isLeaving = true; setTimeout(() => window.location.href = '{{ route('register') }}', 200)"
                       class="text-center py-2.5 rounded-lg text-sm font-semibold text-[#64748B] hover:text-[#172033] transition">
                        Daftar
                    </a>
                </div>

                <div class="mb-6">
                    <h2 class="text-2xl font-extrabold text-[#172033] tracking-tight">Selamat Datang</h2>
                    <p class="text-sm text-[#64748B] mt-1">Masuk ke ruang kerja operasional LogisTix Anda</p>
                </div>

                {{-- Status Alerts --}}
                @if (session('status') || request('status') === 'approved')
                    <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 text-[#16A34A] rounded-xl text-xs font-semibold">
                        {{ session('status') ?: 'Akun Anda telah disetujui! Silakan masuk dengan email dan password Anda.' }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 p-3.5 bg-red-50 border border-red-200 text-[#DC2626] rounded-xl text-xs font-semibold">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="email" class="lx-label">Alamat Email</label>
                        <input id="email" x-model="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                               class="lx-input" placeholder="admin@logistix.id atau staf@logistix.id">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="lx-label !mb-0">Password</label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">
                                    Lupa password?
                                </a>
                            @endif
                        </div>
                        <div class="relative">
                            <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required
                                   class="lx-input !pr-11 font-mono" placeholder="••••••••">
                            <button type="button" @click="showPassword = !showPassword"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-[#64748B] hover:text-[#172033] p-1"
                                    aria-label="Tampilkan Password">
                                <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <svg x-show="showPassword" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="lx-btn-primary w-full !py-3 mt-2">
                        Masuk ke Dashboard
                    </button>
                </form>

                <div class="relative my-6">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-[#E2E8F0]"></div>
                    </div>
                    <div class="relative flex justify-center text-xs">
                        <span class="bg-white px-3 text-[#64748B]">Butuh bantuan akses?</span>
                    </div>
                </div>

                <a href="https://wa.me/628988869125?text=Halo%20Admin%20LogisTix,%20saya%20butuh%20bantuan%20akses."
                   target="_blank"
                   rel="noopener noreferrer"
                   class="lx-btn-secondary w-full !py-2.5">
                    <svg class="w-4 h-4 text-[#16A34A]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                    Hubungi CS (WhatsApp)
                </a>
            </div>
        </div>
    </div>
</body>
</html>
