<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar — LogisTix</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logistix-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-[#FFFBF7] text-[#1E293B] min-h-screen">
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

        {{-- Panel Kiri --}}
        <div class="hidden lg:flex lg:w-[44%] xl:w-[42%] bg-gradient-to-br from-[#EA580C] via-[#F97316] to-[#FB923C] text-white relative overflow-hidden flex-col justify-between p-10 xl:p-12">
            <div class="absolute -top-24 -right-24 w-72 h-72 rounded-full bg-white/10"></div>
            <div class="absolute -bottom-20 -left-20 w-64 h-64 rounded-full bg-white/10"></div>

            <div class="relative z-10 flex items-center gap-3">
                <div class="inline-flex items-center px-4 py-2.5 rounded-2xl bg-white shadow-lg">
                    <img src="{{ asset('images/logistix-logo.png') }}" alt="LOGISTIX" class="h-9 w-auto object-contain">
                </div>
            </div>

            <div class="relative z-10 max-w-md space-y-5">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/25 text-xs font-semibold text-white">
                    Pendaftaran Akun Staff Gudang
                </span>
                <h1 class="text-3xl xl:text-4xl font-extrabold leading-tight tracking-tight">
                    Ajukan akses ke sistem manajemen gudang LogisTix.
                </h1>
                <p class="text-sm text-orange-50 leading-relaxed">
                    Setiap pendaftaran baru akan diperiksa dan disetujui terlebih dahulu oleh Admin demi keamanan data gudang.
                </p>
            </div>

            <div class="relative z-10 text-xs text-orange-100">
                &copy; {{ date('Y') }} LogisTix. Sistem Manajemen Gudang.
            </div>
        </div>

        {{-- Panel Form Kanan --}}
        <div class="flex-1 flex items-center justify-center p-6 sm:p-10 bg-white lg:bg-[#FFFBF7]" x-show="!showModal">
            <div :class="isLeaving ? 'opacity-0 translate-y-2' : 'opacity-100 translate-y-0'"
                 class="w-full max-w-[480px] bg-white lg:rounded-2xl lg:border lg:border-orange-100 lg:shadow-card p-2 sm:p-8 transition-all duration-200">

                {{-- Brand Mobile --}}
                <div class="flex lg:hidden items-center mb-6">
                    <img src="{{ asset('images/logistix-logo.png') }}" alt="LOGISTIX" class="h-9 w-auto object-contain">
                </div>

                {{-- Tab Masuk / Daftar --}}
                <div class="grid grid-cols-2 p-1 rounded-xl bg-[#FFF7ED] border border-orange-100 mb-6">
                    <a href="{{ route('login') }}"
                       @click.prevent="isLeaving = true; setTimeout(() => window.location.href = '{{ route('login') }}', 200)"
                       class="text-center py-2.5 rounded-lg text-sm font-semibold text-[#64748B] hover:text-[#EA580C] transition">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                       class="text-center py-2.5 rounded-lg text-sm font-bold bg-[#EA580C] text-white shadow-xs">
                        Daftar
                    </a>
                </div>

                <div class="mb-6">
                    <h2 class="text-2xl font-extrabold text-[#1E293B] tracking-tight">Buat Akun Staff</h2>
                    <p class="text-sm text-[#64748B] mt-1">Isi data diri Anda untuk mengajukan akses gudang</p>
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
                        <label for="email" class="lx-label">Alamat Email</label>
                        <input id="email" x-model="email" type="email" name="email" required class="lx-input" placeholder="staf@logistix">
                    </div>

                    <div>
                        <label for="phone" class="lx-label">Nomor HP</label>
                        <input id="phone" x-model="phone" type="text" name="phone" required class="lx-input" placeholder="081234567890">
                    </div>

                    <div>
                        <label for="password" class="lx-label">Kata Sandi</label>
                        <div class="relative">
                            <input id="password" x-model="password" :type="showPassword ? 'text' : 'password'" name="password" required
                                   class="lx-input !pr-11 font-mono" placeholder="Minimal 8 karakter huruf dan angka">
                            <button type="button" @click="showPassword = !showPassword"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-[#64748B] hover:text-[#EA580C] p-1"
                                    aria-label="Tampilkan Kata Sandi">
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
                            <div class="flex h-1.5 w-full bg-slate-200 rounded-full overflow-hidden">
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

        {{-- Modal Menunggu Persetujuan Admin --}}
        <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div class="bg-white rounded-2xl p-7 sm:p-8 max-w-[420px] w-full text-center shadow-2xl border border-orange-100 transition-all duration-300"
                 :class="isApproved ? 'border-t-4 border-t-[#16A34A]' : 'border-t-4 border-t-[#EA580C]'">

                <div x-show="!isApproved" x-transition.opacity>
                    <div class="w-14 h-14 mx-auto mb-5 rounded-2xl bg-orange-50 flex items-center justify-center">
                        <div class="w-8 h-8 rounded-full border-3 border-orange-200 border-t-[#EA580C] animate-spin"></div>
                    </div>
                    <h2 class="text-xl font-extrabold text-[#1E293B] mb-2">Menunggu Persetujuan Admin</h2>
                    <p class="text-sm text-[#64748B] mb-5 leading-relaxed">
                        Halo <span class="text-[#EA580C] font-bold">{{ session('nama_user') }}</span>, permintaan akses gudang Anda sedang ditinjau oleh Admin.
                    </p>
                    <div class="inline-flex items-center gap-2 bg-orange-50 border border-orange-200 text-[#C2410C] px-4 py-2 rounded-xl text-xs font-bold mb-4">
                        <span class="w-2 h-2 rounded-full bg-[#EA580C] animate-pulse"></span>
                        Status: Menunggu Persetujuan Admin
                    </div>
                    <p class="text-[#64748B] text-[11px]">Halaman ini akan otomatis beralih setelah akun Anda disetujui.</p>
                </div>

                <div x-show="isApproved" x-cloak x-transition.opacity>
                    <div class="w-14 h-14 mx-auto mb-4 rounded-2xl bg-emerald-50 text-[#16A34A] flex items-center justify-center">
                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <h2 class="text-xl font-extrabold text-[#1E293B] mb-2">Akun Disetujui!</h2>
                    <p class="text-sm text-[#64748B] mb-5">
                        Admin telah mengaktifkan akun Anda.
                    </p>
                    <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#EA580C]">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Mengalihkan ke halaman masuk...
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
