<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Ditolak (403) — LogisTix</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logistix-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-[#FFFBF7] text-[#1E293B] min-h-screen flex items-center justify-center p-6">
    @php
        $user = auth()->user();
        $homeUrl = $user
            ? ($user->isAdmin() ? route('dashboard') : route('staff.dashboard'))
            : route('login');
        $homeLabel = $user ? 'Kembali ke Beranda Saya' : 'Ke Halaman Masuk';
    @endphp

    <div class="max-w-md w-full bg-white rounded-2xl border border-orange-100 shadow-card p-8 text-center space-y-5">
        <div class="flex justify-center">
            <img src="{{ asset('images/logistix-logo.png') }}" alt="LOGISTIX" class="h-10 w-auto object-contain">
        </div>

        <div class="w-14 h-14 mx-auto rounded-2xl bg-orange-50 border border-orange-200 flex items-center justify-center text-[#EA580C] font-extrabold text-xl">
            403
        </div>

        <div class="space-y-1.5">
            <h1 class="text-lg font-extrabold text-[#1E293B]">Akses Halaman Dibatasi</h1>
            <p class="text-sm text-[#64748B]">
                {{ $exception?->getMessage() ?: 'Anda tidak memiliki akses ke halaman ini.' }}
            </p>
        </div>

        <div class="pt-2 flex flex-col sm:flex-row gap-2.5 justify-center">
            <a href="{{ $homeUrl }}" class="lx-btn-primary">
                {{ $homeLabel }}
            </a>
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="lx-btn-secondary w-full sm:w-auto">Ganti Akun</button>
                </form>
            @endauth
        </div>
    </div>
</body>
</html>
