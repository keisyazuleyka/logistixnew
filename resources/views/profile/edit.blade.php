<x-app-layout title="Profil & Pengaturan">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Profil &amp; Pengaturan Akun</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Kelola informasi akun, keamanan password, dan preferensi akses Anda</p>
        </div>
    </x-slot>

    <div class="max-w-4xl space-y-6">
        <div class="lx-card p-6 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="lx-card p-6 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="lx-card p-6 sm:p-8 border-red-200/80">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
