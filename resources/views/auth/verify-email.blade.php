<x-guest-layout>
    <div class="mb-4 text-sm text-[#64748B]">
        Terima kasih telah mendaftar! Sebelum memulai, harap verifikasi alamat email Anda dengan mengeklik tautan yang telah kami kirimkan. Jika tidak menerima email, kami dapat mengirimkannya ulang.
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-[#16A34A]">
            Tautan verifikasi baru telah dikirim ke alamat email Anda.
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    Kirim Ulang Email Verifikasi
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm text-[#64748B] hover:text-[#EA580C] rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#EA580C]">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
