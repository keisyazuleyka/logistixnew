<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'LogisTix') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-[#172033] antialiased bg-[#F5F7FB]">
    <div class="min-h-screen flex flex-col justify-center items-center px-4 py-8">
        <div class="mb-6">
            <a href="/" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#142B4A] flex items-center justify-center shadow-md">
                    <svg class="w-6 h-6 text-[#38BDF8]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </div>
                <span class="text-2xl font-extrabold tracking-tight text-[#142B4A]">
                    Logis<span class="text-[#2563EB]">Tix</span>
                </span>
            </a>
        </div>

        <div class="w-full sm:max-w-md bg-white border border-[#E2E8F0] shadow-card rounded-2xl p-6 sm:p-8">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
