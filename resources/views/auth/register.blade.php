<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar — LogisTix</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-[#F5F7FB] text-[#172033] min-h-screen">
    <div x-data="{
        isLeaving: false,
        showModal: {{ session('menunggu_acc') ? 'true' : 'false' }},
        isApproved: false,
        userEmail: @js(session('email_user', '')),
        firstName: @js(old('first_name', '')),
        lastName: @js(old('last_name', '')),
        email: @js(old('email', '')),
        phone: @js(old('phone', '')),
        password: '',
        showPassword: false,
        get isFormValid() {
            return this.firstName.trim() !== '' && this.lastName.trim() !== '' && this.email.trim() !== '' && this.phone.trim() !== '' && this.passwordStrengthScore >= 2;
        },
        get passwordStrengthScore() {
            if (this.password.length === 0) return 0;
            let score = 1;
            if (this.password.length >= 8 && /[0-9]/.test(this.password) && /[a-zA-Z]/.test(this.password)) score = 2;
            if (this.password.length >= 8 && /[0-9]/.test(this.password) && /[A-Z]/.test(this.password) && /[^A-Za-z0-9]/.test(this.password)) score = 3;
            return score;
        },
        init() {
            if (this.showModal && this.userEmail) {
                let radar = setInterval(() => {
                    fetch('/check-approval/' + encodeURIComponent(this.userEmail))
                        .then(res => res.json())
                        .then(data => {
                            if (data.is_approved == 1 || data.is_approved == true) {
                                clearInterval(radar);
                                this.isApproved = true;

                                setTimeout(() => {
                                    window.location.href = '{{ route('login') }}?status=approved';
                                }, 2500);
                            }
                        })
                        .catch(() => {});
                }, 3000);
            }
        }
    }" class="min-h-screen flex flex-col lg:flex-row relative">

        {{-- Left Brand Panel --}}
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

            <div class="relative z-10 max-w-md space-y-5">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-semibold text-[#38BDF8]">
                    Onboarding Staf &amp; Admin
                </span>
                <h1 class="text-3xl xl:text-4xl font-extrabold leading-tight tracking-tight">
                    Ajukan akses ke sistem manajemen gudang LogisTix.
                </h1>
                <p class="text-sm text-slate-300 leading-relaxed">
                    Setiap pendaftaran baru akan ditinjau secara langsung oleh Super Head Admin untuk menjaga keamanan data inventaris perusahaan.
                </p>
            </div>

            <div class="relative z-10 text-xs text-slate-400">
                &copy; {{ date('Y') }} LogisTix Platform. Sistem Manajemen Gudang Terpadu.
            </div>
        </div>

        {{-- Right Form Panel --}}
        <div class="flex-1 flex items-center justify-center p-6 sm:p-10 bg-white lg:bg-[#F5F7FB]" x-show="!showModal">
            <div :class="isLeaving ? 'opacity-0 translate-y-2' : 'opacity-100 translate-y-0'"
                 class="w-full max-w-[500px] bg-white lg:rounded-2xl lg:border lg:border-[#E2E8F0] lg:shadow-card p-2 sm:p-8 transition-all duration-200">

                {{-- Mobile Brand Header --}}
                <div class="flex lg:hidden items-center gap-2.5 mb-6">
                    <div class="w-9 h-9 rounded-xl bg-[#142B4A] flex items-center justify-center">
                        <svg class="w-5 h-5 text-[#38BDF8]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <span class="text-xl font-extrabold text-[#142B4A]">Logis<span class="text-[#2563EB]">Tix</span></span>
                </div>

                {{-- Tabs --}}
                <div class="grid grid-cols-2 p-1 rounded-xl bg-[#F5F7FB] border border-[#E2E8F0] mb-6">
                    <a href="{{ route('login') }}"
                       @click.prevent="isLeaving = true; setTimeout(() => window.location.href = '{{ route('login') }}', 200)"
                       class="text-center py-2.5 rounded-lg text-sm font-semibold text-[#64748B] hover:text-[#172033] transition">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                       class="text-center py-2.5 rounded-lg text-sm font-bold bg-white text-[#142B4A] shadow-xs">
                        Daftar
                    </a>
                </div>

                <div class="mb-6">
                    <h2 class="text-2xl font-extrabold text-[#172033] tracking-tight">Buat Akun Staff</h2>
                    <p class="text-sm text-[#64748B] mt-1">Lengkapi identitas untuk pengajuan akses gudang</p>
                </div>

                @if ($errors->any())
                    <div class="mb-5 p-3.5 bg-red-50 border border-red-200 text-[#DC2626] rounded-xl text-xs font-semibold">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('register') }}" class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="first_name" class="lx-label">Nama Depan</label>
                            <input id="first_name" x-model="firstName" type="text" name="first_name" required class="lx-input" placeholder="Budi">
                        </div>
                        <div>
                            <label for="last_name" class="lx-label">Nama Belakang</label>
                            <input id="last_name" x-model="lastName" type="text" name="last_name" required class="lx-input" placeholder="Santoso">
                        </div>
                    </div>

                    <div>
                        <label for="email" class="lx-label">Email</label>
                        <input id="email" x-model="email" type="email" name="email" required class="lx-input" placeholder="budi@mlogistix.id">
                    </div>

                    <div>
                        <label for="phone" class="lx-label">No. Telepon</label>
                        <input id="phone" x-model="phone" type="text" name="phone" required class="lx-input" placeholder="081234567890">
                    </div>

                    <div>
                        <label for="password" class="lx-label">Password</label>
                        <div class="relative">
                            <input id="password" x-model="password" :type="showPassword ? 'text' : 'password'" name="password" required
                                   class="lx-input !pr-11 font-mono" placeholder="Min. 8 karakter + angka">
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

                        <div class="mt-2.5" x-show="password.length > 0" x-cloak x-transition>
                            <div class="flex h-1.5 w-full bg-[#E2E8F0] rounded-full overflow-hidden">
                                <div class="h-full transition-all duration-300"
                                     :class="passwordStrengthScore == 1 ? 'w-1/3 bg-[#DC2626]' : (passwordStrengthScore == 2 ? 'w-2/3 bg-[#F59E0B]' : 'w-full bg-[#16A34A]')"></div>
                            </div>
                            <span class="text-[11px] font-semibold mt-1.5 block"
                                  :class="passwordStrengthScore == 1 ? 'text-[#DC2626]' : (passwordStrengthScore == 2 ? 'text-[#F59E0B]' : 'text-[#16A34A]')"
                                  x-text="passwordStrengthScore == 1 ? 'Kekuatan: Lemah (minimal 8 karakter huruf & angka)' : (passwordStrengthScore == 2 ? 'Kekuatan: Sedang' : 'Kekuatan: Kuat')">
                            </span>
                        </div>
                    </div>

                    <button type="submit"
                            :disabled="!isFormValid"
                            class="lx-btn-primary w-full !py-3 mt-2">
                        Ajukan Akses Sekarang
                    </button>
                </form>
            </div>
        </div>

        {{-- Waiting for Admin Approval Modal --}}
        <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#142B4A]/70 backdrop-blur-sm">
            <div class="bg-white rounded-2xl p-7 sm:p-8 max-w-[420px] w-full text-center shadow-2xl border border-[#E2E8F0] transition-all duration-300"
                 :class="isApproved ? 'border-t-4 border-t-[#16A34A]' : 'border-t-4 border-t-[#F59E0B]'">

                <div x-show="!isApproved" x-transition.opacity>
                    <div class="w-14 h-14 mx-auto mb-5 rounded-2xl bg-amber-50 flex items-center justify-center">
                        <div class="w-8 h-8 rounded-full border-3 border-amber-200 border-t-[#F59E0B] animate-spin"></div>
                    </div>
                    <h2 class="text-xl font-extrabold text-[#172033] mb-2">Menunggu Persetujuan Admin</h2>
                    <p class="text-sm text-[#64748B] mb-5 leading-relaxed">
                        Halo <span class="text-[#142B4A] font-bold">{{ session('nama_user') }}</span>, permintaan akses gudang Anda sedang ditinjau oleh Super Head Admin.
                    </p>
                    <div class="inline-flex items-center gap-2 bg-amber-50 border border-amber-200 text-amber-800 px-4 py-2 rounded-xl text-xs font-bold mb-4">
                        <span class="w-2 h-2 rounded-full bg-[#F59E0B] animate-pulse"></span>
                        Status: Menunggu ACC Admin
                    </div>
                    <p class="text-[#64748B] text-[11px]">Halaman ini akan otomatis beralih setelah akun Anda disetujui.</p>
                </div>

                <div x-show="isApproved" x-cloak x-transition.opacity>
                    <div class="w-14 h-14 mx-auto mb-4 rounded-2xl bg-emerald-50 text-[#16A34A] flex items-center justify-center">
                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <h2 class="text-xl font-extrabold text-[#172033] mb-2">Akun Disetujui!</h2>
                    <p class="text-sm text-[#64748B] mb-5">
                        Super Head Admin telah mengaktifkan akun Anda.
                    </p>
                    <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#2563EB]">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Mengalihkan ke halaman login...
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
