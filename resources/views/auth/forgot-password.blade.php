<x-guest-layout>
    <div class="mb-4 text-sm text-[#64748B]">
        Lupa kata sandi Anda? Masukkan alamat email Anda, dan kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                Kirim Tautan Atur Ulang Kata Sandi
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
