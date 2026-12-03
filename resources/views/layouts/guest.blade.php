<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'LogisTix') }} — Sistem Gudang</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logistix-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-[#1E293B] antialiased bg-[#FFFBF7]">
    <div class="min-h-screen flex flex-col justify-center items-center px-4 py-8">
        <div class="mb-6">
            <a href="/" class="inline-flex items-center px-4 py-2 rounded-2xl bg-white border border-orange-100 shadow-sm">
                <img src="{{ asset('images/logistix-logo.png') }}" alt="LOGISTIX" class="h-10 w-auto object-contain">
            </a>
        </div>

        <div class="w-full sm:max-w-md bg-white border border-orange-100 shadow-card rounded-2xl p-6 sm:p-8">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
