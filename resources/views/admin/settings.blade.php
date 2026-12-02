<x-app-layout title="Pengaturan Sistem">
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-[#172033]">Pengaturan Sistem &amp; Ambang Stok</h1>
            <p class="text-xs text-[#64748B] hidden sm:block">Konfigurasi batas minimum &amp; maksimum untuk klasifikasi stok otomatis</p>
        </div>
    </x-slot>

    <div class="max-w-2xl space-y-6">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="lx-card p-6 sm:p-8">
            <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="warehouse_name" class="lx-label">Nama Gudang / Instansi</label>
                    <input id="warehouse_name" type="text" name="warehouse_name" class="lx-input" value="{{ old('warehouse_name', $warehouseName) }}" required>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="default_min_stock" class="lx-label">Minimum Stock Threshold (Low Stock)</label>
                        <input id="default_min_stock" type="number" name="default_min_stock" min="1" class="lx-input" value="{{ old('default_min_stock', $defaultMinStock) }}" required>
                        <p class="text-[11px] text-[#64748B] mt-1">Stok &le; nilai ini akan bertanda <strong>LOW STOCK</strong>.</p>
                    </div>

                    <div>
                        <label for="default_max_stock" class="lx-label">Maximum Stock Threshold (Overstock)</label>
                        <input id="default_max_stock" type="number" name="default_max_stock" min="2" class="lx-input" value="{{ old('default_max_stock', $defaultMaxStock) }}" required>
                        <p class="text-[11px] text-[#64748B] mt-1">Stok &gt; nilai ini akan bertanda <strong>OVERSTOCK</strong>.</p>
                    </div>
                </div>

                <div class="rounded-xl bg-[#F5F7FB] border border-[#E2E8F0] p-4 space-y-2 text-xs text-[#64748B]">
                    <p class="font-bold text-[#172033]">Aturan Klasifikasi Otomatis:</p>
                    <div class="flex flex-wrap gap-2">
                        <x-stock-level-badge :level="\App\Models\Item::LEVEL_OUT_OF_STOCK" /> <span>Stok = 0</span>
                        <x-stock-level-badge :level="\App\Models\Item::LEVEL_LOW_STOCK" /> <span>1 s/d Min</span>
                        <x-stock-level-badge :level="\App\Models\Item::LEVEL_NORMAL_STOCK" /> <span>(Min + 1) s/d Max</span>
                        <x-stock-level-badge :level="\App\Models\Item::LEVEL_OVERSTOCK" /> <span>&gt; Max</span>
                    </div>
                </div>

                <div class="pt-3 flex justify-end">
                    <button type="submit" class="lx-btn-primary">Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>

